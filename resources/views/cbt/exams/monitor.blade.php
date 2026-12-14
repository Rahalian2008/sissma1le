@extends('layouts.app')

@section('title', 'Live Monitor Pengawas & Kamera Wajah - ' . $exam->title)

@section('content')
<style>
    .bg-indigo-950\/85 { background-color: rgba(30, 27, 75, 0.85); }
    .bg-black\/70 { background-color: rgba(0, 0, 0, 0.7); }
</style>
<script src="{{ asset('js/cbt-live-video.js') }}?v=3"></script>
<div class="space-y-6" x-data="cbtProctorMonitor({
    examId: {{ $exam->id }},
    feedUrl: '{{ route('cbt.exams.monitor_feed', $exam->id, false) }}',
    webrtcSyncUrl: '{{ route('cbt.webrtc.proctor_sync', [], false) }}',
    iceServers: @js(config('cbt.webrtc.ice_servers', [])),
    maxStreams: {{ (int) config('cbt.webrtc.max_concurrent_streams', 12) }},
    fallbackIntervalMs: {{ (int) config('cbt.live_stream.fallback_interval_ms', 260) }},
    zoomIntervalMs: {{ (int) config('cbt.live_stream.zoom_fallback_interval_ms', 150) }},
    csrfToken: '{{ csrf_token() }}',
    initialRoom: '{{ addslashes($selectedRoom ?? '') }}'
})" x-init="initMonitor()">

    <!-- HEADER MONITOR PENGAWAS -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <a href="{{ route('cbt.exams.show', $exam->id) }}" class="text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:underline flex items-center gap-1">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    Kembali ke Detail Ujian
                </a>
                <span class="text-slate-400">&bull;</span>
                <span class="text-[11px] font-bold text-indigo-600 dark:text-indigo-400">{{ $exam->type_label }}</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-black tracking-tight text-slate-900 dark:text-white flex items-center gap-2.5">
                <span class="p-2 rounded-xl bg-rose-500/10 text-rose-600 dark:text-rose-400">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                </span>
                Live Monitor Kamera &amp; Pengawas: {{ $exam->title }}
            </h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                Kontrol langsung kamera wajah siswa, pantauan pelanggaran keamanan, serta pengaturan akses per ruangan oleh Admin &amp; Wakasek Kurikulum.
            </p>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
            <button type="button" @click="autoRefresh = !autoRefresh"
                    :class="autoRefresh ? 'bg-emerald-600 text-white' : 'bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-200'"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold shadow-xs transition cursor-pointer">
                <span class="w-2 h-2 rounded-full" :class="autoRefresh ? 'bg-white animate-ping' : 'bg-slate-500'"></span>
                <span x-text="autoRefresh ? 'Auto-Sync Kamera 6dtk' : 'Auto-Sync Dijeda'"></span>
            </button>

            <button type="button" @click="fetchFeed()" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 shadow-sm transition cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                Refresh Kamera
            </button>

            <div class="px-3 py-2 bg-indigo-50 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-800/60 rounded-xl text-xs font-mono font-bold text-indigo-700 dark:text-indigo-300">
                TOKEN: <span class="tracking-widest">{{ $exam->token ?? '-' }}</span>
            </div>
        </div>
    </div>

    <!-- STATS CARDS -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        <div class="bg-white dark:bg-slate-800 p-4 rounded-2xl border border-slate-200/80 dark:border-slate-700/80 shadow-sm">
            <div class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Total Peserta</div>
            <div class="text-2xl font-black text-slate-800 dark:text-white mt-1" x-text="stats.total">{{ $stats['total'] }}</div>
        </div>
        <div class="bg-white dark:bg-slate-800 p-4 rounded-2xl border border-slate-200/80 dark:border-slate-700/80 shadow-sm">
            <div class="text-[11px] font-semibold text-amber-600 dark:text-amber-400">Mengerjakan</div>
            <div class="text-2xl font-black text-amber-600 dark:text-amber-400 mt-1" x-text="stats.in_progress">{{ $stats['in_progress'] }}</div>
        </div>
        <div class="bg-white dark:bg-slate-800 p-4 rounded-2xl border border-cyan-200 dark:border-cyan-900/60 shadow-sm">
            <div class="text-[11px] font-semibold text-cyan-600 dark:text-cyan-400">📹 Kamera Aktif</div>
            <div class="text-2xl font-black text-cyan-600 dark:text-cyan-400 mt-1" x-text="stats.camera_active">{{ $stats['camera_active'] }}</div>
        </div>
        <div class="bg-white dark:bg-slate-800 p-4 rounded-2xl border border-rose-200 dark:border-rose-900/60 shadow-sm">
            <div class="text-[11px] font-semibold text-rose-600 dark:text-rose-400">⚠️ Kamera Mati</div>
            <div class="text-2xl font-black text-rose-600 dark:text-rose-400 mt-1" x-text="stats.camera_off">{{ $stats['camera_off'] }}</div>
        </div>
        <div class="bg-white dark:bg-slate-800 p-4 rounded-2xl border border-emerald-200 dark:border-emerald-900/60 shadow-sm">
            <div class="text-[11px] font-semibold text-emerald-600 dark:text-emerald-400">Selesai</div>
            <div class="text-2xl font-black text-emerald-600 dark:text-emerald-400 mt-1" x-text="stats.submitted">{{ $stats['submitted'] }}</div>
        </div>
        <div class="bg-white dark:bg-slate-800 p-4 rounded-2xl border border-rose-300 dark:border-rose-900/60 shadow-sm">
            <div class="text-[11px] font-semibold text-rose-600 dark:text-rose-400">Terblokir</div>
            <div class="text-2xl font-black text-rose-600 dark:text-rose-400 mt-1" x-text="stats.blocked">{{ $stats['blocked'] }}</div>
        </div>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-sm flex items-center justify-between">
            <span>{{ session('success') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700">&times;</button>
        </div>
    @endif

    <!-- FILTER RUANG UJIAN -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200/80 dark:border-slate-700/80 p-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-1.5 text-xs">
            <span class="font-bold text-slate-600 dark:text-slate-300 mr-1">Filter Ruang:</span>
            <button type="button" @click="setRoom('')"
                    :class="roomFilter === '' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-700 dark:bg-slate-900 dark:text-slate-300'"
                    class="px-3 py-1.5 rounded-xl font-bold cursor-pointer">
                Semua Ruang
            </button>
            @foreach($availableRooms as $r)
                <button type="button" @click="setRoom('{{ addslashes($r) }}')"
                        :class="roomFilter === '{{ addslashes($r) }}' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-700 dark:bg-slate-900 dark:text-slate-300'"
                        class="px-3 py-1.5 rounded-xl font-bold cursor-pointer">
                    {{ $r }}
                </button>
            @endforeach
        </div>
        <div class="flex items-center gap-2">
            <input type="text" x-model="search" placeholder="Cari nama / NIS..." class="w-48 sm:w-56 text-xs rounded-xl bg-slate-50 dark:bg-slate-900 border-slate-200 dark:border-slate-700 px-3 py-2 text-slate-800 dark:text-slate-200">
            <select x-model="filterStatus" class="text-xs rounded-xl bg-slate-50 dark:bg-slate-900 border-slate-200 dark:border-slate-700 py-2 px-3 text-slate-800 dark:text-slate-200">
                <option value="">Semua Status</option>
                <option value="in_progress">Mengerjakan</option>
                <option value="blocked">Terblokir</option>
                <option value="submitted">Selesai</option>
                <option value="not_started">Belum Mulai</option>
            </select>
        </div>
    </div>

    <!-- PANEL PANTAUAN KAMERA WAJAH SISWA (LIVE GRID ADMIN & WAKASEK KURIKULUM) -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200/80 dark:border-slate-700/80 p-5 space-y-4 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-100 dark:border-slate-700">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-rose-500 animate-pulse"></span>
                <h2 class="font-black text-slate-900 dark:text-white text-base">Pantauan Kamera Wajah Peserta (Live Proctoring)</h2>
            </div>
            <span class="text-[11px] text-slate-500 dark:text-slate-400">
                Klik foto peserta untuk memperbesar &bull; Sinkron server terakhir: <strong class="font-mono" x-text="lastSyncAt || '-'"></strong>
            </span>
        </div>

        <template x-if="filteredCameraSessions.length === 0">
            <div class="py-10 text-center text-xs text-slate-400">
                Tidak ada peserta sesuai filter ruang/status saat ini.
            </div>
        </template>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4" x-show="filteredCameraSessions.length > 0">
            <template x-for="item in filteredCameraSessions" :key="item.id">
                <div class="rounded-2xl border overflow-hidden flex flex-col justify-between transition bg-slate-50 dark:bg-slate-900/60"
                     :class="item.is_blocked ? 'border-rose-400 dark:border-rose-700' : (item.status === 'in_progress' && item.camera_status === 'active' ? 'border-cyan-300 dark:border-cyan-800' : 'border-slate-200 dark:border-slate-700')">

                    <!-- FRAME VIDEO LIVE KAMERA WAJAH -->
                    <div class="relative aspect-video bg-slate-950 cursor-pointer group overflow-hidden"
                         data-live-viewport
                         :data-session-id="item.id"
                         :data-is-online="(item.status === 'in_progress' && item.camera_status === 'active' && !item.is_camera_stale) ? '1' : '0'"
                         @click="openZoom(item)">
                        <img data-live-poster :src="item.camera_feed_url ? (item.camera_feed_url + (item.camera_feed_url.includes('?') ? '&' : '?') + 't=' + feedNonce) : ''" :alt="item.student_name" decoding="async" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                        <canvas :data-live-canvas="item.id" width="320" height="240" class="hidden absolute inset-0 w-full h-full object-cover"></canvas>
                        <video :data-live-video="item.id" autoplay muted playsinline class="hidden absolute inset-0 w-full h-full object-cover"></video>

                        <div class="absolute top-2 left-2 flex items-center gap-1">
                            <template x-if="item.camera_status === 'active' && !item.is_camera_stale">
                                <span class="px-2 py-0.5 rounded-md bg-emerald-600/90 text-white text-[10px] font-black flex items-center gap-1">
                                    <span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span>
                                    <span :data-live-badge="item.id">LIVE CCTV</span>
                                </span>
                            </template>
                            <template x-if="item.status === 'in_progress' && (item.camera_status !== 'active' || item.is_camera_stale)">
                                <span class="px-2 py-0.5 rounded-md bg-rose-600/90 text-white text-[10px] font-black">
                                    ⚠️ KAMERA OFF
                                </span>
                            </template>
                            <template x-if="item.status !== 'in_progress'">
                                <span class="px-2 py-0.5 rounded-md bg-slate-900/80 text-slate-200 text-[10px] font-bold uppercase" x-text="item.status === 'submitted' ? 'SELESAI' : 'BELUM MULAI'"></span>
                            </template>
                        </div>

                        <span class="absolute top-2 right-2 px-2 py-0.5 rounded-md bg-indigo-950/85 text-indigo-200 text-[10px] font-bold" x-text="item.room_name"></span>

                        <template x-if="item.last_camera_at">
                            <span class="absolute bottom-2 right-2 px-1.5 py-0.5 rounded bg-black/70 text-slate-200 text-[10px] font-mono" x-text="'📷 ' + item.last_camera_at"></span>
                        </template>
                    </div>

                    <!-- INFO & KONTROL PESERTA -->
                    <div class="p-3.5 space-y-2.5 text-xs">
                        <div>
                            <div class="font-extrabold text-slate-900 dark:text-white truncate" x-text="item.student_name"></div>
                            <div class="text-[11px] text-slate-500 dark:text-slate-400 flex items-center justify-between gap-2 mt-0.5">
                                <span x-text="'NIS: ' + item.student_nis + ' • ' + item.class_name"></span>
                                <span class="font-mono font-bold text-indigo-600 dark:text-indigo-400" x-show="item.status === 'in_progress'" x-text="formatSeconds(item.remaining_seconds)"></span>
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-1.5 pt-2 border-t border-slate-200/70 dark:border-slate-700/70">
                            <div class="flex items-center gap-1">
                                <span x-show="item.is_blocked" class="px-2 py-0.5 rounded bg-rose-100 text-rose-700 text-[10px] font-black">Terblokir</span>
                                <span x-show="!item.is_blocked && item.violation_count > 0" class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold" x-text="item.violation_count + 'x Pelanggaran'"></span>
                                <span x-show="!item.is_allowed" class="px-2 py-0.5 rounded bg-slate-200 text-slate-700 text-[10px] font-bold">Dikunci</span>
                            </div>

                            <div class="flex items-center gap-1">
                                <template x-if="item.is_blocked">
                                    <button type="button" @click="unblockStudent(item)" class="px-2.5 py-1 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-[10px] font-black cursor-pointer">
                                        Buka Blokir
                                    </button>
                                </template>
                                <button type="button" @click="toggleAccess(item)"
                                        :class="item.is_allowed ? 'bg-amber-50 text-amber-700 border-amber-300 hover:bg-amber-100' : 'bg-emerald-600 text-white border-emerald-600 hover:bg-emerald-700'"
                                        class="px-2.5 py-1 rounded-lg border text-[10px] font-bold cursor-pointer"
                                        x-text="item.is_allowed ? 'Kunci' : 'Izinkan'">
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <!-- TABEL DETAIL MONITORING -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200/80 dark:border-slate-700/80 shadow-sm overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-100 dark:border-slate-700 flex items-center justify-between gap-3">
            <h2 class="font-bold text-slate-800 dark:text-white text-base">Daftar Lengkap Sesi, Ruang &amp; Log Pelanggaran</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 dark:bg-slate-900/60 text-slate-600 dark:text-slate-400 font-bold border-b border-slate-200 dark:border-slate-700">
                    <tr>
                        <th class="py-3 px-4">Peserta &amp; Kelas</th>
                        <th class="py-3 px-4">Ruang Ujian</th>
                        <th class="py-3 px-4">Akun CBT</th>
                        <th class="py-3 px-4">Kamera &amp; Lokasi</th>
                        <th class="py-3 px-4">Mulai / Sisa Waktu</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-center">Pelanggaran</th>
                        <th class="py-3 px-4 text-right">Aksi Pengawas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-700/60 font-medium">
                    @forelse($sessions as $session)
                        @php
                            $student = $session->student;
                            $searchKey = strtolower(($student?->name ?? '').' '.($student?->nis ?? ''));
                            $statusKey = $session->is_blocked ? 'blocked' : $session->status;
                            $roomKey = $session->room_name ?? 'Ruang 01';
                        @endphp
                        <tr x-show="(search === '' || '{{ addslashes($searchKey) }}'.includes(search.toLowerCase())) && (filterStatus === '' || '{{ $statusKey }}' === filterStatus) && (roomFilter === '' || roomFilter === '{{ addslashes($roomKey) }}')" class="hover:bg-slate-50/80 dark:hover:bg-slate-700/30 transition">
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-slate-800 dark:text-slate-100 text-sm">{{ $student?->name ?? 'Siswa #'.$session->student_id }}</div>
                                <div class="text-[11px] text-slate-500 dark:text-slate-400 flex items-center gap-2 mt-0.5">
                                    <span>NIS: {{ $student?->nis ?? '-' }}</span>
                                    <span>&bull;</span>
                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-700 font-semibold">{{ $student?->schoolClass?->name ?? '-' }}</span>
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2 py-1 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 font-bold text-[11px]">
                                    {{ $roomKey }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 font-mono text-[11px]">
                                <div class="text-indigo-600 dark:text-indigo-400 font-bold">{{ $session->cbt_username ?? '-' }}</div>
                                <div class="text-slate-400">PIN: {{ $session->cbt_password ?? '-' }}</div>
                            </td>
                            <td class="py-3.5 px-4 text-[11px] text-slate-600 dark:text-slate-300">
                                <div class="font-bold {{ ($session->camera_status ?? 'inactive') === 'active' ? 'text-emerald-600' : 'text-slate-400' }}">
                                    📹 {{ strtoupper((string) ($session->camera_status ?? 'inactive')) }}
                                    @if($session->last_camera_at)
                                        ({{ $session->last_camera_at->format('H:i:s') }})
                                    @endif
                                </div>
                                <div>IP: <span class="font-mono">{{ $session->student_ip ?? 'Belum login' }}</span></div>
                            </td>
                            <td class="py-3.5 px-4 text-[11px]">
                                @if($session->started_at)
                                    <div class="text-slate-700 dark:text-slate-300">{{ $session->started_at->format('H:i:s') }}</div>
                                    <div class="font-mono text-xs font-bold {{ $session->remaining_seconds < 300 ? 'text-rose-600' : 'text-indigo-600 dark:text-indigo-400' }}">
                                        Sisa: {{ gmdate('H:i:s', max(0, $session->remaining_seconds)) }}
                                    </div>
                                @else
                                    <span class="text-slate-400">Belum masuk</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                @if($session->is_blocked)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-400">
                                        Terblokir ({{ $session->violation_count }}x)
                                    </span>
                                @elseif($session->status === 'submitted')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400">
                                        ✓ Selesai
                                    </span>
                                @elseif($session->status === 'in_progress')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-400">
                                        Mengerjakan
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300">
                                        Belum Mulai
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                @if($session->violation_count > 0)
                                    <span class="px-2 py-0.5 rounded-md font-bold text-xs bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300">
                                        {{ $session->violation_count }}x
                                    </span>
                                @else
                                    <span class="text-slate-400 text-xs">0</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    @if($session->is_blocked)
                                        <form method="POST" action="{{ route('cbt.exams.unblock', [$exam->id, $session->id]) }}" onsubmit="return confirm('Buka blokir ujian untuk siswa {{ addslashes($student?->name) }}?')">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs transition shadow-sm cursor-pointer">
                                                Buka Blokir
                                            </button>
                                        </form>
                                    @endif

                                    @if($session->violations->count() > 0)
                                        <button type="button" onclick="alert('LOG PELANGGARAN SISWA: {{ addslashes($student?->name) }}\n\n@foreach($session->violations as $v)[{{ $v->violation_time?->format("H:i:s") }}] {{ $v->violation_type }}: {{ addslashes($v->description) }}\n@endforeach')" class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 cursor-pointer" title="Lihat detail log pelanggaran">
                                            <svg class="w-4 h-4 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-slate-400">
                                Belum ada siswa yang terdaftar dalam sesi ujian ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODAL ZOOM KAMERA SISWA -->
    <template x-teleport="body">
        <div x-show="zoomSession !== null" x-cloak @keydown.escape.window="closeZoom()" @click.self="closeZoom()"
             class="fixed inset-0 overflow-y-auto bg-slate-950/85 backdrop-blur-sm" style="z-index: 120;">
            <div class="flex min-h-full items-center justify-center p-3 sm:p-6">
                <div class="bg-white dark:bg-slate-900 rounded-3xl max-w-xl w-full flex flex-col overflow-hidden border border-slate-700 shadow-2xl my-auto"
                     style="max-height: calc(100dvh - 1.5rem);" x-show="zoomSession !== null" @click.stop>
                    <div class="px-5 py-3.5 bg-slate-900 text-white flex items-center justify-between shrink-0">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-sm font-black" x-text="zoomSession ? zoomSession.student_name : ''"></span>
                                <span data-zoom-live-badge class="px-2 py-0.5 rounded-md bg-rose-600 text-white text-[10px] font-black uppercase">LIVE CCTV</span>
                            </div>
                            <div class="text-[11px] text-slate-300" x-text="zoomSession ? (zoomSession.room_name + ' • Kelas ' + zoomSession.class_name) : ''"></div>
                        </div>
                        <button type="button" @click="closeZoom()" class="text-slate-300 hover:text-white text-xl font-bold cursor-pointer">&times;</button>
                    </div>
                    <div class="bg-black flex items-center justify-center min-h-[260px] flex-1 min-h-0 overflow-hidden">
                        <video data-zoom-live-video autoplay muted playsinline class="hidden w-full max-h-[65vh] object-contain bg-black"></video>
                        <canvas data-zoom-live-canvas width="320" height="240" class="hidden w-full max-h-[65vh] object-contain bg-black"></canvas>
                        <img data-zoom-live-poster :src="(zoomSession && zoomSession.camera_feed_url) ? (zoomSession.camera_feed_url + (zoomSession.camera_feed_url.includes('?') ? '&' : '?') + 't=' + feedNonce) : ''" alt="Live Camera" class="w-full max-h-[65vh] object-contain">
                    </div>
                    <div class="p-4 flex flex-wrap items-center justify-between gap-2 text-xs shrink-0">
                        <span class="text-slate-500 font-mono" x-text="zoomSession && zoomSession.last_camera_at ? ('Diambil pukul: ' + zoomSession.last_camera_at) : 'Kamera belum mengirim foto'"></span>
                        <div class="flex items-center gap-2">
                            <template x-if="zoomSession && zoomSession.is_blocked">
                                <button type="button" @click="unblockStudent(zoomSession)" class="px-3.5 py-1.5 rounded-xl bg-rose-600 text-white font-bold cursor-pointer">Buka Blokir</button>
                            </template>
                            <button type="button" @click="zoomSession ? toggleAccess(zoomSession) : null"
                                    class="px-3.5 py-1.5 rounded-xl bg-amber-500 text-slate-950 font-bold cursor-pointer"
                                    x-text="zoomSession && zoomSession.is_allowed ? 'Kunci Akses Siswa' : 'Aktifkan Akses'"></button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </template>

</div>

<script>
function cbtProctorMonitor(config) {
    return {
        examId: config.examId,
        feedUrl: config.feedUrl,
        webrtcSyncUrl: config.webrtcSyncUrl || '/cbt/webrtc/proctor-sync',
        iceServers: Array.isArray(config.iceServers) ? config.iceServers : [],
        maxStreams: Number(config.maxStreams || 12),
        fallbackIntervalMs: Number(config.fallbackIntervalMs || 260),
        zoomIntervalMs: Number(config.zoomIntervalMs || 150),
        csrfToken: config.csrfToken || '',
        roomFilter: config.initialRoom || '',
        search: '',
        filterStatus: '',
        autoRefresh: true,
        lastSyncAt: '',
        feedNonce: Date.now(),
        zoomSession: null,
        stats: @json($stats),
        sessions: [],
        pollHandle: null,
        proctorVideo: null,

        get filteredCameraSessions() {
            const q = this.search.trim().toLowerCase();
            return this.sessions.filter((item) => {
                const matchSearch = !q || item.student_name.toLowerCase().includes(q) || String(item.student_nis).toLowerCase().includes(q);
                const statusKey = item.is_blocked ? 'blocked' : item.status;
                const matchStatus = !this.filterStatus || statusKey === this.filterStatus;
                const matchRoom = !this.roomFilter || item.room_name === this.roomFilter;
                return matchSearch && matchStatus && matchRoom;
            });
        },

        initMonitor() {
            if (typeof window.CbtLiveVideoProctor === 'function') {
                this.proctorVideo = new window.CbtLiveVideoProctor({
                    syncUrl: this.webrtcSyncUrl,
                    csrfToken: this.csrfToken,
                    iceServers: this.iceServers,
                    maxStreams: this.maxStreams,
                    fallbackIntervalMs: this.fallbackIntervalMs,
                    zoomIntervalMs: this.zoomIntervalMs,
                    getZoomSessionId: () => (this.zoomSession ? Number(this.zoomSession.id) : null),
                    getVisibleSessions: () => this.filteredCameraSessions.map((item) => ({
                        sessionId: Number(item.id),
                        examId: Number(this.examId),
                        isOnline: item.status === 'in_progress' && item.camera_status === 'active' && !item.is_camera_stale,
                        cameraFeedUrl: item.camera_feed_url || ''
                    }))
                });
                this.proctorVideo.start();
            }
            this.$watch('search', () => this.$nextTick(() => this.proctorVideo && this.proctorVideo.refreshViewports(document)));
            this.$watch('filterStatus', () => this.$nextTick(() => this.proctorVideo && this.proctorVideo.refreshViewports(document)));
            this.fetchFeed();
            this.pollHandle = setInterval(() => {
                if (this.autoRefresh && !document.hidden) {
                    this.fetchFeed();
                }
            }, 6000);
        },

        openZoom(item) {
            this.zoomSession = item;
            this.$nextTick(() => {
                if (this.proctorVideo) {
                    this.proctorVideo.refreshViewports(document);
                    this.proctorVideo.syncNow();
                }
            });
        },

        closeZoom() {
            this.zoomSession = null;
            const zoomVideo = document.querySelector('[data-zoom-live-video]');
            if (zoomVideo) {
                zoomVideo.srcObject = null;
                zoomVideo.classList.add('hidden');
            }
            const zoomCanvas = document.querySelector('[data-zoom-live-canvas]');
            if (zoomCanvas) {
                zoomCanvas.classList.add('hidden');
            }
            if (this.proctorVideo) {
                this.proctorVideo.refreshViewports(document);
            }
        },

        setRoom(r) {
            this.roomFilter = r;
            this.fetchFeed();
        },

        fetchFeed() {
            const url = this.roomFilter ? (this.feedUrl + '?room=' + encodeURIComponent(this.roomFilter)) : this.feedUrl;
            fetch(url, { headers: { 'Accept': 'application/json' } })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        this.stats = data.stats;
                        this.sessions = data.sessions || [];
                        this.lastSyncAt = data.server_time || '';
                        this.feedNonce = Date.now();
                        if (this.zoomSession) {
                            const updated = this.sessions.find(s => s.id === this.zoomSession.id);
                            if (updated) this.zoomSession = updated;
                        }
                        this.$nextTick(() => {
                            if (this.proctorVideo) {
                                this.proctorVideo.refreshViewports(document);
                                this.proctorVideo.syncNow();
                            }
                        });
                    }
                })
                .catch(() => {});
        },

        formatSeconds(sec) {
            const s = Math.max(0, Number(sec) || 0);
            const h = Math.floor(s / 3600);
            const m = Math.floor((s % 3600) / 60);
            const r = s % 60;
            return String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0') + ':' + String(r).padStart(2, '0');
        },

        unblockStudent(item) {
            fetch(`/cbt/exams/${this.examId}/sessions/${item.id}/unblock`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    'Accept': 'application/json'
                }
            }).then(() => this.fetchFeed());
        },

        toggleAccess(item) {
            fetch(`/cbt/exams/${this.examId}/sessions/${item.id}/toggle-access`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    'Accept': 'application/json'
                }
            }).then(() => this.fetchFeed());
        }
    };
}
</script>
@endsection
