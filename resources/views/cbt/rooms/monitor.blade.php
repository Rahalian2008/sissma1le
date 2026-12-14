@extends('layouts.app')

@section('title', 'Monitoring Kamera per Ruang CBT - SIS-SMA1LE')

@section('content')
<style>
    .cursor-zoom-in { cursor: zoom-in; }
    .bg-slate-950\/85 { background-color: rgba(2, 6, 23, 0.85); }
    .hover\:bg-emerald-500\/30:hover { background-color: rgba(16, 185, 129, 0.3); }
    .text-rose-700\/80 { color: rgba(190, 18, 60, 0.8); }
    .text-sky-700\/80 { color: rgba(3, 105, 161, 0.8); }
</style>
<div class="max-w-7xl mx-auto space-y-6">

    <!-- CBT HUB NAVIGATION TABS & LIVE CONTROLS -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2 p-1.5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
            <a href="{{ route('cbt.index') }}"
               class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition flex items-center gap-2">
                <span>📝</span>
                <span>Daftar Paket Ujian</span>
            </a>
            <a href="{{ route('cbt.rooms.index') }}"
               class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition flex items-center gap-2">
                <span>🏛️</span>
                <span>Menu Ruang Ujian &amp; Siswa</span>
            </a>
            <a href="{{ route('cbt.rooms.monitor') }}"
               class="px-4 py-2 rounded-xl text-xs font-extrabold bg-indigo-600 text-white shadow-sm flex items-center gap-2">
                <span>📹</span>
                <span>Monitoring Kamera per Ruang</span>
            </a>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <span class="px-3 py-2 rounded-xl bg-slate-900 text-slate-200 border border-slate-700 text-xs font-mono font-bold flex items-center gap-2">
                <span id="livePulseDot" class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                <span>Server: <span id="serverClockDisplay">{{ $initialPayload['server_time'] }}</span></span>
            </span>

            <button type="button" id="autoSyncToggleBtn" onclick="toggleAutoSync()"
                    class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-extrabold shadow-xs transition">
                Auto-Sync 12 dtk: AKTIF
            </button>

            <button type="button" onclick="fetchRoomMonitorFeed(true)"
                    class="px-3.5 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 text-xs font-bold transition">
                🔄 Refresh
            </button>
        </div>
    </div>

    <!-- HERO HEADER -->
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 text-white shadow-xl border border-indigo-500/20 p-6 sm:p-7">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="space-y-1.5">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-rose-500/20 border border-rose-400/30 text-rose-200 text-[11px] font-bold uppercase tracking-wide">
                    <span class="w-2 h-2 rounded-full bg-rose-400 animate-ping"></span>
                    Live CCTV &amp; Kehadiran Peserta Berbasis Ruang
                </div>
                <h1 class="text-2xl sm:text-3xl font-black tracking-tight">
                    Monitoring Kamera Wajah Siswa per Ruang Ujian
                </h1>
                <p class="text-xs sm:text-sm text-slate-300 max-w-3xl leading-relaxed">
                    Pantau seluruh peserta dalam <strong>Ruang 01, Ruang 02, Ruang 03, dst.</strong> walaupun mengerjakan mata pelajaran berbeda.
                    Terlihat otomatis siapa yang <strong>Online (Kamera Aktif)</strong>, siapa yang <strong>Meninggalkan / Kamera Off / Terblokir</strong>,
                    siapa yang <strong>Selesai</strong>, dan siapa yang <strong>Tidak Online</strong>.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route('cbt.rooms.daftar_hadir', ['room_id' => $selectedRoomId]) }}" target="_blank"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-2xl bg-emerald-500/20 hover:bg-emerald-500/30 border border-emerald-400/30 text-emerald-100 text-xs font-extrabold transition">
                    <span>📋</span>
                    <span>Daftar Hadir Ruang</span>
                </a>
                <a href="{{ route('cbt.rooms.berita_acara', ['room_id' => $selectedRoomId]) }}" target="_blank"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-2xl bg-amber-500/20 hover:bg-amber-500/30 border border-amber-400/30 text-amber-100 text-xs font-extrabold transition">
                    <span>📜</span>
                    <span>Berita Acara Ruang</span>
                </a>
                <a href="{{ route('cbt.rooms.index') }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-2xl bg-white/10 hover:bg-white/20 border border-white/15 text-white text-xs font-extrabold transition">
                    <span>⚙️</span>
                    <span>Atur Penghuni Ruang</span>
                </a>
            </div>
        </div>
    </div>

    @if($rooms->isEmpty())
        <div class="p-12 rounded-3xl bg-white dark:bg-slate-900 border border-dashed border-slate-300 dark:border-slate-700 text-center space-y-4">
            <div class="text-5xl">📹</div>
            <h2 class="text-xl font-black text-slate-900 dark:text-white">Belum Ada Ruang Ujian Terdaftar</h2>
            <p class="text-sm text-slate-500 dark:text-slate-400 max-w-md mx-auto">
                Tambahkan ruang ujian terlebih dahulu dan masukkan siswa ke dalam ruang agar kamera pengawas dapat memonitor per ruangan.
            </p>
            <a href="{{ route('cbt.rooms.index') }}"
               class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-extrabold transition">
                <span>🏛️</span>
                <span>Buka Menu Ruang Ujian</span>
            </a>
        </div>
    @else
        <!-- ROOM SELECTOR TABS -->
        <div id="roomTabsContainer" class="flex flex-wrap items-center gap-2">
            <!-- Populated dynamically from monitor feed payload -->
        </div>

        <!-- 5 LIVE KPI SUMMARY CARDS -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
            <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
                <div class="text-[11px] font-bold text-slate-500 dark:text-slate-400">Penghuni Ruang</div>
                <div id="kpiTotal" class="mt-1 text-2xl font-black text-slate-900 dark:text-white">0</div>
                <div class="text-[10px] text-slate-400 font-semibold">Terdaftar di kursi ruang</div>
            </div>
            <div class="p-4 rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/70 shadow-xs">
                <div class="text-[11px] font-bold text-emerald-700 dark:text-emerald-300">🟢 Online (Kamera Aktif)</div>
                <div id="kpiOnline" class="mt-1 text-2xl font-black text-emerald-600 dark:text-emerald-400">0</div>
                <div class="text-[10px] text-emerald-700/80 dark:text-emerald-400/80 font-semibold">Mengerjakan &amp; terpantau</div>
            </div>
            <div id="kpiAwayCard" class="p-4 rounded-2xl bg-rose-50/70 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/70 shadow-xs">
                <div class="text-[11px] font-bold text-rose-700 dark:text-rose-300">🚨 Meninggalkan / Kam Off</div>
                <div id="kpiAway" class="mt-1 text-2xl font-black text-rose-600 dark:text-rose-400">0</div>
                <div class="text-[10px] text-rose-700/80 dark:text-rose-400/80 font-semibold">Kamera mati / keluar / blokir</div>
            </div>
            <div class="p-4 rounded-2xl bg-sky-50/70 dark:bg-sky-950/30 border border-sky-200 dark:border-sky-800/70 shadow-xs">
                <div class="text-[11px] font-bold text-sky-700 dark:text-sky-300">✅ Selesai Ujian</div>
                <div id="kpiSubmitted" class="mt-1 text-2xl font-black text-sky-600 dark:text-sky-400">0</div>
                <div class="text-[10px] text-sky-700/80 dark:text-sky-400/80 font-semibold">Sudah submit jawaban</div>
            </div>
            <div class="p-4 rounded-2xl bg-slate-100/80 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs col-span-2 sm:col-span-1">
                <div class="text-[11px] font-bold text-slate-600 dark:text-slate-400">⚫ Tidak Online</div>
                <div id="kpiOffline" class="mt-1 text-2xl font-black text-slate-700 dark:text-slate-300">0</div>
                <div class="text-[10px] text-slate-500 font-semibold">Belum masuk aplikasi CBT</div>
            </div>
        </div>

        <!-- FILTER & SEARCH TOOLBAR -->
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1.5">
                <button type="button" data-status-filter="all" onclick="setStatusFilter('all')"
                        class="status-filter-btn px-3 py-1.5 rounded-xl text-xs font-extrabold bg-indigo-600 text-white">Semua</button>
                <button type="button" data-status-filter="online" onclick="setStatusFilter('online')"
                        class="status-filter-btn px-3 py-1.5 rounded-xl text-xs font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">🟢 Online</button>
                <button type="button" data-status-filter="away" onclick="setStatusFilter('away')"
                        class="status-filter-btn px-3 py-1.5 rounded-xl text-xs font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">🚨 Meninggalkan / Terblokir</button>
                <button type="button" data-status-filter="submitted" onclick="setStatusFilter('submitted')"
                        class="status-filter-btn px-3 py-1.5 rounded-xl text-xs font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">✅ Selesai</button>
                <button type="button" data-status-filter="offline" onclick="setStatusFilter('offline')"
                        class="status-filter-btn px-3 py-1.5 rounded-xl text-xs font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">⚫ Tidak Online</button>
            </div>

            <div class="w-full md:w-72">
                <input type="text" id="monitorSearchInput" oninput="currentPage = 1; renderStudentGrid();"
                       placeholder="Cari siswa, NIS, kelas, atau mapel..."
                       class="w-full px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs text-slate-900 dark:text-white focus:ring-2 focus:ring-indigo-500">
            </div>
        </div>

        <!-- LIVE CAMERA PROCTORING GRID -->
        <div id="cameraGridContainer" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
            <!-- Populated via JS -->
        </div>

        <!-- PAGINATION BAR (MAX 36 KARTU PER HALAMAN UNTUK SKALA 1000 SISWA) -->
        <div id="cameraPaginationBar" class="hidden flex flex-wrap items-center justify-between gap-3 p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 text-xs">
        </div>
    @endif

