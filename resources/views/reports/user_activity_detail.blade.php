@extends('layouts.app')

@section('title', 'Detail Aktivitas & Dimensi: ' . $user->name)

@section('content')
@php
    $badgeTone = static function (string $color): string {
        return match ($color) {
            'emerald' => 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border-emerald-500/25',
            'indigo' => 'bg-indigo-500/10 text-indigo-700 dark:text-indigo-300 border-indigo-500/25',
            'violet' => 'bg-violet-500/10 text-violet-700 dark:text-violet-300 border-violet-500/25',
            'cyan' => 'bg-cyan-500/10 text-cyan-700 dark:text-cyan-300 border-cyan-500/25',
            'blue' => 'bg-blue-500/10 text-blue-700 dark:text-blue-300 border-blue-500/25',
            'teal' => 'bg-teal-500/10 text-teal-700 dark:text-teal-300 border-teal-500/25',
            'amber' => 'bg-amber-500/10 text-amber-700 dark:text-amber-300 border-amber-500/25',
            'fuchsia' => 'bg-fuchsia-500/10 text-fuchsia-700 dark:text-fuchsia-300 border-fuchsia-500/25',
            'sky' => 'bg-sky-500/10 text-sky-700 dark:text-sky-300 border-sky-500/25',
            default => 'bg-slate-500/10 text-slate-700 dark:text-slate-300 border-slate-500/25',
        };
    };

    $barTone = static function (string $color): string {
        return match ($color) {
            'emerald' => 'bg-emerald-500',
            'indigo' => 'bg-indigo-500',
            'violet' => 'bg-violet-500',
            'cyan' => 'bg-cyan-500',
            'blue' => 'bg-blue-500',
            'teal' => 'bg-teal-500',
            'amber' => 'bg-amber-500',
            'fuchsia' => 'bg-fuchsia-500',
            'sky' => 'bg-sky-500',
            default => 'bg-slate-500',
        };
    };

    $metrics = $summary['metrics'];
@endphp

