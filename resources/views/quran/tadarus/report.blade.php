@extends('layouts.app')

@section('title', 'Laporan Monitoring & Audit Tadarus Pimpinan - SMAN 1 Lengkong')

@section('content')
<div class="space-y-6" x-data="{ tab: 'logs', period: '{{ $filters['period'] }}' }">

    <!-- NAVIGASI TADARUS MENYAMPING -->
    @include('quran.tadarus.partials.nav')

    <!-- HERO HEADER LAPORAN PIMPINAN -->
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-emerald-950 to-slate-950 p-6 sm:p-8 text-white border border-emerald-500/30 shadow-2xl">
        <div class="absolute -right-16 -top-16 w-80 h-80 rounded-full bg-emerald-500/15 blur-3xl pointer-events-none"></div>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-5">
            <div class="space-y-2 max-w-2xl">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest bg-amber-500/20 text-amber-300 border border-amber-400/30">
                        📋 {{ ($scope_mode ?? 'all') === 'homeroom' ? 'MONITORING WALI KELAS' : (($scope_mode ?? 'all') === 'tu_unit' ? 'MONITORING KEPALA TU' : 'KENDALI & AUDIT PIMPINAN SEKOLAH') }}
                    </span>
                    <span class="px-3 py-1 rounded-full text-[10px] font-bold bg-white/10 text-emerald-200">
                        {{ $range['label'] }}
                    </span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-black tracking-tight text-white">
                    Laporan Tadarus Al-Qur'an — {{ $scope_label ?? 'Seluruh Warga Sekolah' }}
                </h1>
                <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                    @if(($scope_mode ?? 'all') === 'homeroom')
                        Pantau keikutsertaan &amp; keabsahan bacaan siswa pada kelas binaan Anda secara langsung dan setujui catatan Mushaf Cetak.
                    @elseif(($scope_mode ?? 'all') === 'tu_unit')
                        Pantau keikutsertaan &amp; keabsahan bacaan Staf Tata Usaha (Tendik) serta daftar anggota yang belum bertadarus.
                    @else
                        Pantau keikutsertaan &amp; keabsahan bacaan <strong>Siswa, Dewan Guru, Kepala Sekolah, dan Staf Tata Usaha</strong> berbasis bukti durasi fokus, jangkauan layar, uji pemahaman ayat, serta daftar anggota yang belum bertadarus.
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route('quran.tadarus.index') }}" class="px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white border border-white/20 text-xs font-bold transition">
                    ← Tadarus Saya
                </a>
                <a href="{{ route('quran.tadarus.report_print', request()->query()) }}" target="_blank"
                   class="px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-black shadow-lg transition flex items-center gap-1.5">
                    <span>🖨️ Cetak Laporan Resmi (A4 / F4)</span>
                </a>
            </div>
        </div>
    </div>

    <!-- FLASH MESSAGES -->
    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-300 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-xs font-bold">
            ✅ {{ session('success') }}
        </div>
    @endif

    <!-- FILTER PERIODE, UNSUR WARGA, KELAS & STATUS -->
    <form method="GET" action="{{ route('quran.tadarus.report') }}" class="p-5 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <div>
                <label class="block text-[10px] font-black uppercase tracking-wider text-slate-500 mb-1">Periode Rekap</label>
                <select name="period" x-model="period" class="w-full px-3 py-2 text-xs font-bold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white">
                    <option value="daily">Harian (1 Hari)</option>
                    <option value="weekly">Mingguan (Senin–Minggu)</option>
                    <option value="monthly">Bulanan</option>
                    <option value="custom">Rentang Tanggal Bebas</option>
                </select>
            </div>

            <div x-show="period !== 'custom'">
                <label class="block text-[10px] font-black uppercase tracking-wider text-slate-500 mb-1">Tanggal Acuan</label>
                <input type="date" name="date" value="{{ $filters['date'] }}" class="w-full px-3 py-2 text-xs font-bold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white">
            </div>

            <div x-show="period === 'custom'" x-cloak>
                <label class="block text-[10px] font-black uppercase tracking-wider text-slate-500 mb-1">Mulai Tanggal</label>
                <input type="date" name="start_date" value="{{ $filters['start_date'] }}" class="w-full px-3 py-2 text-xs font-bold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white">
            </div>

            <div x-show="period === 'custom'" x-cloak>
                <label class="block text-[10px] font-black uppercase tracking-wider text-slate-500 mb-1">Sampai Tanggal</label>
                <input type="date" name="end_date" value="{{ $filters['end_date'] }}" class="w-full px-3 py-2 text-xs font-bold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white">
            </div>

            <div>
                <label class="block text-[10px] font-black uppercase tracking-wider text-slate-500 mb-1">Unsur Warga</label>
                <select name="group" class="w-full px-3 py-2 text-xs font-bold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white">
                    @if($can_audit_all || ($can_audit_all_students ?? false))
                        <option value="all" {{ $filters['group'] === 'all' ? 'selected' : '' }}>Semua Unsur Sekolah</option>
                        @foreach($groupLabels as $key => $label)
                            <option value="{{ $key }}" {{ $filters['group'] === $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    @elseif(($scope_mode ?? 'all') === 'tu_unit')
                        <option value="tu" selected>Staf Tata Usaha (Tendik)</option>
                    @else
                        <option value="siswa" selected>Peserta Didik (Kelas Binaan)</option>
                    @endif
                </select>
            </div>

            @if(($scope_mode ?? 'all') !== 'tu_unit')
            <div>
                <label class="block text-[10px] font-black uppercase tracking-wider text-slate-500 mb-1">Filter Kelas (Siswa)</label>
                <select name="class_id" class="w-full px-3 py-2 text-xs font-bold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white">
                    <option value="">Semua Kelas</option>
                    @foreach($classes as $cls)
                        <option value="{{ $cls->id }}" {{ (string) $filters['class_id'] === (string) $cls->id ? 'selected' : '' }}>{{ $cls->name }}</option>
                    @endforeach
                </select>
            </div>
            @endif

            <div>
                <label class="block text-[10px] font-black uppercase tracking-wider text-slate-500 mb-1">Status Keabsahan</label>
                <select name="status" class="w-full px-3 py-2 text-xs font-bold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white">
                    <option value="all" {{ $filters['status'] === 'all' ? 'selected' : '' }}>Semua Status Sesi</option>
                    <option value="valid" {{ $filters['status'] === 'valid' ? 'selected' : '' }}>Terverifikasi / Disetujui</option>
                    <option value="flagged" {{ $filters['status'] === 'flagged' ? 'selected' : '' }}>Anomali & Menunggu Review</option>
                    <option value="rejected" {{ $filters['status'] === 'rejected' ? 'selected' : '' }}>Ditolak</option>
                </select>
            </div>
        </div>

        <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
            <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="Cari nama siswa/guru/TU, NISN/NIP, atau nama surat..."
                   class="flex-1 px-4 py-2 text-xs font-semibold rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white outline-none focus:border-emerald-500">
            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('quran.tadarus.report') }}" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-xs font-bold">Reset</a>
                <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-extrabold shadow-xs cursor-pointer">
                    Terapkan Filter
                </button>
            </div>
        </div>
    </form>

    <!-- KARTU RINGKASAN EKSEKUTIF -->
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3 sm:gap-4">
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="text-[10px] font-black uppercase text-slate-400">Partisipasi Terverifikasi</div>
            <div class="text-2xl font-black text-emerald-600 dark:text-emerald-400 mt-1">{{ $summary['valid_participants'] }} <span class="text-xs text-slate-400 font-bold">/ {{ $summary['total_members'] }}</span></div>
            <div class="text-[11px] font-bold text-slate-500 mt-1">{{ $summary['participation_pct'] }}% warga berpartisipasi sah</div>
        </div>

        <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="text-[10px] font-black uppercase text-slate-400">Total Ayat Sah</div>
            <div class="text-2xl font-black text-slate-900 dark:text-white mt-1">{{ number_format($summary['valid_ayahs']) }}</div>
            <div class="text-[11px] text-slate-500 mt-1">{{ $summary['valid_sessions'] }} sesi lulus verifikasi</div>
        </div>

        <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="text-[10px] font-black uppercase text-slate-400">Total Durasi Sah</div>
            <div class="text-2xl font-black text-teal-600 dark:text-teal-400 mt-1">{{ number_format($summary['valid_minutes']) }} <span class="text-xs font-bold">menit</span></div>
            <div class="text-[11px] text-slate-500 mt-1">Waktu fokus membaca nyata</div>
        </div>

        <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-amber-300/70 dark:border-amber-800 shadow-xs">
            <div class="text-[10px] font-black uppercase text-amber-600 dark:text-amber-400">Perlu Audit / Anomali</div>
            <div class="text-2xl font-black text-amber-600 dark:text-amber-400 mt-1">{{ $summary['flagged_sessions'] }}</div>
            <div class="text-[11px] text-slate-500 mt-1">Terlalu cepat / mushaf cetak</div>
        </div>

        <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-rose-300 dark:border-rose-800 shadow-xs col-span-2 lg:col-span-1">
            <div class="text-[10px] font-black uppercase text-rose-600 dark:text-rose-400">Belum Tadarus Sah</div>
            <div class="text-2xl font-black text-rose-600 dark:text-rose-400 mt-1">{{ $summary['not_yet_participants'] }}</div>
            <div class="text-[11px] text-slate-500 mt-1">Anggota pada periode ini</div>
        </div>
    </div>

    <!-- REKAP PARTISIPASI PER UNSUR WARGA SEKOLAH -->
    <div class="p-5 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
        <h2 class="text-sm sm:text-base font-black text-slate-900 dark:text-white">Rekapitulasi Partisipasi per Unsur Warga Sekolah</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3.5">
            @foreach($group_breakdown as $grp)
                <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-black text-slate-900 dark:text-white">{{ $grp['label'] }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300">
                            {{ $grp['participation_pct'] }}%
                        </span>
                    </div>
                    <div class="h-2 w-full bg-slate-200 dark:bg-slate-700 rounded-full overflow-hidden">
                        <div class="h-full bg-emerald-500 rounded-full" style="width: {{ $grp['participation_pct'] }}%"></div>
                    </div>
                    <div class="grid grid-cols-3 gap-1 text-[10px] text-slate-500 dark:text-slate-400 pt-1">
                        <div>Sudah: <strong class="text-emerald-600 dark:text-emerald-400">{{ $grp['valid_participants'] }}/{{ $grp['total_members'] }}</strong></div>
                        <div>Ayat: <strong class="text-slate-800 dark:text-slate-200">{{ $grp['valid_ayahs'] }}</strong></div>
                        <div>Anomali: <strong class="text-amber-600 dark:text-amber-400">{{ $grp['flagged_sessions'] }}</strong></div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- NAVIGASI TAB DATA -->
    <div class="flex flex-wrap items-center gap-2">
        <button type="button" @click="tab = 'logs'"
                :class="tab === 'logs' ? 'bg-emerald-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-800'"
                class="px-4 py-2.5 rounded-xl text-xs font-extrabold transition cursor-pointer">
            📝 Riwayat Sesi & Audit Keabsahan ({{ $logs->count() }})
        </button>
        <button type="button" @click="tab = 'not_yet'"
                :class="tab === 'not_yet' ? 'bg-rose-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-800'"
                class="px-4 py-2.5 rounded-xl text-xs font-extrabold transition cursor-pointer">
            ⏳ Belum Tadarus Sah ({{ $not_yet_participants->count() }})
        </button>
        <button type="button" @click="tab = 'leaderboard'"
                :class="tab === 'leaderboard' ? 'bg-amber-500 text-slate-950 shadow-xs' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-800'"
                class="px-4 py-2.5 rounded-xl text-xs font-extrabold transition cursor-pointer">
            🏆 Pembaca Teraktif ({{ $top_readers->count() }})
        </button>
    </div>

    <!-- TAB LOGS & AUDIT MANUAL -->
    <div x-show="tab === 'logs'" class="rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 dark:bg-slate-800/70 text-[10px] font-black uppercase tracking-wider text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800">
                        <th class="px-4 py-3">Pembaca & Unsur</th>
                        <th class="px-4 py-3">Bacaan Surat & Ayat</th>
                        <th class="px-4 py-3">Bukti Waktu & Layar</th>
                        <th class="px-4 py-3">Skor & Status Verifikasi</th>
                        @if(! $user->isPengawasPembina())
                            <th class="px-4 py-3 text-right">Aksi Audit Pimpinan</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($logs as $log)
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30 transition">
                            <td class="px-4 py-3">
                                <div class="font-black text-slate-900 dark:text-white">{{ $log->user?->getOfficialName() ?: ($log->user?->name ?? '-') }}</div>
                                <div class="flex items-center gap-1.5 mt-1 flex-wrap">
                                    <span class="px-2 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-[10px] font-bold">
                                        {{ $log->group_label }}
                                    </span>
                                    @if($log->schoolClass)
                                        <span class="px-2 py-0.5 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 text-[10px] font-bold">
                                            {{ $log->schoolClass->name }}
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-bold text-emerald-700 dark:text-emerald-400">{{ $log->surah_number }}. {{ $log->surah_name }}</div>
                                <div class="text-[11px] text-slate-600 dark:text-slate-300">
                                    Ayat {{ $log->ayah_start }}–{{ $log->ayah_end }} (<strong>{{ $log->total_ayahs }} ay.</strong>) • {{ $log->reading_date?->translatedFormat('d M Y') }}
                                </div>
                                @if($log->reflection_note)
                                    <div class="text-[10px] italic text-slate-500 mt-0.5 max-w-xs">"{{ $log->reflection_note }}"</div>
                                @endif
                                @if($log->witness_name)
                                    <div class="text-[10px] text-amber-600 dark:text-amber-400 mt-0.5">Saksi Cetak: {{ $log->witness_name }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="font-bold text-slate-800 dark:text-slate-200">{{ $log->duration_formatted }}</div>
                                <div class="text-[10px] text-slate-500">{{ $log->pace_seconds_per_ayah }} dtk/ayat • min {{ $log->min_expected_seconds }}d</div>
                                <div class="text-[10px] text-slate-500">Scroll: {{ $log->scroll_coverage_pct }}% • Uji: {{ $log->checkpoint_passed === true ? 'Lulus ✓' : ($log->checkpoint_passed === false ? 'Salah ✕' : 'Manual') }}</div>
                            </td>
                            <td class="px-4 py-3">
                                @php
                                    $statusStyle = match ($log->verification_status) {
                                        'verified', 'approved' => 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300 border-emerald-300',
                                        'flagged', 'pending_manual' => 'bg-amber-100 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border-amber-300',
                                        'rejected' => 'bg-rose-100 dark:bg-rose-950/60 text-rose-800 dark:text-rose-300 border-rose-300',
                                        default => 'bg-slate-100 text-slate-700 border-slate-300',
                                    };
                                @endphp
                                <div class="flex items-center gap-2">
                                    <span class="px-2.5 py-0.5 rounded-full border text-[10px] font-black {{ $statusStyle }}">
                                        {{ $log->status_label }}
                                    </span>
                                    <span class="font-black text-xs {{ $log->validity_score >= 75 ? 'text-emerald-600' : 'text-amber-600' }}">{{ $log->validity_score }}%</span>
                                </div>
                                @if($log->flag_reason && !$log->isCountedValid())
                                    <div class="text-[10px] text-amber-700 dark:text-amber-400 mt-1 max-w-xs">{{ $log->flag_reason }}</div>
                                @endif
                                @if($log->reviewer)
                                    <div class="text-[10px] text-slate-400 mt-1">Diaudit: {{ $log->reviewer->name }} ({{ $log->reviewed_at?->format('d/m H:i') }})</div>
                                @endif
                            </td>
                            @if(! $user->isPengawasPembina())
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                @if($user->canAuditTadarusLog($log))
                                    <div class="inline-flex items-center gap-1.5">
                                        <form action="{{ route('quran.tadarus.review', $log) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="decision" value="approve">
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-[11px] font-bold cursor-pointer">
                                                ✓ Setujui
                                            </button>
                                        </form>
                                        <form action="{{ route('quran.tadarus.review', $log) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="decision" value="reject">
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-500 text-white text-[11px] font-bold cursor-pointer">
                                                ✕ Tolak
                                            </button>
                                        </form>
                                    </div>
                                @elseif($log->participant_group !== \App\Models\QuranTadarusLog::GROUP_SISWA)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-[10px] font-bold border border-slate-200 dark:border-slate-700"
                                          title="Validasi Guru dan Staf TU khusus dilakukan oleh Kepala Sekolah">
                                        🔒 Khusus Validasi Kepala Sekolah
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-500 text-[10px] font-bold">
                                        Bukan Kelas Binaan
                                    </span>
                                @endif
                            </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $user->isPengawasPembina() ? 4 : 5 }}" class="px-4 py-8 text-center text-slate-500 dark:text-slate-400">
                                Belum ada catatan sesi tadarus pada periode dan filter yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- TAB BELUM TADARUS -->
    <div x-show="tab === 'not_yet'" x-cloak class="rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 dark:border-slate-800 text-xs text-slate-500 dark:text-slate-400">
            Menampilkan daftar warga sekolah aktif sesuai filter yang <strong>belum memiliki sesi tadarus terverifikasi / disetujui</strong> pada {{ $range['label'] }}.
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 dark:bg-slate-800/70 text-[10px] font-black uppercase tracking-wider text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800">
                        <th class="px-4 py-3">No</th>
                        <th class="px-4 py-3">Nama Lengkap</th>
                        <th class="px-4 py-3">NISN / NIP</th>
                        <th class="px-4 py-3">Unsur / Kelas</th>
                        <th class="px-4 py-3">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($not_yet_participants as $idx => $person)
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30">
                            <td class="px-4 py-2.5 text-slate-400 font-bold">{{ $idx + 1 }}</td>
                            <td class="px-4 py-2.5 font-bold text-slate-900 dark:text-white">{{ $person['name'] }}</td>
                            <td class="px-4 py-2.5 font-mono text-slate-600 dark:text-slate-400">{{ $person['identifier'] }}</td>
                            <td class="px-4 py-2.5">
                                <span class="px-2 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-[10px] font-bold">
                                    {{ $person['group_label'] }}{{ !empty($person['class_name']) ? ' • '.$person['class_name'] : '' }}
                                </span>
                            </td>
                            <td class="px-4 py-2.5">
                                @if(!empty($person['has_unverified_attempt']))
                                    <span class="px-2 py-0.5 rounded-full bg-amber-100 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 text-[10px] font-bold">
                                        ⚠️ Ada catatan anomali / menunggu review
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 text-[10px] font-bold">
                                        Belum melaksanakan tadarus
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-emerald-600 dark:text-emerald-400 font-bold">
                                🎉 MasyaAllah! Seluruh warga pada filter terpilih sudah melaksanakan tadarus terverifikasi!
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- TAB PEMBACA TERAKTIF -->
    <div x-show="tab === 'leaderboard'" x-cloak class="space-y-4">
        @php
            $certPeriod = $filters['period'] === 'daily' ? 'custom' : $filters['period'];
        @endphp
        <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-300 dark:border-amber-800/60 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="text-xs text-amber-900 dark:text-amber-200">
                <strong>🏆 Piagam Penghargaan Rentang Tanggal ({{ $range['label'] }}):</strong> Klik tombol cetak pada kartu peserta atau buka papan peringkat lengkap untuk Siswa, Dewan Guru, dan Staf TU.
            </div>
            <a href="{{ route('quran.tadarus.ranking', ['period' => $certPeriod, 'date' => $filters['date'], 'start_date' => $filters['start_date'], 'end_date' => $filters['end_date']]) }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-black transition shrink-0">
                <span>🏆</span>
                <span>Buka Ranking &amp; Piagam Periode Ini</span>
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @forelse($top_readers as $rank => $reader)
                <div class="p-4 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs flex flex-col justify-between gap-3">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-2xl {{ $rank === 0 ? 'bg-amber-400 text-slate-950' : ($rank <= 2 ? 'bg-emerald-500 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300') }} font-black text-sm flex items-center justify-center shrink-0">
                                #{{ $rank + 1 }}
                            </div>
                            <div>
                                <div class="font-black text-xs text-slate-900 dark:text-white">{{ $reader['name'] }}</div>
                                <div class="text-[10px] text-slate-500 dark:text-slate-400">
                                    {{ $reader['group_label'] }}{{ !empty($reader['class_name']) ? ' • '.$reader['class_name'] : '' }}
                                </div>
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            <div class="text-sm font-black text-emerald-600 dark:text-emerald-400">{{ number_format($reader['total_ayahs']) }} ay.</div>
                            <div class="text-[10px] text-slate-400">{{ $reader['total_minutes'] }} mnt • Skor {{ $reader['avg_validity'] }}%</div>
                        </div>
                    </div>
                    @if($user->canViewTadarusLeadershipReport() && in_array($reader['group'], [\App\Models\QuranTadarusLog::GROUP_SISWA, \App\Models\QuranTadarusLog::GROUP_GURU, \App\Models\QuranTadarusLog::GROUP_TU], true))
                        <a href="{{ route('quran.tadarus.certificate', ['user' => $reader['user_id'], 'period' => $certPeriod, 'date' => $filters['date'], 'start_date' => $filters['start_date'], 'end_date' => $filters['end_date'], 'category' => $reader['group']]) }}"
                           target="_blank"
                           class="w-full py-2 px-3 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-[11px] font-black text-center transition">
                            🏅 Cetak Piagam Penghargaan
                        </a>
                    @endif
                </div>
            @empty
                <div class="md:col-span-3 p-8 text-center rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs text-slate-500">
                    Belum ada pembaca terverifikasi pada periode ini.
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