</div>

<!-- ZOOM CAMERA MODAL -->
@push('modals')
<div id="cameraZoomModal" class="hidden fixed inset-0 overflow-y-auto bg-slate-950/85 backdrop-blur-sm" style="z-index: 120;" onclick="if (event.target === this) closeZoomModal()">
    <div class="flex min-h-full items-center justify-center p-3 sm:p-6">
        <div class="w-full max-w-2xl rounded-3xl bg-slate-900 border border-slate-700 text-white shadow-2xl flex flex-col overflow-hidden my-auto" style="max-height: calc(100dvh - 1.5rem);" onclick="event.stopPropagation()">
            <div class="px-5 py-4 border-b border-slate-800 flex items-center justify-between gap-3 shrink-0">
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h3 id="zoomStudentName" class="text-base font-black">-</h3>
                        <span data-zoom-live-badge class="px-2 py-0.5 rounded-md bg-rose-600/80 text-white text-[10px] font-black uppercase tracking-wide">LIVE CCTV</span>
                    </div>
                    <p id="zoomStudentMeta" class="text-xs text-slate-400">-</p>
                </div>
                <button type="button" onclick="closeZoomModal()" class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-bold cursor-pointer">✕ Tutup</button>
            </div>

            <div class="p-4 bg-black flex items-center justify-center relative min-h-[260px] flex-1 min-h-0 overflow-hidden">
                <video id="zoomCameraVideo" data-zoom-live-video autoplay muted playsinline class="hidden max-h-[60vh] w-full rounded-2xl border border-slate-800 object-contain bg-black"></video>
                <canvas id="zoomCameraCanvas" data-zoom-live-canvas width="320" height="240" class="hidden max-h-[60vh] w-full rounded-2xl border border-slate-800 object-contain bg-black"></canvas>
                <img id="zoomCameraImage" data-zoom-live-poster src="" alt="Kamera Peserta" class="max-h-[60vh] w-auto rounded-2xl border border-slate-800 object-contain hidden">
                <div id="zoomCameraEmpty" class="py-16 text-center text-sm text-slate-400 hidden">
                    Kamera belum mengirim video terbaru.
                </div>
            </div>

            <div class="px-5 py-4 border-t border-slate-800 flex flex-wrap items-center justify-between gap-3 bg-slate-950 shrink-0">
                <div id="zoomExamInfo" class="text-xs text-slate-300">-</div>
                <div id="zoomActionsContainer" class="flex items-center gap-2"></div>
            </div>
        </div>
    </div>