<div class="space-y-6 max-w-7xl 2xl:max-w-[1600px] 3xl:max-w-[1880px] mx-auto">
    <!-- Header Profil & Aksi Cepat -->
    <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 rounded-3xl p-6 sm:p-8 text-white shadow-xl flex flex-col lg:flex-row lg:items-center justify-between gap-6 border border-white/10">
        <div class="space-y-2">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('reports.user_activity') }}" class="px-3 py-1 rounded-full bg-white/10 hover:bg-white/20 text-xs font-semibold text-slate-200 transition inline-flex items-center gap-1.5 print:hidden">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    <span>Kembali ke Rekap</span>
                </a>
                <span class="px-3 py-1 rounded-full bg-indigo-500/20 border border-indigo-400/30 text-xs font-bold text-indigo-200">
                    {{ strtoupper(str_replace('_', ' ', $user->role)) }}
                </span>
                @if($user->student?->schoolClass)
                    <span class="px-3 py-1 rounded-full bg-emerald-500/20 border border-emerald-400/30 text-xs font-bold text-emerald-200">
                        Kelas {{ $user->student->schoolClass->name }}
                    </span>
                @endif
                @if($user->teacher?->homeroomClass)
                    <span class="px-3 py-1 rounded-full bg-amber-500/20 border border-amber-400/30 text-xs font-bold text-amber-200">
                        Wali Kelas {{ $user->teacher->homeroomClass->name }}
                    </span>
                @endif
            </div>

            <h1 class="text-2xl sm:text-3xl font-black tracking-tight">Detail Aktivitas: {{ $user->name }}</h1>
            <p class="text-xs sm:text-sm text-slate-300">
                Username / Identitas: <strong>{{ $user->username }}</strong>
                @if($user->email)
                    &bull; {{ $user->email }}
                @endif
                @if($startDate || $endDate)
                    &bull; Periode: <strong>{{ $startDate ?: 'Awal' }} s.d. {{ $endDate ?: 'Sekarang' }}</strong>
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0 print:hidden">
            <button type="button" onclick="window.print()"
                class="px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-xs shadow-lg transition inline-flex items-center gap-2 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                <span>Cetak Rincian Aktivitas</span>
            </button>
        </div>
    </div>

    <!-- Callout Konteks Sesi Jika Login = 0 Namun Ada Aktivitas -->
    @if($metrics['session_context_note'])
        <div class="bg-amber-50 dark:bg-amber-950/30 border border-amber-300 dark:border-amber-700/60 rounded-2xl p-4 text-xs text-amber-900 dark:text-amber-200 flex items-start gap-3">
            <svg class="w-5 h-5 text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <div>
                <div class="font-bold">Penjelasan Mengapa Login Tercatat 0 Kali Meski Ada Aktivitas Sistem:</div>
                <p class="mt-0.5 leading-relaxed">{{ $metrics['session_context_note'] }}</p>
            </div>
        </div>
    @endif

    <!-- Ringkasan Metrik Akurat -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4">
        <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Frekuensi Masuk</div>
            <div class="mt-2 text-2xl font-black text-emerald-600 dark:text-emerald-400">{{ $loginCount }} Kali</div>
            <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                {{ $metrics['direct_login_count'] }} manual/2FA &bull; {{ $metrics['remember_login_count'] }} ingat saya
            </div>
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Aktivitas Kerja Sistem</div>
            <div class="mt-2 text-2xl font-black text-indigo-600 dark:text-indigo-400">{{ $totalActivities }} Aksi</div>
            <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                Total seluruh log audit: {{ $metrics['total_logs_count'] }} entri
            </div>
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Hari Aktif</div>
            <div class="mt-2 text-2xl font-black text-cyan-600 dark:text-cyan-400">{{ $metrics['active_days_count'] }} Hari</div>
            <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                Sejak: {{ $metrics['first_activity_at'] ? $metrics['first_activity_at']->format('d M Y') : '-' }}
            </div>
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Terakhir Login</div>
            <div class="mt-2 text-base font-black text-slate-900 dark:text-white">
                {{ $lastLogin ? $lastLogin->created_at->format('d M Y H:i') : 'Belum Pernah' }}
            </div>
            <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                Aksi terakhir: {{ $metrics['last_activity_at'] ? $metrics['last_activity_at']->format('d M Y H:i') : '-' }}
            </div>
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Switch Role Admin</div>
            <div class="mt-2 text-2xl font-black text-purple-600 dark:text-purple-400">{{ $metrics['admin_switch_count'] }} Kali</div>
            <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                Akses simulasi oleh administrator
            </div>
        </div>
    </div>

    <!-- Bagian 1: Apa yang Sudah Dikerjakan (Capaian Nyata di Modul) -->
    <div class="bg-white dark:bg-slate-900 rounded-2xl p-6 border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="text-lg font-black text-slate-900 dark:text-white">Ringkasan Pekerjaan &amp; Hasil Nyata di Aplikasi</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Rekapitulasi apa yang sudah dikerjakan oleh <strong>{{ $user->name }}</strong> langsung dari data operasional LMS, CBT, Rapor Kurnas, Kurikulum, Presensi, dan Kesiswaan.
                </p>
            </div>
        </div>

        @if($summary['work_cards'] !== [])
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                @foreach($summary['work_cards'] as $card)
                    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/50 p-4 flex flex-col justify-between gap-3">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $badgeTone($card['color']) }}">
                                    {{ strtoupper($card['category']) }}
                                </span>
                                <span class="text-lg font-black text-slate-900 dark:text-white">{{ number_format($card['count'], 0, ',', '.') }}</span>
                            </div>
                            <h3 class="mt-2 text-sm font-bold text-slate-900 dark:text-white">{{ $card['label'] }}</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $card['unit'] }}</p>
                        </div>

                        @if($card['details'] !== [])
                            <ul class="space-y-1 border-t border-slate-200 dark:border-slate-700/70 pt-2.5 text-[11px] text-slate-600 dark:text-slate-300">
                                @foreach($card['details'] as $detailLine)
                                    <li class="flex items-start gap-1.5">
                                        <span class="text-emerald-500 font-bold shrink-0">&bull;</span>
                                        <span class="line-clamp-2">{{ $detailLine }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endforeach
            </div>
        @else
            <div class="rounded-xl border border-dashed border-slate-300 dark:border-slate-700 p-6 text-center text-xs text-slate-500 dark:text-slate-400">
                Belum terdapat data hasil kerja operasional pada tabel modul untuk periode yang dipilih.
            </div>
        @endif
    </div>

    <!-- Bagian 2: Dimensi Aktivitas per Modul & Perangkat -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white dark:bg-slate-900 rounded-2xl p-6 border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-black text-slate-900 dark:text-white">Dimensi Aktivitas per Modul</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Klik dimensi modul untuk memfilter linimasa di bawah.</p>
                </div>
                @if($dimension !== 'all')
                    <a href="{{ route('reports.user_activity_detail', array_filter(['user' => $user->id, 'start_date' => $startDate, 'end_date' => $endDate])) }}"
                        class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline">
                        Tampilkan Semua Dimensi
                    </a>
                @endif
            </div>

            @if($summary['dimensions'] !== [])
                <div class="space-y-3">
                    @foreach($summary['dimensions'] as $dim)
                        <a href="{{ route('reports.user_activity_detail', array_filter(['user' => $user->id, 'dimension' => $dim['key'], 'start_date' => $startDate, 'end_date' => $endDate])) }}"
                            class="block p-3 rounded-xl border transition {{ $dimension === $dim['key'] ? 'border-indigo-500 bg-indigo-500/5' : 'border-slate-200 dark:border-slate-800 hover:border-indigo-400' }}">
                            <div class="flex items-center justify-between text-xs mb-1.5">
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded-md border text-[10px] font-bold {{ $badgeTone($dim['color']) }}">{{ $dim['short'] }}</span>
                                    <span class="font-bold text-slate-800 dark:text-slate-200">{{ $dim['label'] }}</span>
                                </div>
                                <div class="font-bold text-slate-700 dark:text-slate-300">
                                    {{ $dim['count'] }} log <span class="text-slate-400">({{ $dim['percentage'] }}%)</span>
                                </div>
                            </div>
                            <div class="w-full h-2 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                <div class="h-full rounded-full {{ $barTone($dim['color']) }}" style="width: {{ max(4, min(100, $dim['percentage'])) }}%"></div>
                            </div>
                        </a>
                    @endforeach
                </div>
            @else
                <div class="text-xs text-slate-500 dark:text-slate-400 py-4 text-center">Belum ada distribusi dimensi log.</div>
            @endif
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-2xl p-6 border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
            <h2 class="text-base font-black text-slate-900 dark:text-white">Riwayat Perangkat &amp; IP Akses</h2>
            @if($summary['recent_devices'] !== [])
                <div class="space-y-2.5">
                    @foreach($summary['recent_devices'] as $dev)
                        <div class="rounded-xl border border-slate-200 dark:border-slate-800 p-3 text-xs bg-slate-50/70 dark:bg-slate-800/40">
                            <div class="flex items-center justify-between font-bold text-slate-800 dark:text-slate-200">
                                <span>{{ $dev['agent'] }}</span>
                                <span class="text-indigo-600 dark:text-indigo-400">{{ $dev['count'] }}x</span>
                            </div>
                            <div class="mt-1 text-[11px] font-mono text-slate-500 dark:text-slate-400 break-all">IP: {{ $dev['ip'] }}</div>
                            <div class="mt-0.5 text-[11px] text-slate-400">Terakhir: {{ $dev['last_seen'] }}</div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-xs text-slate-500 dark:text-slate-400 py-4 text-center">Tidak ada metadata perangkat tercatat.</div>
            @endif
        </div>
    </div>

    <!-- Bagian 3: Filter & Linimasa Detail Apa yang Dilakukan -->
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs overflow-hidden">
        <div class="p-5 border-b border-slate-200 dark:border-slate-800 space-y-4">
            <div>
                <h2 class="text-base font-black text-slate-900 dark:text-white">Linimasa Rinci Apa yang Dilakukan Pengguna</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Menampilkan uraian jelas setiap aktivitas, target data, nilai perubahan, dan status sesi.</p>
            </div>

            <form method="GET" action="{{ route('reports.user_activity_detail', $user->id) }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 print:hidden">
                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Dimensi Modul</label>
                    <select name="dimension" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-xs text-slate-900 dark:text-white">
                        <option value="all" {{ $dimension === 'all' ? 'selected' : '' }}>Semua Modul</option>
                        @foreach($dimensionsCatalog as $dimKey => $dimMeta)
                            <option value="{{ $dimKey }}" {{ $dimension === $dimKey ? 'selected' : '' }}>{{ $dimMeta['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Jenis Aktivitas</label>
                    <select name="scope" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-xs text-slate-900 dark:text-white">
                        <option value="all" {{ $scope === 'all' ? 'selected' : '' }}>Semua Aktivitas</option>
                        <option value="actions_only" {{ $scope === 'actions_only' ? 'selected' : '' }}>Hanya Aktivitas Kerja</option>
                        <option value="logins_only" {{ $scope === 'logins_only' ? 'selected' : '' }}>Hanya Riwayat Masuk (Login)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Dari Tanggal</label>
                    <input type="date" name="start_date" value="{{ $startDate }}"
                        class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-xs text-slate-900 dark:text-white">
                </div>

                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Sampai Tanggal</label>
                    <input type="date" name="end_date" value="{{ $endDate }}"
                        class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-xs text-slate-900 dark:text-white">
                </div>

                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400 mb-1">Kata Kunci</label>
                    <input type="text" name="q" value="{{ $search }}" placeholder="Cari keterangan / IP..."
                        class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-xs text-slate-900 dark:text-white">
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="grow px-3 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs transition cursor-pointer">
                        Filter
                    </button>
                    <a href="{{ route('reports.user_activity_detail', $user->id) }}" class="px-3 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-semibold text-xs">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                <thead class="bg-slate-50 dark:bg-slate-800/80 text-slate-600 dark:text-slate-300 uppercase tracking-wider text-[11px]">
                    <tr>
                        <th class="px-4 py-3 text-left font-bold w-40">Waktu Akses</th>
                        <th class="px-4 py-3 text-left font-bold w-40">Dimensi Modul</th>
                        <th class="px-4 py-3 text-left font-bold">Apa yang Dilakukan &amp; Rincian Data</th>
                        <th class="px-4 py-3 text-left font-bold w-48">IP &amp; Teknis</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/70">
                    @forelse($logs as $log)
                        @php
                            $p = $log->presented ?? \App\Services\AuditLogPresenterService::present($log);
                        @endphp
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 align-top">
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <div class="font-bold text-slate-900 dark:text-white">{{ $log->created_at->format('d M Y') }}</div>
                                <div class="text-[11px] font-semibold text-indigo-600 dark:text-indigo-400">{{ $log->created_at->format('H:i:s') }} WIB</div>
                                <div class="text-[10px] text-slate-400 mt-0.5">{{ $log->created_at->diffForHumans() }}</div>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full border text-[11px] font-bold {{ $badgeTone($p['module_color']) }}">
                                    {{ $p['module_short'] }}
                                </span>
                                <div class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                                    {{ $p['target_label'] }}
                                </div>
                            </td>
                            <td class="px-4 py-3.5 space-y-1.5">
                                <div class="font-extrabold text-slate-900 dark:text-white flex flex-wrap items-center gap-2">
                                    <span>{{ $p['title'] }}</span>
                                    @if($p['actor_label'])
                                        <span class="px-2 py-0.5 rounded-md bg-purple-500/15 text-purple-700 dark:text-purple-300 text-[10px] font-bold">
                                            {{ $p['actor_label'] }}
                                        </span>
                                    @endif
                                </div>
                                <p class="text-slate-700 dark:text-slate-300 leading-relaxed">
                                    {{ $p['summary'] }}
                                </p>
                                @if($p['changes'] !== [])
                                    <div class="mt-2 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700/60 p-2.5 grid grid-cols-1 sm:grid-cols-2 gap-1.5 text-[11px]">
                                        @foreach($p['changes'] as $chg)
                                            <div class="flex flex-wrap items-baseline gap-1">
                                                <span class="font-bold text-slate-600 dark:text-slate-400">{{ $chg['key'] }}:</span>
                                                @if($chg['old'] !== null && $chg['old'] !== '' && $chg['old'] !== $chg['new'])
                                                    <span class="line-through text-rose-500">{{ $chg['old'] }}</span>
                                                    <span class="text-slate-400">&rarr;</span>
                                                @endif
                                                <span class="font-semibold text-slate-900 dark:text-white">{{ $chg['new'] ?: '-' }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-[11px] text-slate-500 dark:text-slate-400">
                                <div class="font-mono text-slate-700 dark:text-slate-300">{{ $log->ip_address ?: '-' }}</div>
                                <div class="mt-1 inline-block px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 font-mono text-[10px] text-slate-500 dark:text-slate-400">
                                    {{ $log->action }}
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-12 text-center text-slate-500 dark:text-slate-400">
                                Belum ada log aktivitas pada filter yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
            <div class="px-5 py-4 border-t border-slate-200 dark:border-slate-800 print:hidden">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