</div>
@endpush

<script src="{{ asset('js/cbt-live-video.js') }}?v=3"></script>
<script>
    const MONITOR_FEED_URL = @json(route('cbt.rooms.monitor_feed', [], false));
    const WEBRTC_PROCTOR_SYNC_URL = @json(route('cbt.webrtc.proctor_sync', [], false));
    const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const ROOM_MONITOR_PAGE_SIZE = 36;

    let currentPayload = @json($initialPayload);
    let activeZoomStudentId = null;
    let activeZoomSessionId = null;
    let selectedRoomId = currentPayload.selected_room_id || null;
    let activeStatusFilter = 'all';
    let currentPage = 1;
    let currentPageItems = [];
    let liveVideoProctor = null;
    let autoSyncEnabled = true;
    let autoSyncTimer = null;
    let isFetchingFeed = false;

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text == null ? '' : String(text);
        return div.innerHTML;
    }

    function formatRemainingSeconds(sec) {
        const total = Math.max(0, Number(sec || 0));
        const hours = Math.floor(total / 3600);
        const mins = Math.floor((total % 3600) / 60);
        const remSecs = total % 60;
        const pad = (v) => String(v).padStart(2, '0');
        if (hours > 0) {
            return `${pad(hours)}:${pad(mins)}:${pad(remSecs)}`;
        }
        return `${pad(mins)}:${pad(remSecs)}`;
    }

    function selectRoomTab(roomId) {
        selectedRoomId = roomId === null ? null : Number(roomId);
        currentPage = 1;
        const url = new URL(window.location.href);
        if (selectedRoomId === null) {
            url.searchParams.delete('room_id');
        } else {
            url.searchParams.set('room_id', String(selectedRoomId));
        }
        window.history.replaceState({}, '', url.toString());
        fetchRoomMonitorFeed(true);
    }

    function setStatusFilter(state) {
        activeStatusFilter = state;
        currentPage = 1;
        document.querySelectorAll('.status-filter-btn').forEach((btn) => {
            const active = btn.getAttribute('data-status-filter') === state;
            btn.className = active
                ? 'status-filter-btn px-3 py-1.5 rounded-xl text-xs font-extrabold bg-indigo-600 text-white'
                : 'status-filter-btn px-3 py-1.5 rounded-xl text-xs font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300';
        });
        renderStudentGrid();
    }

    function goToMonitorPage(page) {
        currentPage = Math.max(1, Number(page) || 1);
        renderStudentGrid();
    }

    function toggleAutoSync() {
        autoSyncEnabled = !autoSyncEnabled;
        const btn = document.getElementById('autoSyncToggleBtn');
        const dot = document.getElementById('livePulseDot');
        if (autoSyncEnabled) {
            btn.textContent = 'Auto-Sync 12 dtk: AKTIF';
            btn.className = 'px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-extrabold shadow-xs transition';
            dot.classList.add('animate-pulse', 'bg-emerald-400');
            dot.classList.remove('bg-slate-500');
            startAutoSyncLoop();
        } else {
            btn.textContent = 'Auto-Sync: PAUSE';
            btn.className = 'px-3.5 py-2 rounded-xl bg-slate-700 hover:bg-slate-600 text-slate-200 text-xs font-bold shadow-xs transition';
            dot.classList.remove('animate-pulse', 'bg-emerald-400');
            dot.classList.add('bg-slate-500');
            if (autoSyncTimer) {
                clearInterval(autoSyncTimer);
                autoSyncTimer = null;
            }
        }
    }

    function startAutoSyncLoop() {
        if (autoSyncTimer) {
            clearInterval(autoSyncTimer);
        }
        autoSyncTimer = setInterval(() => {
            if (autoSyncEnabled && !document.hidden) {
                fetchRoomMonitorFeed(false);
            }
        }, 12000);
    }

    async function fetchRoomMonitorFeed(force = false) {
        if (isFetchingFeed && !force) {
            return;
        }
        isFetchingFeed = true;
        try {
            const url = new URL(MONITOR_FEED_URL, window.location.origin);
            if (selectedRoomId !== null) {
                url.searchParams.set('room_id', String(selectedRoomId));
            }
            const res = await fetch(url.toString(), {
                headers: { 'Accept': 'application/json' },
            });
            if (!res.ok) {
                return;
            }
            const data = await res.json();
            if (data && data.success) {
                currentPayload = data;
                renderAllMonitorSections();
            }
        } catch (err) {
            console.error('Gagal sinkron monitoring ruang:', err);
        } finally {
            isFetchingFeed = false;
        }
    }

    function renderAllMonitorSections() {
        const clock = document.getElementById('serverClockDisplay');
        if (clock && currentPayload.server_time) {
            clock.textContent = currentPayload.server_time;
        }

        const stats = currentPayload.stats || { total: 0, online: 0, away: 0, submitted: 0, offline: 0 };
        const elTotal = document.getElementById('kpiTotal');
        if (!elTotal) {
            return;
        }

        elTotal.textContent = stats.total ?? 0;
        document.getElementById('kpiOnline').textContent = stats.online ?? 0;
        document.getElementById('kpiAway').textContent = stats.away ?? 0;
        document.getElementById('kpiSubmitted').textContent = stats.submitted ?? 0;
        document.getElementById('kpiOffline').textContent = stats.offline ?? 0;

        renderRoomTabs();
        renderStudentGrid();
        if (activeZoomStudentId !== null) {
            const modalEl = document.getElementById('cameraZoomModal');
            if (modalEl && !modalEl.classList.contains('hidden')) {
                openZoomModal(activeZoomStudentId);
            }
        }
    }

    function renderRoomTabs() {
        const container = document.getElementById('roomTabsContainer');
        if (!container) {
            return;
        }

        const summaries = currentPayload.room_summaries || [];
        const allActive = selectedRoomId === null;

        let html = `
            <button type="button" onclick="selectRoomTab(null)"
                    class="px-4 py-2.5 rounded-2xl text-xs font-extrabold border transition flex items-center gap-2 ${allActive ? 'bg-slate-900 text-white border-slate-900 dark:bg-indigo-600 dark:border-indigo-500 shadow-sm' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-800 hover:border-indigo-400'}">
                <span>🏢</span>
                <span>Semua Ruang (${summaries.length})</span>
            </button>
        `;

        html += summaries.map((room) => {
            const isSelected = Number(selectedRoomId) === Number(room.id);
            const c = room.counts || { total: 0, online: 0, away: 0, submitted: 0, offline: 0 };
            const awayAlert = c.away > 0
                ? `<span class="px-1.5 py-0.5 rounded bg-rose-500/20 text-rose-300 font-extrabold">⚠️ ${c.away}</span>`
                : '';

            return `
                <button type="button" onclick="selectRoomTab(${Number(room.id)})"
                        class="px-3.5 py-2 rounded-2xl text-xs border transition flex items-center gap-2 ${isSelected ? 'bg-indigo-600 text-white border-indigo-500 shadow-sm font-extrabold' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-800 hover:border-indigo-400 font-bold'}">
                    <span>🚪 ${escapeHtml(room.name)}</span>
                    <span class="px-1.5 py-0.5 rounded ${isSelected ? 'bg-white/20 text-white' : 'bg-emerald-100 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300'} text-[10px] font-extrabold">
                        🟢 ${c.online}
                    </span>
                    ${awayAlert}
                    <span class="px-1.5 py-0.5 rounded ${isSelected ? 'bg-black/20 text-indigo-100' : 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400'} text-[10px] font-bold">
                        ⚫ ${c.offline}
                    </span>
                </button>
            `;
        }).join('');

        container.innerHTML = html;
    }

    function getPresenceStyle(state) {
        switch (state) {
            case 'online':
                return {
                    cardBorder: 'border-emerald-300 dark:border-emerald-700/80',
                    badgeBg: 'bg-emerald-500 text-slate-950',
                    dot: 'bg-emerald-400',
                    icon: '🟢',
                };
            case 'away':
                return {
                    cardBorder: 'border-rose-400 dark:border-rose-700 ring-1 ring-rose-500/30',
                    badgeBg: 'bg-rose-600 text-white',
                    dot: 'bg-rose-400',
                    icon: '🚨',
                };
            case 'submitted':
                return {
                    cardBorder: 'border-sky-300 dark:border-sky-800',
                    badgeBg: 'bg-sky-600 text-white',
                    dot: 'bg-sky-400',
                    icon: '✅',
                };
            default:
                return {
                    cardBorder: 'border-slate-200 dark:border-slate-800',
                    badgeBg: 'bg-slate-700 text-slate-100',
                    dot: 'bg-slate-500',
                    icon: '⚫',
                };
        }
    }

    function renderStudentGrid() {
        const grid = document.getElementById('cameraGridContainer');
        if (!grid) {
            return;
        }

        const searchInput = document.getElementById('monitorSearchInput');
        const query = searchInput ? searchInput.value.trim().toLowerCase() : '';
        const list = (currentPayload.students || []).filter((item) => {
            if (activeStatusFilter !== 'all' && item.presence_state !== activeStatusFilter) {
                return false;
            }
            if (query !== '') {
                const hay = [
                    item.student_name,
                    item.student_nis,
                    item.class_name,
                    item.room_name,
                    item.subject_name || '',
                    item.exam_title || '',
                ].join(' ').toLowerCase();
                if (!hay.includes(query)) {
                    return false;
                }
            }
            return true;
        });

        const paginationBar = document.getElementById('cameraPaginationBar');

        if (list.length === 0) {
            currentPageItems = [];
            grid.dataset.pageKey = '';
            grid.innerHTML = `
                <div class="col-span-full p-10 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-center text-sm text-slate-500 dark:text-slate-400">
                    Tidak ada peserta di ruang ini yang sesuai filter status/pencarian.
                </div>
            `;
            if (paginationBar) {
                paginationBar.classList.add('hidden');
                paginationBar.innerHTML = '';
            }
            if (liveVideoProctor) {
                liveVideoProctor.refreshViewports(grid);
            }
            return;
        }

        const totalItems = list.length;
        const totalPages = Math.max(1, Math.ceil(totalItems / ROOM_MONITOR_PAGE_SIZE));
        if (currentPage > totalPages) {
            currentPage = totalPages;
        }
        const startIdx = (currentPage - 1) * ROOM_MONITOR_PAGE_SIZE;
        const pageItems = list.slice(startIdx, startIdx + ROOM_MONITOR_PAGE_SIZE);
        currentPageItems = pageItems;

        if (paginationBar) {
            if (totalPages > 1) {
                const shownFrom = startIdx + 1;
                const shownTo = Math.min(totalItems, startIdx + pageItems.length);
                paginationBar.classList.remove('hidden');
                paginationBar.innerHTML = `
                    <div class="font-semibold text-slate-600 dark:text-slate-300">
                        Menampilkan <strong>${shownFrom}–${shownTo}</strong> dari <strong>${totalItems}</strong> peserta (Halaman ${currentPage}/${totalPages})
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="goToMonitorPage(${currentPage - 1})" ${currentPage <= 1 ? 'disabled' : ''}
                                class="px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 font-bold disabled:opacity-40 bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-200">
                            ‹ Sebelumnya
                        </button>
                        <button type="button" onclick="goToMonitorPage(${currentPage + 1})" ${currentPage >= totalPages ? 'disabled' : ''}
                                class="px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 font-bold disabled:opacity-40 bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-200">
                            Berikutnya ›
                        </button>
                    </div>
                `;
            } else {
                paginationBar.classList.add('hidden');
                paginationBar.innerHTML = '';
            }
        }

        const pageKey = pageItems
            .map((i) => `${Number(i.student_id)}:${Number(i.session_id || 0)}:${Number(i.exam_id || 0)}:${(i.camera_feed_url || i.presence_state === 'online') ? 1 : 0}`)
            .join(',');
        if (grid.dataset.pageKey === pageKey && grid.children.length === pageItems.length) {
            pageItems.forEach((item) => {
                const cardEl = grid.querySelector(`[data-student-card="${Number(item.student_id)}"]`);
                if (cardEl) {
                    updateStudentCardInPlace(cardEl, item);
                }
            });
            if (liveVideoProctor) {
                liveVideoProctor.refreshViewports(grid);
            }
            return;
        }

        grid.dataset.pageKey = pageKey;
        grid.innerHTML = pageItems.map((item) => renderStudentCardHtml(item)).join('');

        if (liveVideoProctor) {
            liveVideoProctor.refreshViewports(grid);
            liveVideoProctor.syncNow();
        }
    }

    function buildCardActionsHtml(item) {
        if (!item.exam_id || !item.session_id) {
            return '';
        }
        const hasCameraImage = Boolean(item.camera_feed_url);
        const unlockBtn = item.is_blocked
            ? `<button type="button" onclick="proctorSessionAction(${Number(item.exam_id)}, ${Number(item.session_id)}, 'unblock')"
                       class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-[11px] font-extrabold transition">🔓 Buka Blokir</button>`
            : '';

        const toggleLabel = item.is_allowed ? '🔒 Kunci' : '✅ Izinkan';
        const toggleCls = item.is_allowed
            ? 'bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/60 text-rose-600 dark:text-rose-300'
            : 'bg-indigo-600 hover:bg-indigo-500 text-white';

        return `
            ${hasCameraImage
                ? `<button type="button" onclick="openZoomModal(${Number(item.student_id)})"
                           class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-[11px] font-bold">🔍 Perbesar</button>`
                : '<span></span>'}
            <div class="flex items-center gap-1.5">
                ${unlockBtn}
                <button type="button" onclick="proctorSessionAction(${Number(item.exam_id)}, ${Number(item.session_id)}, 'toggle-access')"
                        class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold transition ${toggleCls}">${toggleLabel}</button>
            </div>
        `;
    }

    function updateStudentCardInPlace(cardEl, item) {
        const style = getPresenceStyle(item.presence_state);
        const isOnline = item.presence_state === 'online';
        const sid = Number(item.session_id || 0);
        const agoText = isOnline
            ? 'LIVE CCTV'
            : (item.last_camera_seconds_ago !== null && item.last_camera_seconds_ago !== undefined
                ? `${item.last_camera_seconds_ago} dtk lalu`
                : 'Belum aktif');

        cardEl.className = `rounded-3xl bg-white dark:bg-slate-900 border ${style.cardBorder} shadow-sm overflow-hidden flex flex-col`;

        const viewport = cardEl.querySelector('[data-live-viewport]');
        if (viewport) {
            viewport.setAttribute('data-is-online', isOnline ? '1' : '0');
            viewport.setAttribute('data-session-id', String(sid));
        }

        const agoEl = cardEl.querySelector('[data-ago-text]');
        if (agoEl) {
            agoEl.textContent = agoText;
        }
        const dotEl = cardEl.querySelector('[data-presence-dot]');
        if (dotEl) {
            dotEl.className = `w-1.5 h-1.5 rounded-full ${style.dot} ${isOnline ? 'animate-pulse' : ''}`;
        }
        const badgeEl = cardEl.querySelector('[data-live-badge]');
        if (badgeEl) {
            badgeEl.className = `px-2.5 py-0.5 rounded-lg text-[10px] font-black shadow-sm ${style.badgeBg}`;
            if (!isOnline) {
                badgeEl.textContent = `${style.icon} ${item.presence_label}`;
            }
        }
        const remEl = cardEl.querySelector('[data-remaining-text]');
        if (remEl) {
            remEl.textContent = `⏳ Sisa waktu: ${formatRemainingSeconds(item.remaining_seconds)}`;
        }
        const violEl = cardEl.querySelector('[data-violation-slot]');
        if (violEl) {
            violEl.innerHTML = item.violation_count > 0
                ? `<span class="px-2 py-0.5 rounded-md bg-rose-100 dark:bg-rose-950 text-rose-700 dark:text-rose-300 text-[10px] font-extrabold">⚠️ ${Number(item.violation_count)}x pelanggaran</span>`
                : '';
        }
        const actionsEl = cardEl.querySelector('[data-actions-box]');
        if (actionsEl) {
            actionsEl.innerHTML = buildCardActionsHtml(item);
        }
        const posterEl = cardEl.querySelector('[data-live-poster]');
        if (posterEl && item.camera_feed_url && (!posterEl.getAttribute('src') || !isOnline)) {
            const rawUrl = String(item.camera_feed_url);
            posterEl.src = rawUrl + (rawUrl.includes('?') ? '&' : '?') + 't=' + Date.now();
        }
    }

    function renderStudentCardHtml(item) {
        const style = getPresenceStyle(item.presence_state);
        const hasCameraImage = Boolean(item.camera_feed_url);
        const isOnline = item.presence_state === 'online';
        const sid = Number(item.session_id || 0);
        const agoText = isOnline
            ? 'LIVE CCTV'
            : (item.last_camera_seconds_ago !== null && item.last_camera_seconds_ago !== undefined
                ? `${item.last_camera_seconds_ago} dtk lalu`
                : 'Belum aktif');

        let cameraViewportHtml = '';
        if (hasCameraImage || isOnline) {
            const rawUrl = item.camera_feed_url ? String(item.camera_feed_url) : '';
            const liveSrc = rawUrl ? escapeHtml(rawUrl + (rawUrl.includes('?') ? '&' : '?') + 't=' + Date.now()) : '';
            cameraViewportHtml = `
                <img data-live-poster
                     src="${liveSrc}"
                     alt="Kamera ${escapeHtml(item.student_name)}"
                     decoding="async"
                     onerror="this.style.opacity='0.35'"
                     class="${liveSrc ? '' : 'hidden '}w-full h-full object-cover cursor-zoom-in transition hover:scale-[1.02]">
                <canvas data-live-canvas="${sid}" width="320" height="240"
                        class="hidden absolute inset-0 w-full h-full object-cover cursor-zoom-in"></canvas>
                <video data-live-video="${sid}" autoplay muted playsinline
                       class="hidden absolute inset-0 w-full h-full object-cover cursor-zoom-in"></video>
            `;
        } else {
            const emptyCaption = item.presence_state === 'away'
                ? '📵 KAMERA MATI / MENINGGALKAN'
                : (item.presence_state === 'submitted' ? '✅ UJIAN SELESAI' : '⚫ TIDAK ONLINE');
            cameraViewportHtml = `
                <div class="w-full h-full flex flex-col items-center justify-center text-center px-3 text-slate-400 space-y-1.5">
                    <span class="text-2xl">${item.presence_state === 'away' ? '📵' : '📷'}</span>
                    <span class="text-[11px] font-extrabold tracking-wide text-slate-300">${emptyCaption}</span>
                    <span class="text-[10px] text-slate-500">Menunggu aktivasi kamera peserta</span>
                </div>
            `;
        }

        const examInfoHtml = item.exam_title
            ? `
                <div class="mt-2 p-2 rounded-xl bg-slate-50 dark:bg-slate-800/80 border border-slate-200/70 dark:border-slate-700/60 space-y-1">
                    <div class="text-[11px] font-extrabold text-indigo-600 dark:text-indigo-400 truncate">
                        📚 ${escapeHtml(item.subject_name || 'Mapel')}
                    </div>
                    <div class="text-[10px] text-slate-500 dark:text-slate-400 truncate">${escapeHtml(item.exam_title)}</div>
                    ${item.presence_state === 'online' || item.presence_state === 'away'
                        ? `<div data-remaining-text class="text-[10px] font-mono font-bold text-slate-600 dark:text-slate-300">⏳ Sisa waktu: ${formatRemainingSeconds(item.remaining_seconds)}</div>`
                        : ''}
                </div>
            `
            : `
                <div class="mt-2 p-2 rounded-xl bg-slate-50 dark:bg-slate-800/50 text-[11px] text-slate-400 italic">
                    Belum memasuki paket ujian CBT mana pun
                </div>
            `;

        const violationBadge = item.violation_count > 0
            ? `<span class="px-2 py-0.5 rounded-md bg-rose-100 dark:bg-rose-950 text-rose-700 dark:text-rose-300 text-[10px] font-extrabold">⚠️ ${Number(item.violation_count)}x pelanggaran</span>`
            : '';

        const innerActions = buildCardActionsHtml(item);
        const actionsHtml = (item.exam_id && item.session_id)
            ? `<div data-actions-box class="pt-2.5 mt-2.5 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-1.5">${innerActions}</div>`
            : '';

        return `
            <div data-student-card="${Number(item.student_id)}" class="rounded-3xl bg-white dark:bg-slate-900 border ${style.cardBorder} shadow-sm overflow-hidden flex flex-col">
                <!-- Live Video CCTV Box -->
                <div data-live-viewport data-session-id="${sid}" data-is-online="${isOnline ? '1' : '0'}"
                     onclick="openZoomModal(${Number(item.student_id)})"
                     class="relative aspect-video bg-slate-950 overflow-hidden cursor-zoom-in">
                    ${cameraViewportHtml}

                    <!-- Top Overlay: Room & Seat -->
                    <div class="absolute top-2.5 left-2.5 px-2 py-0.5 rounded-lg bg-slate-950/80 backdrop-blur-xs text-white text-[10px] font-extrabold border border-white/10">
                        🚪 ${escapeHtml(item.room_name)} • ${escapeHtml(item.seat_number || '-')}
                    </div>

                    <!-- Top Right Overlay: Live Video / Snapshot Age -->
                    <div class="absolute top-2.5 right-2.5 px-2 py-0.5 rounded-lg bg-slate-950/80 backdrop-blur-xs text-slate-200 text-[10px] font-mono border border-white/10 flex items-center gap-1.5">
                        <span data-presence-dot class="w-1.5 h-1.5 rounded-full ${style.dot} ${isOnline ? 'animate-pulse' : ''}"></span>
                        <span data-ago-text>${escapeHtml(agoText)}</span>
                    </div>

                    <!-- Bottom Status Strip -->
                    <div class="absolute bottom-2 left-2 right-2 flex items-center justify-between gap-2">
                        <span data-live-badge="${sid}" class="px-2.5 py-0.5 rounded-lg text-[10px] font-black shadow-sm ${style.badgeBg}">
                            ${style.icon} ${escapeHtml(item.presence_label)}
                        </span>
                    </div>
                </div>

                <!-- Student Metadata -->
                <div class="p-4 flex-1 flex flex-col justify-between">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <h3 class="text-sm font-black text-slate-900 dark:text-white truncate">${escapeHtml(item.student_name)}</h3>
                                <div class="text-[11px] text-slate-500 dark:text-slate-400">
                                    NIS: ${escapeHtml(item.student_nis)} •
                                    <span class="font-bold text-indigo-600 dark:text-indigo-400">${escapeHtml(item.class_name)}</span>
                                </div>
                            </div>
                            <div data-violation-slot>${violationBadge}</div>
                        </div>

                        ${examInfoHtml}
                    </div>

                    ${actionsHtml}
                </div>
            </div>
        `;
    }

    function openZoomModal(studentId) {
        const item = (currentPayload.students || []).find((s) => Number(s.student_id) === Number(studentId));
        if (!item) {
            return;
        }
        const switchingStudent = activeZoomStudentId !== Number(item.student_id);
        activeZoomStudentId = Number(item.student_id);
        activeZoomSessionId = Number(item.session_id || 0);

        document.getElementById('zoomStudentName').textContent = `${item.student_name} (${item.class_name})`;
        document.getElementById('zoomStudentMeta').textContent = `${item.room_name} • Kursi ${item.seat_number || '-'} • Status: ${item.presence_label}`;

        const imgEl = document.getElementById('zoomCameraImage');
        const emptyEl = document.getElementById('zoomCameraEmpty');
        if (item.camera_feed_url) {
            if (switchingStudent || !imgEl.getAttribute('src')) {
                const rawUrl = String(item.camera_feed_url);
                imgEl.src = rawUrl + (rawUrl.includes('?') ? '&' : '?') + 't=' + Date.now();
            }
            imgEl.classList.remove('hidden');
            emptyEl.classList.add('hidden');
        } else {
            imgEl.classList.add('hidden');
            if (item.presence_state !== 'online') {
                emptyEl.classList.remove('hidden');
            } else {
                emptyEl.classList.add('hidden');
            }
        }

        document.getElementById('zoomExamInfo').textContent = item.exam_title
            ? `Ujian: ${item.subject_name || ''} — ${item.exam_title}`
            : 'Belum memulai ujian';

        const actionsEl = document.getElementById('zoomActionsContainer');
        if (item.exam_id && item.session_id) {
            let btns = '';
            if (item.is_blocked) {
                btns += `<button type="button" onclick="proctorSessionAction(${Number(item.exam_id)}, ${Number(item.session_id)}, 'unblock')" class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-extrabold">🔓 Buka Blokir</button>`;
            }
            const toggleLabel = item.is_allowed ? '🔒 Kunci Sesi' : '✅ Izinkan Sesi';
            btns += `<button type="button" onclick="proctorSessionAction(${Number(item.exam_id)}, ${Number(item.session_id)}, 'toggle-access')" class="px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-extrabold">${toggleLabel}</button>`;
            actionsEl.innerHTML = btns;
        } else {
            actionsEl.innerHTML = '';
        }

        document.getElementById('cameraZoomModal').classList.remove('hidden');
        if (liveVideoProctor) {
            liveVideoProctor.refreshViewports(document);
            if (switchingStudent) {
                liveVideoProctor.syncNow();
            }
        }
    }

    function closeZoomModal() {
        activeZoomStudentId = null;
        activeZoomSessionId = null;
        const zoomVideo = document.getElementById('zoomCameraVideo');
        if (zoomVideo) {
            zoomVideo.srcObject = null;
            zoomVideo.classList.add('hidden');
        }
        const zoomCanvas = document.getElementById('zoomCameraCanvas');
        if (zoomCanvas) {
            zoomCanvas.classList.add('hidden');
        }
        document.getElementById('cameraZoomModal').classList.add('hidden');
        if (liveVideoProctor) {
            liveVideoProctor.refreshViewports(document);
        }
    }

    async function proctorSessionAction(examId, sessionId, action) {
        try {
            const url = `/cbt/exams/${Number(examId)}/sessions/${Number(sessionId)}/${action}`;
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({}),
            });
            if (res.ok) {
                closeZoomModal();
                await fetchRoomMonitorFeed(true);
            }
        } catch (err) {
            console.error('Aksi pengawas ruang gagal:', err);
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        if (typeof window.CbtLiveVideoProctor === 'function') {
            liveVideoProctor = new window.CbtLiveVideoProctor({
                syncUrl: WEBRTC_PROCTOR_SYNC_URL,
                csrfToken: CSRF_TOKEN,
                iceServers: currentPayload.webrtc_ice_servers || [],
                maxStreams: Number(currentPayload.webrtc_max_streams || 12),
                fallbackIntervalMs: Number(currentPayload.live_fallback_interval_ms || 260),
                zoomIntervalMs: Number(currentPayload.live_zoom_interval_ms || 150),
                getZoomSessionId: () => activeZoomSessionId,
                getVisibleSessions: () => (currentPageItems || [])
                    .filter((item) => Number(item.session_id || 0) > 0)
                    .map((item) => ({
                        sessionId: Number(item.session_id),
                        examId: Number(item.exam_id || 0),
                        isOnline: item.presence_state === 'online',
                        cameraFeedUrl: item.camera_feed_url || ''
                    }))
            });
            liveVideoProctor.start();
        }
        renderAllMonitorSections();
        startAutoSyncLoop();
    });
</script>
@endsection
