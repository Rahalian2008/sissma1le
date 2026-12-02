@extends('layouts.app')

@section('title', $election->title . ' - E-Voting Kesiswaan')

@section('content')
@php
    $effectiveState = $election->getEffectiveState();
    $stateBadge = match ($effectiveState) {
        'live' => ['bg' => 'bg-emerald-500/20 text-emerald-300 border-emerald-400/40', 'dot' => 'bg-emerald-400 animate-pulse', 'text' => 'LIVE VOTING'],
        'scheduled' => ['bg' => 'bg-sky-500/20 text-sky-300 border-sky-400/40', 'dot' => 'bg-sky-400', 'text' => 'TERJADWAL'],
        'ended' => ['bg' => 'bg-amber-500/20 text-amber-300 border-amber-400/40', 'dot' => 'bg-amber-400', 'text' => 'WAKTU BERAKHIR'],
        'paused' => ['bg' => 'bg-rose-500/20 text-rose-300 border-rose-400/40', 'dot' => 'bg-rose-400', 'text' => 'DIJEDA'],
        'closed' => ['bg' => 'bg-slate-600/40 text-slate-200 border-slate-400/30', 'dot' => 'bg-slate-400', 'text' => 'SELESAI & DITUTUP'],
        default => ['bg' => 'bg-white/10 text-slate-200 border-white/20', 'dot' => 'bg-slate-300', 'text' => 'DRAF PERSIAPAN'],
    };

    $extraMemberIdLookup = array_flip($extraMemberIds ?? []);
    $studentsPickerJson = $canManage
        ? $studentsForPicker->map(fn ($s) => [
            'id' => $s->id,
            'name' => $s->name,
            'nisn' => $s->nisn,
            'class' => $s->schoolClass?->name ?? $s->current_rombel ?? '-',
            'is_extra_member' => isset($extraMemberIdLookup[$s->id]),
        ])->values()->all()
        : [];
    $isExtraElection = $election->category === 'ekstrakurikuler' && $election->extracurricular_id;
@endphp

<div class="max-w-7xl 2xl:max-w-[1600px] mx-auto space-y-5 sm:space-y-6"
     x-data="electionWorkspace({
         activeTab: '{{ $activeTab }}',
         liveUrl: '{{ route('elections.live_data', $election) }}',
         isLive: {{ $effectiveState === 'live' ? 'true' : 'false' }},
         startsAtIso: '{{ $election->starts_at?->toIso8601String() ?? '' }}',
         endsAtIso: '{{ $election->ends_at?->toIso8601String() ?? '' }}',
         initialAnalytics: @js($analytics),
         studentsPicker: @js($studentsPickerJson)
     })">

    <!-- 1. TOP BREADCRUMB & HERO HEADER -->
    <div class="relative overflow-hidden rounded-2xl sm:rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 p-5 sm:p-7 text-white shadow-xl border border-slate-800">
        <div class="absolute -right-10 -top-10 w-60 h-60 rounded-full bg-indigo-500/15 blur-3xl pointer-events-none"></div>
        <div class="absolute -left-10 -bottom-10 w-60 h-60 rounded-full bg-teal-500/15 blur-3xl pointer-events-none"></div>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-2 max-w-3xl">
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('elections.index') }}"
                       class="px-2.5 py-1 rounded-lg bg-white/10 hover:bg-white/20 text-slate-200 text-[11px] font-bold transition flex items-center gap-1">
                        ← Kembali ke Daftar
                    </a>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-indigo-500/25 text-indigo-200 border border-indigo-400/30">
                        {{ $election->category_label }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-black uppercase border {{ $stateBadge['bg'] }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $stateBadge['dot'] }}"></span>
                        <span>{{ $stateBadge['text'] }}</span>
                    </span>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-white/10 text-slate-200">
                        Periode {{ $election->period_label }}
                    </span>
                </div>

                <h1 class="text-xl sm:text-2xl lg:text-3xl font-black tracking-tight text-white">
                    {{ $election->title }}
                </h1>

                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-300">
                    <span>Cakupan DPT: <strong class="text-white">{{ $election->scope_label }}</strong></span>
                    @if($election->extracurricular)
                        <span>Ekstrakurikuler: <strong class="text-amber-300">{{ $election->extracurricular->name }}</strong></span>
                        @if($election->extracurricular->category)
                            <span>Jenis Ekstra: <strong class="text-emerald-300">{{ $election->extracurricular->category }}</strong></span>
                        @endif
                        <span>Pembina: <strong class="text-slate-100">{{ $election->extracurricular->teacher_names }}</strong></span>
                    @endif
                    @if($election->starts_at || $election->ends_at)
                        <span class="text-teal-300 font-semibold">
                            Jadwal: {{ $election->starts_at?->timezone('Asia/Jakarta')->format('d M Y H:i') ?? 'Sekarang' }}
                            s.d. {{ $election->ends_at?->timezone('Asia/Jakarta')->format('d M Y H:i') ?? 'Tanpa Batas' }} WIB
                        </span>
                    @endif
                </div>

                @if($election->description)
                    <p class="text-xs text-slate-300/90 leading-relaxed max-w-2xl">{{ $election->description }}</p>
                @endif
            </div>

            <!-- Countdown & Manager Controls -->
            <div class="flex flex-col items-start lg:items-end gap-2.5 shrink-0">
                @if($election->ends_at || $election->starts_at)
                    <div x-show="countdownText" x-cloak
                         class="px-3.5 py-2 rounded-xl bg-slate-950/60 border border-white/10 text-xs font-mono font-bold text-teal-300">
                        ⏱️ <span x-text="countdownText"></span>
                    </div>
                @endif

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('public.elections.monitor', $election) }}" target="_blank"
                       class="px-3.5 py-2 rounded-xl bg-sky-500/20 hover:bg-sky-500/30 text-sky-200 border border-sky-400/30 font-bold text-xs transition flex items-center gap-1.5">
                        <span>📺</span>
                        <span>Monitor Real-Time</span>
                    </a>

                    @if($election->enable_booth_mode)
                        <a href="{{ route('public.elections.booth', $election) }}" target="_blank"
                           class="px-3.5 py-2 rounded-xl bg-amber-500/20 hover:bg-amber-500/30 text-amber-200 border border-amber-400/30 font-bold text-xs transition flex items-center gap-1.5">
                            <span>🗳️</span>
                            <span>Bilik Publik</span>
                        </a>
                    @endif

                    @if($canManage)
                        @if($election->status !== 'active')
                            <form action="{{ route('elections.status', $election) }}" method="POST" class="inline">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="active">
                                <button type="submit"
                                        class="px-3.5 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-black text-xs shadow-lg shadow-emerald-500/25 transition cursor-pointer">
                                    ▶ Buka Pemungutan Suara
                                </button>
                            </form>
                        @else
                            <form action="{{ route('elections.status', $election) }}" method="POST" class="inline">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="paused">
                                <button type="submit"
                                        class="px-3 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-xs transition cursor-pointer">
                                    ⏸ Jeda
                                </button>
                            </form>
                            <form action="{{ route('elections.status', $election) }}" method="POST" class="inline"
                                  onsubmit="return confirm('Tutup resmi pemungutan suara sekarang dan kunci hasil akhir?')">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="closed">
                                <button type="submit"
                                        class="px-3.5 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white font-black text-xs transition cursor-pointer">
                                    ⏹ Tutup &amp; Sahkan Hasil
                                </button>
                            </form>
                        @endif

                        @if($election->enable_booth_mode)
                            <a href="{{ route('elections.booth', $election) }}"
                               class="px-3.5 py-2 rounded-xl bg-indigo-500 hover:bg-indigo-400 text-white font-bold text-xs transition flex items-center gap-1.5 shadow-sm">
                                <span>🖥️</span>
                                <span>Mode Bilik TPS</span>
                            </a>
                        @endif

                        <a href="{{ route('elections.print_minutes', $election) }}" target="_blank"
                           class="px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white font-bold text-xs border border-white/15 transition flex items-center gap-1.5">
                            <span>🖨️</span>
                            <span>Berita Acara</span>
                        </a>
                    @endif
                </div>
            </div>
        </div>

        <!-- 4 KPI STRIP -->
        <div class="relative z-10 grid grid-cols-2 lg:grid-cols-4 gap-3 mt-6 pt-5 border-t border-white/10">
            <div class="bg-white/5 rounded-2xl p-3.5 border border-white/10">
                <div class="text-[10px] font-bold uppercase text-slate-400">Daftar Pemilih Tetap (DPT)</div>
                <div class="text-2xl font-black text-white mt-0.5 tabular-nums" x-text="analytics.dpt_count"></div>
                <div class="text-[11px] text-slate-300" x-show="!analytics.include_ptk">Peserta Didik Berhak Memilih</div>
                <div class="text-[11px] text-slate-300" x-show="analytics.include_ptk" x-cloak>
                    <span x-text="analytics.student_dpt_count"></span> Siswa + <span x-text="analytics.ptk_dpt_count"></span> Kepsek/Guru/TU
                </div>
            </div>

            <div class="bg-white/5 rounded-2xl p-3.5 border border-white/10">
                <div class="text-[10px] font-bold uppercase text-slate-400">Suara Masuk / Partisipasi</div>
                <div class="text-2xl font-black text-emerald-400 mt-0.5 tabular-nums">
                    <span x-text="analytics.participations_count"></span>
                    <span class="text-sm font-bold text-emerald-300">(<span x-text="analytics.turnout_pct"></span>%)</span>
                </div>
                <div class="text-[11px] text-emerald-200/80">Sudah Menggunakan Hak Pilih</div>
            </div>

            <div class="bg-white/5 rounded-2xl p-3.5 border border-white/10">
                <div class="text-[10px] font-bold uppercase text-slate-400">Belum Memilih</div>
                <div class="text-2xl font-black text-amber-300 mt-0.5 tabular-nums" x-text="analytics.remaining_voters"></div>
                <div class="text-[11px] text-slate-300">Menunggu Partisipasi Pemilih</div>
            </div>

            <div class="bg-white/5 rounded-2xl p-3.5 border border-white/10">
                <div class="text-[10px] font-bold uppercase text-slate-400">Integritas Kotak Suara</div>
                <div class="text-sm sm:text-base font-black text-sky-300 mt-1.5 flex items-center gap-1.5">
                    <span>🛡️</span>
                    <span x-text="analytics.integrity_verified ? '100% Akurat & Terverifikasi' : 'Perlu Audit'"></span>
                </div>
                <div class="text-[10.5px] text-slate-300 mt-0.5">Update Live: <span x-text="analytics.updated_at"></span></div>
            </div>
        </div>
    </div>

    <!-- 2. NAVIGATION TABS -->
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 p-2 flex flex-wrap items-center gap-1.5 shadow-2xs">
        <button type="button" @click="activeTab = 'ballot'"
                :class="activeTab === 'ballot' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'"
                class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition flex items-center gap-2 cursor-pointer">
            <span>🗳️</span>
            <span>Surat Suara</span>
        </button>

        <button type="button" @click="activeTab = 'quickcount'"
                :class="activeTab === 'quickcount' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'"
                class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition flex items-center gap-2 cursor-pointer">
            <span>📊</span>
            <span>Live Quick Count &amp; Analitik</span>
            @if($effectiveState === 'live')
                <span class="px-1.5 py-0.5 rounded-full text-[9px] font-black bg-emerald-500 text-white animate-pulse">LIVE</span>
            @endif
        </button>

        @if($canManage)
            <button type="button" @click="activeTab = 'candidates'"
                    :class="activeTab === 'candidates' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'"
                    class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition flex items-center gap-2 cursor-pointer">
                <span>👥</span>
                <span>Kelola Kandidat ({{ $election->candidates->count() }})</span>
            </button>

            <button type="button" @click="activeTab = 'dpt'"
                    :class="activeTab === 'dpt' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'"
                    class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition flex items-center gap-2 cursor-pointer">
                <span>📋</span>
                <span>DPT &amp; Daftar Hadir</span>
            </button>

            <button type="button" @click="activeTab = 'settings'"
                    :class="activeTab === 'settings' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'"
                    class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition flex items-center gap-2 cursor-pointer">
                <span>⚙️</span>
                <span>Pengaturan</span>
            </button>
        @endif
    </div>

    <!-- ============================================================ -->
    <!-- TAB 1: SURAT SUARA (BILIK PENCOBLOSAN DIGITAL)               -->
    <!-- ============================================================ -->
    <div x-show="activeTab === 'ballot'" x-cloak class="space-y-5">
        @if($voterStatus['has_voted'])
            <!-- BUKTI PARTISIPASI DIGITAL (SUDAH MEMILIH) -->
            <div class="rounded-3xl bg-gradient-to-r from-emerald-600 via-teal-600 to-emerald-700 p-5 sm:p-7 text-white shadow-xl flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex items-start sm:items-center gap-4">
                    <div class="w-14 h-14 rounded-2xl bg-white/20 backdrop-blur-xs flex items-center justify-center text-3xl shrink-0">
                        ✓
                    </div>
                    <div>
                        <div class="text-[11px] font-black uppercase tracking-widest text-emerald-100">Bukti Partisipasi Pemilih Sah</div>
                        <h3 class="text-lg sm:text-xl font-black mt-0.5">Terima Kasih, {{ $student ? $student->name : ($voterStatus['voter_name'] ?? auth()->user()?->name) }}!</h3>
                        <p class="text-xs sm:text-sm text-emerald-50/90 mt-1">
                            Hak pilih Anda telah tercatat secara anonim dan terenkripsi pada {{ $voterStatus['participation']?->voted_at?->timezone('Asia/Jakarta')->format('d M Y, H:i:s') }} WIB melalui <strong>{{ $voterStatus['participation']?->method_label }}</strong>.
                        </p>
                    </div>
                </div>

                <div class="bg-slate-950/35 border border-white/20 rounded-2xl px-4 py-3 text-center shrink-0">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-200">Kode Struk Digital</div>
                    <div class="font-mono text-base sm:text-lg font-black tracking-wider text-white mt-0.5">
                        {{ $voterStatus['participation']?->receipt_code }}
                    </div>
                </div>
            </div>
        @elseif($voterStatus['reason'] && ! $voterStatus['eligible'])
            <div class="rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-start gap-3">
                    <span class="text-xl shrink-0">ℹ️</span>
                    <div>
                        <h4 class="text-xs sm:text-sm font-extrabold text-amber-900 dark:text-amber-200">Status Pemungutan Suara</h4>
                        <p class="text-xs text-amber-800 dark:text-amber-300 mt-0.5">{{ $voterStatus['reason'] }}</p>
                    </div>
                </div>
                @if($canManage && $election->enable_booth_mode)
                    <a href="{{ route('elections.booth', $election) }}"
                       class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs shrink-0 self-start sm:self-center">
                        🖥️ Buka Mode Bilik TPS →
                    </a>
                @endif
            </div>
        @endif

        @if($election->candidates->isEmpty())
            <div class="bg-white dark:bg-slate-900 rounded-3xl border border-dashed border-slate-300 dark:border-slate-700 p-10 text-center space-y-3">
                <div class="text-4xl">👥</div>
                <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Daftar Kandidat Belum Tersedia</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    @if($canManage)
                        Silakan buka tab <strong>Kelola Kandidat</strong> untuk menambahkan pasangan calon / kandidat.
                    @else
                        Panitia pemilihan masih menyusun daftar kandidat resmi.
                    @endif
                </p>
                @if($canManage)
                    <button type="button" @click="activeTab = 'candidates'"
                            class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs cursor-pointer">
                        + Tambah Kandidat Sekarang
                    </button>
                @endif
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 {{ $election->candidates->count() >= 3 ? 'xl:grid-cols-3' : '' }} gap-5">
                @foreach($election->candidates as $candidate)
                    @php
                        $isWinner = $election->winner_candidate_id === $candidate->id;
                    @endphp
                    <div class="relative bg-white dark:bg-slate-900 rounded-3xl border-2 {{ $isWinner ? 'border-amber-400 shadow-xl shadow-amber-500/10' : 'border-slate-200 dark:border-slate-800 hover:border-indigo-400 dark:hover:border-indigo-500' }} shadow-sm overflow-hidden flex flex-col justify-between transition-all duration-200">
                        <!-- Nomor Urut Ribbon -->
                        <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 px-5 py-3.5 flex items-center justify-between text-white">
                            <div class="flex items-center gap-2.5">
                                <span class="w-10 h-10 rounded-xl bg-gradient-to-tr from-emerald-400 to-teal-300 text-slate-950 font-black text-lg flex items-center justify-center shadow-md">
                                    {{ $candidate->formatted_number }}
                                </span>
                                <div>
                                    <div class="text-[10px] font-bold uppercase tracking-widest text-indigo-300">Nomor Urut</div>
                                    <div class="text-xs font-extrabold text-white">Kandidat {{ $election->category_label }}</div>
                                </div>
                            </div>
                            @if($isWinner)
                                <span class="px-2.5 py-1 rounded-full bg-amber-400 text-slate-950 text-[10px] font-black uppercase">
                                    👑 Terpilih
                                </span>
                            @endif
                        </div>

                        <!-- Candidate Body -->
                        <div class="p-5 space-y-4 flex-1">
                            <!-- Photo & Names -->
                            <div class="flex flex-col items-center text-center space-y-3">
                                @if($candidate->photo_url)
                                    <div class="w-32 h-36 sm:w-36 sm:h-40 rounded-2xl overflow-hidden border-2 border-indigo-200 dark:border-indigo-800 shadow-md bg-slate-100 dark:bg-slate-800">
                                        <img src="{{ $candidate->photo_url }}" alt="{{ $candidate->display_name }}" class="w-full h-full object-cover">
                                    </div>
                                @else
                                    <div class="w-28 h-28 rounded-3xl bg-gradient-to-br from-indigo-500/15 to-teal-500/15 border-2 border-indigo-200 dark:border-indigo-800 flex items-center justify-center text-3xl font-black text-indigo-600 dark:text-indigo-300">
                                        {{ $candidate->formatted_number }}
                                    </div>
                                @endif

                                <div>
                                    <h3 class="text-base sm:text-lg font-black text-slate-900 dark:text-white leading-snug">
                                        {{ $candidate->primary_name }}
                                    </h3>
                                    @if($candidate->primary_class)
                                        <span class="inline-block mt-0.5 px-2.5 py-0.5 rounded-full bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 text-[11px] font-bold">
                                            Ketua &bull; {{ $candidate->primary_class }}
                                        </span>
                                    @endif

                                    @if($candidate->secondary_name)
                                        <div class="mt-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                                            <div class="text-sm font-extrabold text-slate-800 dark:text-slate-200">
                                                {{ $candidate->secondary_name }}
                                            </div>
                                            @if($candidate->secondary_class)
                                                <span class="inline-block mt-0.5 px-2.5 py-0.5 rounded-full bg-teal-50 dark:bg-teal-950/60 text-teal-700 dark:text-teal-300 text-[10.5px] font-bold">
                                                    Wakil Ketua &bull; {{ $candidate->secondary_class }}
                                                </span>
                                            @endif
                                        </div>
                                    @endif
                                </div>

                                @if($candidate->tagline)
                                    <div class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-100 dark:border-slate-800 text-xs italic text-slate-600 dark:text-slate-300">
                                        “{{ $candidate->tagline }}”
                                    </div>
                                @endif
                            </div>

                            <!-- Visi, Misi, Program -->
                            <div class="space-y-3 text-left">
                                @if($candidate->vision)
                                    <div class="p-3 rounded-2xl bg-indigo-50/50 dark:bg-indigo-950/20 border border-indigo-100 dark:border-indigo-900/50">
                                        <div class="text-[10px] font-black uppercase tracking-wider text-indigo-700 dark:text-indigo-300 mb-1">Visi</div>
                                        <p class="text-xs text-slate-700 dark:text-slate-200 leading-relaxed">{{ $candidate->vision }}</p>
                                    </div>
                                @endif

                                @if(!empty($candidate->mission_lines))
                                    <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/50 border border-slate-100 dark:border-slate-800">
                                        <div class="text-[10px] font-black uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">Misi</div>
                                        <ol class="space-y-1 text-xs text-slate-600 dark:text-slate-300 list-decimal list-inside">
                                            @foreach($candidate->mission_lines as $mLine)
                                                <li class="leading-relaxed">{{ $mLine }}</li>
                                            @endforeach
                                        </ol>
                                    </div>
                                @endif

                                @if(!empty($candidate->program_lines))
                                    <div class="p-3 rounded-2xl bg-emerald-50/50 dark:bg-emerald-950/20 border border-emerald-100 dark:border-emerald-900/40">
                                        <div class="text-[10px] font-black uppercase tracking-wider text-emerald-700 dark:text-emerald-300 mb-1.5">Program Kerja Unggulan</div>
                                        <ul class="space-y-1 text-xs text-slate-700 dark:text-slate-300">
                                            @foreach($candidate->program_lines as $pLine)
                                                <li class="flex items-start gap-1.5">
                                                    <span class="text-emerald-600 dark:text-emerald-400 font-bold">✓</span>
                                                    <span>{{ $pLine }}</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif

                                @if($candidate->video_url)
                                    <a href="{{ $candidate->video_url }}" target="_blank" rel="noopener noreferrer"
                                       class="inline-flex items-center gap-1.5 text-xs font-bold text-rose-600 dark:text-rose-400 hover:underline">
                                        <span>▶ Tonton Video Orasi &amp; Kampanye →</span>
                                    </a>
                                @endif
                            </div>
                        </div>

                        <!-- Ballot Action Button -->
                        <div class="p-4 bg-slate-50 dark:bg-slate-800/50 border-t border-slate-100 dark:border-slate-800">
                            @if($voterStatus['eligible'])
                                <button type="button"
                                        @click="confirmBallot({
                                            id: {{ $candidate->id }},
                                            number: '{{ $candidate->formatted_number }}',
                                            name: @js($candidate->display_name),
                                            photo: @js($candidate->photo_url)
                                        })"
                                        class="w-full py-3 px-4 rounded-2xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white font-black text-xs sm:text-sm tracking-wide shadow-lg shadow-emerald-600/25 transition active:scale-95 cursor-pointer flex items-center justify-center gap-2">
                                    <span>🗳️</span>
                                    <span>COBLOS NO. {{ $candidate->formatted_number }}</span>
                                </button>
                            @elseif($voterStatus['has_voted'])
                                <div class="w-full py-2.5 px-4 rounded-xl bg-slate-200/80 dark:bg-slate-800 text-slate-500 dark:text-slate-400 font-bold text-xs text-center">
                                    ✓ Hak Pilih Sudah Digunakan
                                </div>
                            @else
                                <div class="w-full py-2.5 px-4 rounded-xl bg-slate-100 dark:bg-slate-800/80 text-slate-400 font-bold text-xs text-center">
                                    🔒 Surat Suara Terkunci
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- ============================================================ -->
    <!-- TAB 2: LIVE QUICK COUNT & ANALITIK REAL-TIME                 -->
    <!-- ============================================================ -->
    <div x-show="activeTab === 'quickcount'" x-cloak class="space-y-5">
        @if(! $canViewQuickCount)
            <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 p-8 sm:p-12 text-center space-y-3">
                <div class="w-16 h-16 mx-auto rounded-2xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center text-3xl">
                    🔒
                </div>
                <h3 class="text-lg font-black text-slate-900 dark:text-white">Mode Blind Voting Aktif</h3>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 max-w-lg mx-auto">
                    Sesuai ketentuan panitia, perolehan suara masing-masing kandidat dirahasiakan selama pemungutan suara berlangsung dan akan dibuka serentak setelah pemilihan ditutup resmi. Partisipasi DPT tetap dapat dipantau secara real-time.
                </p>
            </div>
        @else
            <!-- Winner / Sync Alert -->
            <template x-if="analytics.votes_cast > 0">
                <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 p-5 sm:p-6 shadow-xs space-y-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100 dark:border-slate-800">
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-base sm:text-lg font-black text-slate-900 dark:text-white">Rekapitulasi Perolehan Suara</h3>
                                <span x-show="isLive" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300 animate-pulse">
                                    Auto-Sync 5s
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                Dihitung langsung dari kotak suara terenkripsi (<span x-text="analytics.votes_cast"></span> suara sah masuk).
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <template x-if="analytics.is_tie">
                                <span class="px-3 py-1.5 rounded-xl bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300 text-xs font-black">
                                    ⚖️ Perolehan Suara Teratas Imbang (Seri)
                                </span>
                            </template>
                            @if($canManage)
                                <form action="{{ route('elections.sync_winner', $election) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit"
                                            class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-xs shadow-xs transition cursor-pointer">
                                        👑 {{ $election->category === 'ekstrakurikuler' ? 'Tetapkan & Sinkronkan Ketua Ekskul' : 'Tetapkan Pemenang Resmi' }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>

                    <!-- Candidate Vote Bars -->
                    <div class="space-y-4">
                        <template x-for="cand in analytics.ranked_candidates" :key="cand.id">
                            <div class="p-4 rounded-2xl border transition"
                                 :class="cand.is_sole_leader ? 'bg-gradient-to-r from-amber-50/70 via-emerald-50/40 to-white dark:from-amber-950/30 dark:via-emerald-950/20 dark:to-slate-900 border-amber-300 dark:border-amber-700' : 'bg-slate-50 dark:bg-slate-800/50 border-slate-200/80 dark:border-slate-800'">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-2.5">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="w-10 h-10 rounded-xl font-black text-sm flex items-center justify-center shrink-0"
                                             :class="cand.is_sole_leader ? 'bg-amber-400 text-slate-950 shadow-sm' : 'bg-indigo-600 text-white'">
                                            <span x-text="cand.formatted_number"></span>
                                        </div>
                                        <template x-if="cand.photo_url">
                                            <img :src="cand.photo_url" :alt="cand.display_name"
                                                 class="w-10 h-10 rounded-xl object-cover object-top border border-slate-200 dark:border-slate-700 shrink-0 shadow-xs">
                                        </template>
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="font-extrabold text-sm sm:text-base text-slate-900 dark:text-white truncate" x-text="cand.display_name"></span>
                                                <span x-show="cand.is_sole_leader" class="px-2 py-0.5 rounded-full bg-amber-400 text-slate-950 text-[10px] font-black">
                                                    👑 UNGGUL
                                                </span>
                                            </div>
                                            <div class="text-xs text-slate-500 dark:text-slate-400" x-text="cand.primary_class || ''"></div>
                                        </div>
                                    </div>

                                    <div class="text-left sm:text-right shrink-0">
                                        <span class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tabular-nums" x-text="cand.votes"></span>
                                        <span class="text-xs font-bold text-slate-500 dark:text-slate-400">suara</span>
                                        <span class="ml-1.5 px-2 py-0.5 rounded-lg bg-indigo-100 dark:bg-indigo-950 text-indigo-700 dark:text-indigo-300 font-black text-xs tabular-nums"
                                              x-text="cand.percentage + '%'"></span>
                                    </div>
                                </div>

                                <div class="w-full h-3.5 rounded-full bg-slate-200 dark:bg-slate-700 overflow-hidden">
                                    <div class="h-full rounded-full transition-all duration-700"
                                         :class="cand.is_sole_leader ? 'bg-gradient-to-r from-amber-500 via-emerald-500 to-teal-500' : 'bg-gradient-to-r from-indigo-500 to-sky-500'"
                                         :style="'width: ' + Math.min(100, cand.percentage) + '%'"></div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </template>

            <template x-if="analytics.votes_cast === 0">
                <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 p-8 text-center">
                    <div class="text-3xl mb-2">📊</div>
                    <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Belum Ada Suara Masuk</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Grafik Live Quick Count akan otomatis bergerak begitu pemilih pertama mencoblos.</p>
                </div>
            </template>
        @endif

        <!-- STATISTIK TINGKAT, GENDER & METODE -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <!-- Partisipasi per Tingkatan Kelas -->
            <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 p-5 shadow-xs space-y-4">
                <h4 class="text-sm font-black text-slate-900 dark:text-white">Partisipasi per Tingkat</h4>
                <div class="space-y-3">
                    <template x-for="lvl in Object.values(analytics.level_breakdown)" :key="lvl.grade">
                        <div class="space-y-1">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-bold text-slate-700 dark:text-slate-300" x-text="'Kelas ' + lvl.grade"></span>
                                <span class="font-extrabold text-slate-900 dark:text-white tabular-nums">
                                    <span x-text="lvl.voted"></span>/<span x-text="lvl.dpt"></span>
                                    (<span x-text="lvl.turnout_pct"></span>%)
                                </span>
                            </div>
                            <div class="w-full h-2.5 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                                <div class="h-full rounded-full bg-gradient-to-r from-indigo-500 to-teal-500 transition-all duration-500"
                                     :style="'width: ' + Math.min(100, lvl.turnout_pct) + '%'"></div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Demografi Gender -->
            <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 p-5 shadow-xs space-y-4">
                <h4 class="text-sm font-black text-slate-900 dark:text-white">Demografi Pemilih Masuk</h4>
                <div class="grid grid-cols-2 gap-3">
                    <div class="p-4 rounded-2xl bg-sky-50 dark:bg-sky-950/30 border border-sky-200 dark:border-sky-800 text-center">
                        <div class="text-xs font-bold text-sky-700 dark:text-sky-300">Laki-Laki (L)</div>
                        <div class="text-2xl font-black text-slate-900 dark:text-white mt-1 tabular-nums" x-text="analytics.gender_breakdown.L"></div>
                        <div class="text-[11px] text-slate-500">Suara Masuk</div>
                    </div>
                    <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800 text-center">
                        <div class="text-xs font-bold text-rose-700 dark:text-rose-300">Perempuan (P)</div>
                        <div class="text-2xl font-black text-slate-900 dark:text-white mt-1 tabular-nums" x-text="analytics.gender_breakdown.P"></div>
                        <div class="text-[11px] text-slate-500">Suara Masuk</div>
                    </div>
                </div>
            </div>

            <!-- Metode Pencoblosan -->
            <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 p-5 shadow-xs space-y-4">
                <h4 class="text-sm font-black text-slate-900 dark:text-white">Saluran / Metode Pencoblosan</h4>
                <div class="space-y-2.5 text-xs">
                    <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60">
                        <span class="font-semibold text-slate-600 dark:text-slate-300">🌐 Online Mandiri (Akun)</span>
                        <span class="font-black text-slate-900 dark:text-white tabular-nums" x-text="analytics.method_breakdown.online"></span>
                    </div>
                    <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60">
                        <span class="font-semibold text-slate-600 dark:text-slate-300">💳 Bilik TPS (Scan RFID)</span>
                        <span class="font-black text-slate-900 dark:text-white tabular-nums" x-text="analytics.method_breakdown.booth_rfid"></span>
                    </div>
                    <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60">
                        <span class="font-semibold text-slate-600 dark:text-slate-300">🖥️ Bilik Suara (NISN / NIP)</span>
                        <span class="font-black text-slate-900 dark:text-white tabular-nums" x-text="(analytics.method_breakdown.booth_nisn || 0) + (analytics.method_breakdown.booth_nip || 0)"></span>
                    </div>
                    <template x-if="analytics.include_ptk">
                        <div class="flex items-center justify-between p-2.5 rounded-xl bg-indigo-50/70 dark:bg-indigo-950/30 border border-indigo-200/70 dark:border-indigo-800/50">
                            <span class="font-semibold text-indigo-700 dark:text-indigo-300">👨‍🏫 Kepsek, Guru &amp; TU</span>
                            <span class="font-black text-indigo-900 dark:text-indigo-200 tabular-nums">
                                <span x-text="analytics.ptk_voted_count || 0"></span>/<span x-text="analytics.ptk_dpt_count || 0"></span>
                            </span>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <!-- PETA PARTISIPASI PER ROMBEL (22 KELAS) -->
        <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 p-5 sm:p-6 shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h4 class="text-sm sm:text-base font-black text-slate-900 dark:text-white">Peta Partisipasi Pemilih per Kelas / Rombel</h4>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Memudahkan panitia memantau kelengkapan suara di setiap rombongan belajar.</p>
                </div>
                <span class="text-xs font-bold text-indigo-600 dark:text-indigo-400" x-text="analytics.class_breakdown.length + ' Rombel Terdaftar'"></span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <template x-for="cls in analytics.class_breakdown" :key="cls.class_id">
                    <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-800 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="font-extrabold text-xs text-slate-900 dark:text-white" x-text="cls.class_name"></span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-black tabular-nums"
                                  :class="cls.turnout_pct >= 100 ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300' : 'bg-indigo-100 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300'"
                                  x-text="cls.turnout_pct + '%'"></span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-slate-200 dark:bg-slate-700 overflow-hidden">
                            <div class="h-full rounded-full transition-all duration-500"
                                 :class="cls.turnout_pct >= 100 ? 'bg-emerald-500' : 'bg-indigo-500'"
                                 :style="'width: ' + Math.min(100, cls.turnout_pct) + '%'"></div>
                        </div>
                        <div class="flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400">
                            <span>Memilih: <strong class="text-slate-800 dark:text-slate-200" x-text="cls.voted"></strong></span>
                            <span>Sisa: <strong class="text-amber-600 dark:text-amber-400" x-text="cls.remaining"></strong> / <span x-text="cls.dpt"></span></span>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- TAB 3: KELOLA KANDIDAT / PASLON (KHUSUS PENGELOLA)           -->
    <!-- ============================================================ -->
    @if($canManage)
    <div x-show="activeTab === 'candidates'" x-cloak class="space-y-6">
        <!-- Form Tambah Kandidat Baru -->
        <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 p-5 sm:p-6 shadow-xs space-y-5">
            <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-3.5">
                <div>
                    <h3 class="text-base font-black text-slate-900 dark:text-white">+ Tambah Kandidat / Pasangan Calon</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Pilih langsung dari 798 peserta didik aktif SMAN 1 Lengkong untuk mengisi data Ketua &amp; Wakil secara otomatis.</p>
                </div>
            </div>

            <form action="{{ route('elections.candidates.store', $election) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Nomor Urut *</label>
                        <input type="number" name="candidate_number" min="1" max="99" value="{{ old('candidate_number', $nextCandidateNumber) }}" required
                               class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm font-black text-slate-900 dark:text-white outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Slogan / Tagline Singkat</label>
                        <input type="text" name="tagline" value="{{ old('tagline') }}"
                               placeholder="Contoh: Bersinergi Mewujudkan SMAN 1 Lengkong Berprestasi & Berkarakter"
                               class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm text-slate-800 dark:text-white outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                </div>

                <!-- Picker Ketua & Wakil Ketua -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <!-- Calon Ketua / Utama -->
                    <div class="p-4 rounded-2xl bg-indigo-50/50 dark:bg-indigo-950/20 border border-indigo-200/80 dark:border-indigo-800 space-y-3"
                         x-data="studentPicker(studentsPicker, 'primary', {{ $isExtraElection ? 'true' : 'false' }})">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="text-xs font-black uppercase text-indigo-700 dark:text-indigo-300">1. Calon Ketua / Kandidat Utama *</div>
                            @if($isExtraElection)
                                <label class="inline-flex items-center gap-1.5 text-[10.5px] font-bold text-amber-700 dark:text-amber-300 cursor-pointer">
                                    <input type="checkbox" x-model="onlyExtraMembers" class="rounded text-amber-500">
                                    <span>⭐ Khusus Anggota {{ $election->extracurricular->name }}</span>
                                </label>
                            @endif
                        </div>
                        <div class="relative">
                            <input type="text" x-model="search" @focus="open = true" @click.away="open = false"
                                   placeholder="🔍 Ketik nama atau NISN siswa{{ $isExtraElection ? ' anggota ' . $election->extracurricular->name : ' (dari 798 siswa)' }}..."
                                   class="w-full px-3.5 py-2 rounded-xl bg-white dark:bg-slate-900 border border-indigo-200 dark:border-slate-700 text-xs font-semibold text-slate-800 dark:text-white outline-none focus:ring-2 focus:ring-indigo-500">
                            <div x-show="open && filtered.length > 0" x-cloak
                                 class="absolute z-30 left-0 right-0 mt-1 max-h-48 overflow-y-auto rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 shadow-xl divide-y divide-slate-100 dark:divide-slate-800">
                                <template x-for="st in filtered" :key="st.id">
                                    <button type="button" @mousedown.prevent="selectStudent(st)"
                                            class="w-full text-left px-3 py-2 text-xs hover:bg-indigo-50 dark:hover:bg-indigo-950/60 flex items-center justify-between gap-2 cursor-pointer">
                                        <span class="font-bold text-slate-800 dark:text-white truncate">
                                            <span x-text="st.name"></span>
                                            <span x-show="st.is_extra_member" class="ml-1 px-1.5 py-0.5 rounded bg-emerald-100 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300 text-[9.5px] font-black">Anggota</span>
                                        </span>
                                        <span class="text-[10.5px] font-semibold text-indigo-600 dark:text-indigo-300 shrink-0" x-text="st.class"></span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <input type="hidden" name="primary_student_id" x-model="studentId">
                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-[10.5px] font-bold text-slate-500 mb-0.5">Nama Lengkap Ketua *</label>
                                <input type="text" name="primary_name" x-model="name" required
                                       placeholder="Nama Ketua"
                                       class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-800 dark:text-white">
                            </div>
                            <div>
                                <label class="block text-[10.5px] font-bold text-slate-500 mb-0.5">Kelas Ketua</label>
                                <input type="text" name="primary_class" x-model="className"
                                       placeholder="Contoh: XI Merdeka 1"
                                       class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-800 dark:text-white">
                            </div>
                        </div>
                    </div>

                    <!-- Calon Wakil Ketua (Opsional) -->
                    <div class="p-4 rounded-2xl bg-teal-50/50 dark:bg-teal-950/20 border border-teal-200/80 dark:border-teal-800 space-y-3"
                         x-data="studentPicker(studentsPicker, 'secondary', {{ $isExtraElection ? 'true' : 'false' }})">
                        <div class="flex items-center justify-between">
                            <div class="text-xs font-black uppercase text-teal-700 dark:text-teal-300">2. Calon Wakil Ketua (Opsional)</div>
                            <button type="button" x-show="studentId || name" @click="clear()" class="text-[10px] font-bold text-rose-500 hover:underline cursor-pointer">Kosongkan</button>
                        </div>
                        <div class="relative">
                            <input type="text" x-model="search" @focus="open = true" @click.away="open = false"
                                   placeholder="🔍 Cari siswa untuk Wakil (khusus Paslon OSIS/MPK)..."
                                   class="w-full px-3.5 py-2 rounded-xl bg-white dark:bg-slate-900 border border-teal-200 dark:border-slate-700 text-xs font-semibold text-slate-800 dark:text-white outline-none focus:ring-2 focus:ring-teal-500">
                            <div x-show="open && filtered.length > 0" x-cloak
                                 class="absolute z-30 left-0 right-0 mt-1 max-h-48 overflow-y-auto rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 shadow-xl divide-y divide-slate-100 dark:divide-slate-800">
                                <template x-for="st in filtered" :key="st.id">
                                    <button type="button" @mousedown.prevent="selectStudent(st)"
                                            class="w-full text-left px-3 py-2 text-xs hover:bg-teal-50 dark:hover:bg-teal-950/60 flex items-center justify-between cursor-pointer">
                                        <span class="font-bold text-slate-800 dark:text-white" x-text="st.name"></span>
                                        <span class="text-[10.5px] font-semibold text-teal-600 dark:text-teal-300" x-text="st.class"></span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <input type="hidden" name="secondary_student_id" x-model="studentId">
                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-[10.5px] font-bold text-slate-500 mb-0.5">Nama Wakil (Kosongkan jika tunggal)</label>
                                <input type="text" name="secondary_name" x-model="name"
                                       placeholder="Nama Wakil Ketua"
                                       class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-800 dark:text-white">
                            </div>
                            <div>
                                <label class="block text-[10.5px] font-bold text-slate-500 mb-0.5">Kelas Wakil</label>
                                <input type="text" name="secondary_class" x-model="className"
                                       placeholder="Contoh: X Merdeka 2"
                                       class="w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-800 dark:text-white">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Visi, Misi, Program, Foto & Video -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Visi Kandidat / Paslon</label>
                        <textarea name="vision" rows="3" placeholder="Tuliskan visi kepemimpinan kandidat..."
                                  class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs text-slate-800 dark:text-white outline-none focus:ring-2 focus:ring-indigo-500">{{ old('vision') }}</textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Misi (Pisahkan tiap poin dengan baris baru / Enter)</label>
                        <textarea name="mission" rows="3" placeholder="Meningkatkan kedisiplinan siswa&#10;Mengaktifkan kegiatan literasi & religi..."
                                  class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs text-slate-800 dark:text-white outline-none focus:ring-2 focus:ring-indigo-500">{{ old('mission') }}</textarea>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Program Kerja Unggulan (Per baris)</label>
                        <textarea name="programs" rows="2" placeholder="SMA1LE Digital Fest&#10;Jumat Bersih & Berkah..."
                                  class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs text-slate-800 dark:text-white outline-none focus:ring-2 focus:ring-indigo-500">{{ old('programs') }}</textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Foto Paslon / Kandidat (JPG/PNG, Max 3MB)</label>
                        <input type="file" name="photo" accept="image/*"
                               class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs text-slate-600 dark:text-slate-300">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Link Video Orasi (YouTube/Drive - Opsional)</label>
                        <input type="url" name="video_url" value="{{ old('video_url') }}" placeholder="https://youtube.com/..."
                               class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs text-slate-800 dark:text-white outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-black text-xs shadow-md transition cursor-pointer">
                        + Simpan Kandidat ke Surat Suara
                    </button>
                </div>
            </form>
        </div>

        <!-- Daftar Kandidat Terdaftar -->
        @if($election->candidates->isNotEmpty())
        <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 p-5 sm:p-6 shadow-xs space-y-4">
            <h3 class="text-base font-black text-slate-900 dark:text-white">Daftar Kandidat Terdaftar ({{ $election->candidates->count() }})</h3>
            <div class="divide-y divide-slate-100 dark:divide-slate-800">
                @foreach($election->candidates as $cand)
                <div class="py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-center gap-4 min-w-0">
                        <div class="w-12 h-12 rounded-2xl bg-indigo-600 text-white font-black text-lg flex items-center justify-center shrink-0">
                            {{ $cand->formatted_number }}
                        </div>
                        @if($cand->photo_url)
                            <img src="{{ $cand->photo_url }}" alt="{{ $cand->display_name }}" class="w-12 h-14 rounded-xl object-cover border border-slate-200 dark:border-slate-700 shrink-0">
                        @endif
                        <div class="min-w-0">
                            <div class="font-extrabold text-sm sm:text-base text-slate-900 dark:text-white truncate">{{ $cand->display_name }}</div>
                            <div class="text-xs text-slate-500 dark:text-slate-400">
                                {{ $cand->primary_class }}
                                @if($cand->secondary_class)
                                    &amp; {{ $cand->secondary_class }}
                                @endif
                                @if($cand->tagline)
                                    &bull; <span class="italic">{{ $cand->tagline }}</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button"
                                @click="openEditCandidate(@js([
                                    'id' => $cand->id,
                                    'action' => route('elections.candidates.update', [$election, $cand]),
                                    'candidate_number' => $cand->candidate_number,
                                    'primary_student_id' => $cand->primary_student_id,
                                    'primary_name' => $cand->primary_name,
                                    'primary_class' => $cand->primary_class,
                                    'secondary_student_id' => $cand->secondary_student_id,
                                    'secondary_name' => $cand->secondary_name,
                                    'secondary_class' => $cand->secondary_class,
                                    'tagline' => $cand->tagline,
                                    'vision' => $cand->vision,
                                    'mission' => $cand->mission,
                                    'programs' => $cand->programs,
                                    'video_url' => $cand->video_url,
                                ]))"
                                class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-bold text-xs cursor-pointer">
                            ✏️ Edit
                        </button>

                        <form action="{{ route('elections.candidates.destroy', [$election, $cand]) }}" method="POST"
                              onsubmit="return confirm('Hapus kandidat No. {{ $cand->formatted_number }} ({{ $cand->display_name }})?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/60 dark:hover:bg-rose-900 text-rose-700 dark:text-rose-300 font-bold text-xs cursor-pointer">
                                🗑️ Hapus
                            </button>
                        </form>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @endif
    </div>

    <!-- ============================================================ -->
    <!-- TAB 4: DPT & DAFTAR HADIR PEMILIH (KHUSUS PENGELOLA)         -->
    <!-- ============================================================ -->
    <div x-show="activeTab === 'dpt'" x-cloak class="space-y-4">
        <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 p-5 shadow-xs space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-black text-slate-900 dark:text-white">Daftar Hadir Otomatis &amp; DPT Pemilih</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Status kehadiran otomatis tercatat sebagai <strong>Hadir / Terverifikasi</strong> begitu pemilih login dan memberikan pilihan (maupun lewat Bilik Suara). Total DPT aktif: <strong class="text-indigo-600 dark:text-indigo-400">{{ number_format($analytics['dpt_count']) }} Pemilih</strong>@if(($analytics['additional_dpt_count'] ?? 0) > 0) (termasuk {{ number_format($analytics['additional_dpt_count']) }} DPTb)@endif.</p>
                </div>

                <a href="{{ route('elections.print_dpt', ['election' => $election, 'class_id' => $dptClassId]) }}" target="_blank"
                   class="px-4 py-2 rounded-xl bg-slate-900 dark:bg-slate-100 text-white dark:text-slate-900 font-bold text-xs self-start lg:self-center flex items-center gap-1.5">
                    <span>🖨️</span>
                    <span>Cetak Daftar Hadir (DPT &amp; DPTb)</span>
                </a>
            </div>

            <!-- Ringkasan Kehadiran Otomatis -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                <div class="rounded-2xl bg-indigo-50/70 dark:bg-indigo-950/30 border border-indigo-200/80 dark:border-indigo-900/60 p-3 flex items-center justify-between">
                    <div>
                        <div class="text-[10.5px] font-bold uppercase text-indigo-700 dark:text-indigo-300">Kehadiran Siswa</div>
                        <div class="text-slate-500 dark:text-slate-400">Otomatis dari log suara masuk</div>
                    </div>
                    <div class="text-base font-black text-indigo-700 dark:text-indigo-300 tabular-nums">
                        {{ number_format($analytics['student_voted_count'] ?? 0) }} / {{ number_format($analytics['student_dpt_count'] ?? 0) }}
                    </div>
                </div>
                @if($election->includesPtk())
                    <div class="rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200/80 dark:border-emerald-900/60 p-3 flex items-center justify-between">
                        <div>
                            <div class="text-[10.5px] font-bold uppercase text-emerald-700 dark:text-emerald-300">Kehadiran Kepsek, Guru &amp; TU</div>
                            <div class="text-slate-500 dark:text-slate-400">Terverifikasi akun / NIP</div>
                        </div>
                        <div class="text-base font-black text-emerald-700 dark:text-emerald-300 tabular-nums">
                            {{ number_format($analytics['ptk_voted_count'] ?? 0) }} / {{ number_format($analytics['ptk_dpt_count'] ?? 0) }}
                        </div>
                    </div>
                @endif
                <div class="rounded-2xl bg-teal-50/70 dark:bg-teal-950/30 border border-teal-200/80 dark:border-teal-900/60 p-3 flex items-center justify-between">
                    <div>
                        <div class="text-[10.5px] font-bold uppercase text-teal-700 dark:text-teal-300">Kehadiran Pemilih Tambahan (DPTb)</div>
                        <div class="text-slate-500 dark:text-slate-400">Siswa, GTK &amp; Pihak Luar</div>
                    </div>
                    <div class="text-base font-black text-teal-700 dark:text-teal-300 tabular-nums">
                        {{ number_format($analytics['additional_voted_count'] ?? 0) }} / {{ number_format($analytics['additional_dpt_count'] ?? 0) }}
                    </div>
                </div>
            </div>

            <!-- Filter Form -->
            <form method="GET" action="{{ route('elections.show', $election) }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                <input type="hidden" name="tab" value="dpt">
                <input type="text" name="dpt_search" value="{{ $dptSearch }}" placeholder="Cari nama / NISN siswa / GTK..."
                       class="px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs text-slate-800 dark:text-white outline-none focus:ring-2 focus:ring-indigo-500">

                <select name="dpt_class_id" class="px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-800 dark:text-white">
                    <option value="">-- Semua Kelas / Rombel --</option>
                    @foreach($classes as $cls)
                        <option value="{{ $cls->id }}" {{ (string) $dptClassId === (string) $cls->id ? 'selected' : '' }}>{{ $cls->name }}</option>
                    @endforeach
                </select>

                <select name="dpt_status" class="px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-800 dark:text-white">
                    <option value="all" {{ $dptStatusFilter === 'all' ? 'selected' : '' }}>Semua Status Kehadiran</option>
                    <option value="voted" {{ $dptStatusFilter === 'voted' ? 'selected' : '' }}>✓ Hadir / Terverifikasi</option>
                    <option value="not_voted" {{ $dptStatusFilter === 'not_voted' ? 'selected' : '' }}>⏳ Belum Hadir</option>
                </select>

                <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs cursor-pointer">
                    Terapkan Filter
                </button>
            </form>

            <!-- DPT Table -->
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-slate-500 uppercase font-bold">
                        <tr>
                            <th class="py-3 px-3">No</th>
                            <th class="py-3 px-3">Nama Siswa</th>
                            <th class="py-3 px-3">NIS / NISN</th>
                            <th class="py-3 px-3">Kelas</th>
                            <th class="py-3 px-3">Status Kehadiran (Otomatis)</th>
                            <th class="py-3 px-3">Waktu &amp; Bukti Verifikasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($dptStudents as $idx => $voter)
                            @php
                                $part = $dptParticipations->get($voter->id)
                                    ?? ($voter->user_id ? $dptParticipationsByUser->get($voter->user_id) : null);
                            @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="py-2.5 px-3 font-mono text-slate-400">{{ $dptStudents->firstItem() + $idx }}</td>
                                <td class="py-2.5 px-3 font-bold text-slate-900 dark:text-white">{{ $voter->name }}</td>
                                <td class="py-2.5 px-3 font-mono text-slate-600 dark:text-slate-300">{{ $voter->nisn ?: $voter->nis }}</td>
                                <td class="py-2.5 px-3">
                                    <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 font-semibold text-slate-700 dark:text-slate-300">
                                        {{ $voter->schoolClass?->name ?? $voter->current_rombel ?? '-' }}
                                    </span>
                                </td>
                                <td class="py-2.5 px-3">
                                    @if($part)
                                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 font-bold text-[10.5px]">
                                            ✓ Hadir / Terverifikasi ({{ $part->method_label }})
                                        </span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full bg-amber-100 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 font-bold text-[10.5px]">
                                            ⏳ Belum Hadir
                                        </span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 font-mono text-[11px] text-slate-500 dark:text-slate-400">
                                    @if($part)
                                        {{ $part->voted_at->timezone('Asia/Jakarta')->format('d/m H:i') }} WIB &bull; {{ $part->receipt_code }}
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-slate-400">Tidak ada data pemilih yang cocok dengan filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($dptStudents && $dptStudents->hasPages())
                <div class="pt-3">{{ $dptStudents->links() }}</div>
            @endif
        </div>

        @if($election->includesPtk() && $dptTeachers->isNotEmpty())
            <!-- ============================================================ -->
            <!-- DAFTAR HADIR KEPALA SEKOLAH, GURU & STAF TU (DPT GTK)        -->
            <!-- ============================================================ -->
            <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 p-5 shadow-xs space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h3 class="text-base font-black text-slate-900 dark:text-white">Daftar Hadir Kepala Sekolah, Guru &amp; Staf TU (DPT GTK)</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Otomatis berstatus <strong>Hadir / Terverifikasi</strong> setelah login dan menyalurkan hak suara.</p>
                    </div>
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 self-start sm:self-center">
                        {{ $analytics['ptk_voted_count'] ?? 0 }} / {{ $analytics['ptk_dpt_count'] ?? 0 }} Hadir
                    </span>
                </div>

                <div class="overflow-x-auto max-h-80 overflow-y-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-slate-500 uppercase font-bold sticky top-0">
                            <tr>
                                <th class="py-2.5 px-3">No</th>
                                <th class="py-2.5 px-3">Nama GTK</th>
                                <th class="py-2.5 px-3">NIP</th>
                                <th class="py-2.5 px-3">Unsur / Jabatan</th>
                                <th class="py-2.5 px-3">Status Kehadiran</th>
                                <th class="py-2.5 px-3">Waktu &amp; Bukti Verifikasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($dptTeachers as $tIdx => $t)
                                @php
                                    $tPart = $ptkParticipationsByTeacher->get($t->id)
                                        ?? ($t->user_id ? $ptkParticipationsByUser->get($t->user_id) : null);
                                @endphp
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                    <td class="py-2 px-3 font-mono text-slate-400">{{ $tIdx + 1 }}</td>
                                    <td class="py-2 px-3 font-bold text-slate-900 dark:text-white">{{ $t->formatted_name ?: $t->name }}</td>
                                    <td class="py-2 px-3 font-mono text-slate-600 dark:text-slate-300">{{ $t->nip ?: '-' }}</td>
                                    <td class="py-2 px-3 text-slate-600 dark:text-slate-300">{{ $t->position ?: ($t->employment_type ?: 'GTK') }}</td>
                                    <td class="py-2 px-3">
                                        @if($tPart)
                                            <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 font-bold text-[10.5px]">
                                                ✓ Hadir / Terverifikasi ({{ $tPart->method_label }})
                                            </span>
                                        @else
                                            <span class="px-2.5 py-0.5 rounded-full bg-amber-100 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 font-bold text-[10.5px]">
                                                ⏳ Belum Hadir
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-2 px-3 font-mono text-[11px] text-slate-500 dark:text-slate-400">
                                        @if($tPart)
                                            {{ $tPart->voted_at->timezone('Asia/Jakarta')->format('d/m H:i') }} WIB &bull; {{ $tPart->receipt_code }}
                                        @else
                                            -
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <!-- ============================================================ -->
        <!-- FORMULIR & DAFTAR PEMILIH TAMBAHAN (DPTb) SESUAI ATURAN      -->
        <!-- ============================================================ -->
        <div id="dptb-section"
             class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 p-5 sm:p-6 shadow-xs space-y-5"
             x-data="{
                 category: '{{ old('voter_category', \App\Models\ElectionAdditionalVoter::CATEGORY_SISWA) }}',
                 reasonText: @js(old('reason', '')),
                 unitHint() {
                     return {
                         'siswa': 'Contoh: X-1 / XI MIPA 2 / XII IPS 1',
                         'guru': 'Contoh: Guru Tamu Matematika / Guru Honorer',
                         'tu': 'Contoh: Staf Tata Usaha / Tenaga Kebersihan',
                         'pihak_luar': 'Contoh: Komite Sekolah / Pengawas / Orang Tua / Alumni'
                     }[this.category] || 'Kelas / Jabatan / Instansi Asal';
                 },
                 identityHint() {
                     return {
                         'siswa': 'Masukkan NISN / NIS / No. Surat Pindah resmi',
                         'guru': 'Masukkan NIP / NUPTK / NIK KTP resmi',
                         'tu': 'Masukkan NIP / NIK KTP / No. Pegawai',
                         'pihak_luar': 'Masukkan NIK KTP / No. Kartu Identitas / No. Surat Tugas'
                     }[this.category] || 'NISN / NIP / NIK KTP';
                 },
                 setPresetReason(text) {
                     this.reasonText = text;
                 }
             }">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-teal-100 dark:bg-teal-950/70 text-teal-700 dark:text-teal-300 border border-teal-200 dark:border-teal-800">
                            DPTb &bull; PEMILIH TAMBAHAN RESMI
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">
                            {{ number_format($additionalVoters->count()) }} Terdaftar &bull; {{ number_format($analytics['additional_voted_count'] ?? 0) }} Sudah Memilih
                        </span>
                    </div>
                    <h3 class="text-base sm:text-lg font-black text-slate-900 dark:text-white mt-1.5">
                        Formulir Pendaftaran Pemilih Tambahan (Siswa, Guru/TU &amp; Pihak Luar)
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Digunakan apabila terdapat siswa pindahan/baru, guru/staf TU non-induk, atau pihak luar (Komite Sekolah, Pengawas, Undangan resmi) yang diberikan kesempatan memilih oleh Panitia.
                    </p>
                </div>
            </div>

            <!-- Kotak Aturan Tata Tertib DPTb -->
            <div class="rounded-2xl bg-indigo-50/80 dark:bg-indigo-950/35 border border-indigo-200 dark:border-indigo-900/60 p-4 text-xs text-indigo-950 dark:text-indigo-200 space-y-1.5">
                <div class="font-black uppercase tracking-wider text-[10.5px] text-indigo-700 dark:text-indigo-300 flex items-center gap-1.5">
                    <span>📜</span> Aturan Penambahan Pemilih Tambahan (DPTb) SMAN 1 Lengkong
                </div>
                <ul class="list-disc pl-5 space-y-1 text-[11.5px] leading-relaxed">
                    <li><strong>Wajib Identitas Resmi &amp; Dasar Keputusan:</strong> Setiap pemilih tambahan harus dicatat nomor identitas resminya (NISN/NIP/NIK) serta alasan penetapan dari Panitia agar dapat dipertanggungjawabkan pada Berita Acara.</li>
                    <li><strong>Anti-Duplikasi Otomatis:</strong> Sistem otomatis menolak nomor identitas yang sudah masuk di DPT utama (siswa aktif/GTK dalam cakupan) maupun yang sudah didaftarkan di DPTb sebelumnya (<strong>1 pemilih = 1 suara</strong>).</li>
                    <li><strong>Tiket Bilik Suara Rahasia:</strong> Setelah disimpan, pemilih memperoleh <strong>Kode Tiket Unik (<span class="font-mono">DPTB-...</span>)</strong> untuk mencoblos melalui <em>Bilik Suara TPS</em> atau <em>Bilik Suara Publik</em> (atau langsung memasukkan nomor identitasnya).</li>
                </ul>
            </div>

            @if($errors->hasAny(['voter_category', 'full_name', 'identity_number', 'unit_or_origin', 'gender', 'reason', 'phone', 'notes', 'dptb']))
                <div class="rounded-2xl bg-rose-50 dark:bg-rose-950/50 border border-rose-300 dark:border-rose-800 p-4 text-xs text-rose-800 dark:text-rose-200 space-y-1">
                    <div class="font-black uppercase tracking-wider text-[10.5px]">⚠️ Pendaftaran DPTb Ditolak Aturan Validasi</div>
                    <ul class="list-disc pl-5 space-y-0.5 font-semibold">
                        @foreach($errors->only(['voter_category', 'full_name', 'identity_number', 'unit_or_origin', 'gender', 'reason', 'phone', 'notes', 'dptb']) as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if($election->isClosed())
                <div class="rounded-2xl bg-slate-100 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 p-4 text-xs font-semibold text-slate-600 dark:text-slate-300">
                    🔒 Agenda pemilihan sudah ditutup resmi; formulir penambahan/penghapusan DPTb dikunci.
                </div>
            @else
                <form method="POST" action="{{ route('elections.additional_voters.store', $election) }}"
                      class="rounded-2xl bg-slate-50/90 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-800 p-4 sm:p-5 space-y-4">
                    @csrf

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3.5">
                        <div>
                            <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">
                                Kategori Pemilih <span class="text-rose-500">*</span>
                            </label>
                            <select name="voter_category" x-model="category" required
                                    class="w-full px-3.5 py-2.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-900 dark:text-white outline-none focus:ring-2 focus:ring-indigo-500">
                                @foreach(\App\Models\ElectionAdditionalVoter::categoryOptions() as $catKey => $catLabel)
                                    <option value="{{ $catKey }}">{{ $catLabel }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">
                                Nama Lengkap Sesuai Identitas <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="full_name" value="{{ old('full_name') }}" required minlength="3" maxlength="150"
                                   placeholder="Nama lengkap pemilih..."
                                   class="w-full px-3.5 py-2.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-900 dark:text-white outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>

                        <div>
                            <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">
                                No. Identitas Resmi (NISN / NIP / NIK) <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="identity_number" value="{{ old('identity_number') }}" required minlength="4" maxlength="60"
                                   :placeholder="identityHint()"
                                   class="w-full px-3.5 py-2.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs font-mono font-bold text-slate-900 dark:text-white outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>

                        <div>
                            <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">
                                Kelas / Jabatan / Instansi Asal <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="unit_or_origin" value="{{ old('unit_or_origin') }}" required minlength="2" maxlength="150"
                                   :placeholder="unitHint()"
                                   class="w-full px-3.5 py-2.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-900 dark:text-white outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>

                        <div>
                            <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">
                                Jenis Kelamin <span class="text-rose-500">*</span>
                            </label>
                            <select name="gender" required
                                    class="w-full px-3.5 py-2.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-900 dark:text-white outline-none focus:ring-2 focus:ring-indigo-500">
                                <option value="L" {{ old('gender', 'L') === 'L' ? 'selected' : '' }}>Laki-laki (L)</option>
                                <option value="P" {{ old('gender') === 'P' ? 'selected' : '' }}>Perempuan (P)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">
                                No. HP / WhatsApp (Opsional)
                            </label>
                            <input type="text" name="phone" value="{{ old('phone') }}" maxlength="30"
                                   placeholder="08xxxxxxxxxx (opsional)"
                                   class="w-full px-3.5 py-2.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs font-mono text-slate-900 dark:text-white outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">
                                Dasar / Alasan Pemberian Hak Pilih (Sesuai Aturan Panitia) <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="reason" x-model="reasonText" required minlength="5" maxlength="255"
                                   placeholder="Tuliskan dasar keputusan panitia (misal: Siswa pindahan belum masuk Dapodik / Komite Sekolah / Guru Tamu)"
                                   class="w-full px-3.5 py-2.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-900 dark:text-white outline-none focus:ring-2 focus:ring-indigo-500">
                            <div class="flex flex-wrap gap-1.5 mt-1.5">
                                <button type="button" @click="setPresetReason('Siswa pindahan/baru belum terdata di DPT Dapodik')"
                                        class="px-2 py-0.5 rounded-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-[10.5px] font-semibold text-slate-600 dark:text-slate-300 hover:border-indigo-400 cursor-pointer">
                                    + Siswa Pindahan/Baru
                                </button>
                                <button type="button" @click="setPresetReason('Guru / Staf TU non-induk yang diberi hak pilih oleh Panitia')"
                                        class="px-2 py-0.5 rounded-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-[10.5px] font-semibold text-slate-600 dark:text-slate-300 hover:border-indigo-400 cursor-pointer">
                                    + Guru / TU Baru
                                </button>
                                <button type="button" @click="setPresetReason('Pihak luar / Tamu Undangan resmi (Komite / Pengawas / Orang Tua) sesuai persetujuan Panitia')"
                                        class="px-2 py-0.5 rounded-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-[10.5px] font-semibold text-slate-600 dark:text-slate-300 hover:border-indigo-400 cursor-pointer">
                                    + Pihak Luar (Komite/Tamu)
                                </button>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">
                                Catatan / No. Surat Tugas (Opsional)
                            </label>
                            <input type="text" name="notes" value="{{ old('notes') }}" maxlength="500"
                                   placeholder="Keterangan tambahan panitia..."
                                   class="w-full px-3.5 py-2.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-xs text-slate-900 dark:text-white outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-2 border-t border-slate-200 dark:border-slate-700">
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">
                            Setiap pendaftar DPTb tercatat di <em>Audit Log</em> dan langsung mendapatkan <strong>Kode Tiket Bilik Suara</strong>.
                        </p>
                        <button type="submit"
                                class="px-5 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-500 text-white font-black text-xs shadow-sm cursor-pointer transition shrink-0">
                            + Daftarkan ke Pemilih Tambahan (DPTb)
                        </button>
                    </div>
                </form>
            @endif

            <!-- Tabel DPTb Terdaftar -->
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 text-slate-500 uppercase font-bold">
                        <tr>
                            <th class="py-3 px-3">No</th>
                            <th class="py-3 px-3">Nama &amp; Kategori</th>
                            <th class="py-3 px-3">No. Identitas &amp; Kode Bilik</th>
                            <th class="py-3 px-3">Asal / Unit &amp; Dasar Hak Pilih</th>
                            <th class="py-3 px-3">Status Kehadiran (Otomatis)</th>
                            <th class="py-3 px-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($additionalVoters as $idx => $addVoter)
                            @php
                                $addPart = $addVoter->participation;
                                $catBadge = match ($addVoter->voter_category) {
                                    \App\Models\ElectionAdditionalVoter::CATEGORY_SISWA => 'bg-indigo-100 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300',
                                    \App\Models\ElectionAdditionalVoter::CATEGORY_GURU => 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300',
                                    \App\Models\ElectionAdditionalVoter::CATEGORY_TU => 'bg-sky-100 dark:bg-sky-950/60 text-sky-700 dark:text-sky-300',
                                    default => 'bg-amber-100 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="py-2.5 px-3 font-mono text-slate-400">{{ $idx + 1 }}</td>
                                <td class="py-2.5 px-3">
                                    <div class="font-bold text-slate-900 dark:text-white">{{ $addVoter->full_name }} ({{ $addVoter->gender }})</div>
                                    <span class="inline-block mt-0.5 px-2 py-0.5 rounded-full text-[10px] font-bold {{ $catBadge }}">
                                        {{ $addVoter->category_label }}
                                    </span>
                                </td>
                                <td class="py-2.5 px-3 font-mono">
                                    <div class="font-bold text-slate-800 dark:text-slate-200">{{ $addVoter->identity_number }}</div>
                                    <div class="text-[11px] font-black text-teal-600 dark:text-teal-400">Tiket: {{ $addVoter->voter_code }}</div>
                                </td>
                                <td class="py-2.5 px-3">
                                    <div class="font-bold text-slate-700 dark:text-slate-200">{{ $addVoter->unit_or_origin }}</div>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400">{{ $addVoter->reason }}</div>
                                </td>
                                <td class="py-2.5 px-3">
                                    @if($addPart)
                                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 font-bold text-[10.5px]">
                                            ✓ Hadir / Terverifikasi ({{ $addPart->method_label }})
                                        </span>
                                        <div class="font-mono text-[10px] text-slate-500 mt-0.5">{{ $addPart->voted_at->timezone('Asia/Jakarta')->format('d/m H:i') }} WIB &bull; {{ $addPart->receipt_code }}</div>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full bg-amber-100 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 font-bold text-[10.5px]">
                                            ⏳ Belum Hadir
                                        </span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-right">
                                    @if($addPart || $election->isClosed())
                                        <span class="text-[11px] font-bold text-slate-400">🔒 Terkunci</span>
                                    @else
                                        <form method="POST" action="{{ route('elections.additional_voters.destroy', [$election, $addVoter]) }}"
                                              onsubmit="return confirm('Hapus pemilih tambahan {{ addslashes($addVoter->full_name) }} dari DPTb?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 hover:bg-rose-100 font-bold text-[11px] cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-6 text-center text-slate-400">Belum ada pemilih tambahan (DPTb) yang didaftarkan pada agenda pemilihan ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- TAB 5: PENGATURAN & JADWAL PEMILIHAN                         -->
    <!-- ============================================================ -->
    <div x-show="activeTab === 'settings'" x-cloak class="space-y-5">
        <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 p-5 sm:p-6 shadow-xs space-y-5">
            <h3 class="text-base font-black text-slate-900 dark:text-white">Pengaturan Pemilihan &amp; Jadwal Waktu</h3>

            <form action="{{ route('elections.update', $election) }}" method="POST" class="space-y-4"
                  x-data="{
                      scope: @js($election->voter_scope),
                      includePtk: {{ $election->includesPtk() ? 'true' : 'false' }},
                      onScopeChange(val) {
                          this.scope = val;
                          this.includePtk = val === 'all_school';
                      },
                      onIncludePtkChange(checked) {
                          this.includePtk = Boolean(checked);
                          if (!this.includePtk && this.scope === 'all_school') {
                              this.scope = 'all_students';
                          }
                      }
                  }">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Judul Pemilihan *</label>
                        <input type="text" name="title" value="{{ $election->title }}" required
                               class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm font-semibold text-slate-900 dark:text-white">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Periode *</label>
                        <input type="text" name="period_label" value="{{ $election->period_label }}" required
                               class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm font-semibold text-slate-900 dark:text-white">
                    </div>
                </div>

                @if($election->category === 'ekstrakurikuler')
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Jenis &amp; Nama Ekstrakurikuler *</label>
                    <select name="extracurricular_id" required
                            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-900 dark:text-white">
                        <option value="">-- Pilih Ekstrakurikuler --</option>
                        @foreach($extracurricularsForSettings ?? [] as $exOpt)
                            <option value="{{ $exOpt->id }}" {{ (int) $election->extracurricular_id === (int) $exOpt->id ? 'selected' : '' }}>
                                {{ $exOpt->name }} ({{ $exOpt->category }} &bull; {{ $exOpt->students_count ?? 0 }} Anggota DPT)
                            </option>
                        @endforeach
                    </select>
                </div>
                @endif

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Cakupan Pemilih Tetap (DPT)</label>
                        <select name="voter_scope" x-model="scope" @change="onScopeChange($event.target.value)" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-900 dark:text-white">
                            <option value="all_school" {{ $election->voter_scope === 'all_school' ? 'selected' : '' }}>Seluruh Warga SMAN 1 Lengkong (Siswa, Kepsek, Guru &amp; TU)</option>
                            <option value="all_students" {{ $election->voter_scope === 'all_students' ? 'selected' : '' }}>Seluruh Siswa Aktif</option>
                            <option value="extracurricular_members" {{ $election->voter_scope === 'extracurricular_members' ? 'selected' : '' }}>Khusus Anggota Ekstrakurikuler</option>
                            <option value="grade_x" {{ $election->voter_scope === 'grade_x' ? 'selected' : '' }}>Khusus Kelas X</option>
                            <option value="grade_xi" {{ $election->voter_scope === 'grade_xi' ? 'selected' : '' }}>Khusus Kelas XI</option>
                            <option value="grade_xii" {{ $election->voter_scope === 'grade_xii' ? 'selected' : '' }}>Khusus Kelas XII</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Waktu Mulai (WIB)</label>
                        <input type="datetime-local" name="starts_at"
                               value="{{ $election->starts_at?->timezone('Asia/Jakarta')->format('Y-m-d\TH:i') }}"
                               class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs text-slate-900 dark:text-white">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Waktu Selesai (WIB)</label>
                        <input type="datetime-local" name="ends_at"
                               value="{{ $election->ends_at?->timezone('Asia/Jakarta')->format('Y-m-d\TH:i') }}"
                               class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs text-slate-900 dark:text-white">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Deskripsi</label>
                    <textarea name="description" rows="2" class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs text-slate-900 dark:text-white">{{ $election->description }}</textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <label class="flex items-start gap-2.5 p-3 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 cursor-pointer">
                        <input type="hidden" name="include_ptk" value="0">
                        <input type="checkbox" name="include_ptk" value="1" x-model="includePtk" @change="onIncludePtkChange($event.target.checked)" {{ $election->includesPtk() ? 'checked' : '' }} class="mt-0.5 rounded text-indigo-600">
                        <div>
                            <div class="text-xs font-bold text-slate-800 dark:text-white">Libatkan Kepsek, Guru &amp; TU</div>
                            <div class="text-[10.5px] text-slate-500">Kepala sekolah, guru, dan staf TU masuk DPT &amp; berhak memilih.</div>
                        </div>
                    </label>

                    <label class="flex items-start gap-2.5 p-3 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 cursor-pointer">
                        <input type="checkbox" name="allow_public_quick_count" value="1" {{ $election->allow_public_quick_count ? 'checked' : '' }} class="mt-0.5 rounded text-indigo-600">
                        <div>
                            <div class="text-xs font-bold text-slate-800 dark:text-white">Tampilkan Live Quick Count Publik</div>
                            <div class="text-[10.5px] text-slate-500">Pemilih dapat melihat grafik suara secara live saat pemilihan berjalan.</div>
                        </div>
                    </label>

                    <label class="flex items-start gap-2.5 p-3 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 cursor-pointer">
                        <input type="checkbox" name="enable_booth_mode" value="1" {{ $election->enable_booth_mode ? 'checked' : '' }} class="mt-0.5 rounded text-indigo-600">
                        <div>
                            <div class="text-xs font-bold text-slate-800 dark:text-white">Aktifkan Mode TPS Bilik Suara</div>
                            <div class="text-[10.5px] text-slate-500">Mendukung scan RFID / input NISN atau NIP di bilik suara sekolah.</div>
                        </div>
                    </label>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-black text-xs cursor-pointer">
                        Simpan Pengaturan
                    </button>
                </div>
            </form>

            <!-- Zona Berbahaya: Hapus Pemilihan -->
            <div class="pt-5 border-t border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <div class="text-xs font-extrabold text-rose-600 dark:text-rose-400">Hapus Agenda Pemilihan</div>
                    <div class="text-[11px] text-slate-500">Menghapus agenda ini beserta seluruh kandidat dan catatan suaranya secara permanen.</div>
                </div>
                <form action="{{ route('elections.destroy', $election) }}" method="POST"
                      onsubmit="return confirm('PERINGATAN: Hapus permanen pemilihan ini beserta seluruh data kandidat & suaranya?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white font-bold text-xs cursor-pointer">
                        🗑️ Hapus Pemilihan
                    </button>
                </form>
            </div>
        </div>
    </div>
    @endif

    <!-- ============================================================ -->
    <!-- MODAL KONFIRMASI COBLOS SURAT SUARA DIGITAL                  -->
    <!-- ============================================================ -->
    <div x-show="confirmModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-xs"
         @keydown.escape.window="confirmModalOpen = false">
        <div @click.away="confirmModalOpen = false"
             class="w-full max-w-md bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden text-center p-6 space-y-4">
            <div class="w-16 h-16 mx-auto rounded-2xl bg-emerald-100 dark:bg-emerald-950 text-emerald-600 dark:text-emerald-400 flex items-center justify-center text-3xl font-black shadow-inner">
                🗳️
            </div>
            <div>
                <div class="text-[11px] font-black uppercase tracking-widest text-emerald-600 dark:text-emerald-400">Konfirmasi Surat Suara Anda</div>
                <h3 class="text-lg font-black text-slate-900 dark:text-white mt-1">
                    Paslon No. <span x-text="selectedBallot?.number"></span>
                </h3>
                <p class="text-sm font-bold text-indigo-600 dark:text-indigo-400 mt-0.5" x-text="selectedBallot?.name"></p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-2">
                    Pilihan Anda bersifat <strong>rahasia &amp; final</strong>. Setiap peserta didik hanya dapat memberikan 1 suara sah.
                </p>
            </div>

            <form action="{{ route('elections.vote', $election) }}" method="POST"
                  x-data="{ submittingVote: false }"
                  @submit="if (submittingVote) { $event.preventDefault(); } else { submittingVote = true; }"
                  class="flex flex-col sm:flex-row gap-2.5 pt-2">
                @csrf
                <input type="hidden" name="candidate_id" :value="selectedBallot?.id">
                <button type="button" @click="confirmModalOpen = false" :disabled="submittingVote"
                        class="flex-1 py-2.5 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 disabled:opacity-50 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 font-bold text-xs cursor-pointer">
                    Batal / Cek Lagi
                </button>
                <button type="submit" :disabled="submittingVote"
                        class="flex-1 py-2.5 px-4 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 disabled:opacity-60 text-white font-black text-xs shadow-lg shadow-emerald-600/25 cursor-pointer">
                    <span x-show="!submittingVote">✓ YA, SAHKAN PILIHAN</span>
                    <span x-show="submittingVote" x-cloak>Menyimpan Suara...</span>
                </button>
            </form>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- MODAL EDIT KANDIDAT                                          -->
    <!-- ============================================================ -->
    @if($canManage)
    <div x-show="editModalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/75 backdrop-blur-xs"
         @keydown.escape.window="editModalOpen = false">
        <div @click.away="editModalOpen = false"
             class="w-full max-w-2xl bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden max-h-[90vh] flex flex-col">
            <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between">
                <h3 class="text-base font-black">Edit Profil Kandidat / Paslon</h3>
                <button type="button" @click="editModalOpen = false" class="p-1.5 rounded-xl bg-white/10 hover:bg-white/20 cursor-pointer">✕</button>
            </div>

            <form :action="editForm.action" method="POST" enctype="multipart/form-data" class="p-6 space-y-4 overflow-y-auto">
                @csrf
                @method('PUT')
                <input type="hidden" name="primary_student_id" :value="editForm.primary_student_id">
                <input type="hidden" name="secondary_student_id" :value="editForm.secondary_student_id">

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Nomor Urut *</label>
                        <input type="number" name="candidate_number" x-model="editForm.candidate_number" min="1" required
                               class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm font-black">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Tagline</label>
                        <input type="text" name="tagline" x-model="editForm.tagline"
                               class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Nama Ketua *</label>
                        <input type="text" name="primary_name" x-model="editForm.primary_name" required
                               class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-bold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Kelas Ketua</label>
                        <input type="text" name="primary_class" x-model="editForm.primary_class"
                               class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Nama Wakil (Opsional)</label>
                        <input type="text" name="secondary_name" x-model="editForm.secondary_name"
                               class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-bold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Kelas Wakil</label>
                        <input type="text" name="secondary_class" x-model="editForm.secondary_class"
                               class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Visi</label>
                    <textarea name="vision" x-model="editForm.vision" rows="2" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs"></textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Misi (Per baris)</label>
                    <textarea name="mission" x-model="editForm.mission" rows="3" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs"></textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Program Kerja (Per baris)</label>
                    <textarea name="programs" x-model="editForm.programs" rows="2" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs"></textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Ganti Foto (Opsional)</label>
                        <input type="file" name="photo" accept="image/*" class="w-full px-3 py-1.5 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 dark:text-slate-300 mb-1">Link Video Orasi</label>
                        <input type="url" name="video_url" x-model="editForm.video_url" class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs">
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                    <button type="button" @click="editModalOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 font-bold text-xs cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-black text-xs cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>

<script>
    function studentPicker(students, prefix, onlyMembersDefault = false) {
        return {
            search: '',
            open: false,
            studentId: '',
            name: '',
            className: '',
            onlyExtraMembers: Boolean(onlyMembersDefault),
            get filtered() {
                const pool = this.onlyExtraMembers
                    ? students.filter(s => Boolean(s.is_extra_member))
                    : students;
                const q = this.search.trim().toLowerCase();
                if (!q) return pool.slice(0, 20);
                return pool.filter(s =>
                    (s.name && s.name.toLowerCase().includes(q)) ||
                    (s.nisn && String(s.nisn).toLowerCase().includes(q)) ||
                    (s.class && s.class.toLowerCase().includes(q))
                ).slice(0, 25);
            },
            selectStudent(st) {
                this.studentId = st.id;
                this.name = st.name;
                this.className = st.class;
                this.search = st.name + ' (' + st.class + ')';
                this.open = false;
            },
            clear() {
                this.studentId = '';
                this.name = '';
                this.className = '';
                this.search = '';
            }
        };
    }

    function electionWorkspace(config) {
        return {
            activeTab: config.activeTab,
            liveUrl: config.liveUrl,
            isLive: config.isLive,
            analytics: config.initialAnalytics,
            studentsPicker: config.studentsPicker || [],
            countdownText: '',
            confirmModalOpen: false,
            selectedBallot: null,
            editModalOpen: false,
            editForm: {},

            init() {
                this.updateCountdown();
                setInterval(() => this.updateCountdown(), 1000);

                if (this.isLive) {
                    setInterval(() => {
                        if (this.activeTab === 'quickcount') {
                            this.refreshLiveData();
                        }
                    }, 5000);
                }
            },

            confirmBallot(ballot) {
                this.selectedBallot = ballot;
                this.confirmModalOpen = true;
            },

            openEditCandidate(data) {
                this.editForm = Object.assign({}, data);
                this.editModalOpen = true;
            },

            async refreshLiveData() {
                try {
                    const res = await fetch(this.liveUrl, { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) return;
                    const payload = await res.json();
                    if (payload.public_hidden) {
                        this.analytics.dpt_count = payload.dpt_count;
                        this.analytics.participations_count = payload.participations_count;
                        this.analytics.remaining_voters = payload.remaining_voters;
                        this.analytics.turnout_pct = payload.turnout_pct;
                        this.analytics.class_breakdown = payload.class_breakdown;
                        this.analytics.level_breakdown = payload.level_breakdown;
                        this.analytics.updated_at = payload.updated_at;
                    } else {
                        this.analytics = payload;
                    }
                } catch (e) {
                    // Silent network retry next cycle
                }
            },

            updateCountdown() {
                const now = Date.now();
                const startMs = config.startsAtIso ? Date.parse(config.startsAtIso) : null;
                const endMs = config.endsAtIso ? Date.parse(config.endsAtIso) : null;

                let diff = null;
                let prefix = '';

                if (startMs && now < startMs) {
                    diff = startMs - now;
                    prefix = 'Dibuka dalam ';
                } else if (endMs && now < endMs && this.isLive) {
                    diff = endMs - now;
                    prefix = 'Sisa Waktu: ';
                } else {
                    this.countdownText = '';
                    return;
                }

                const totalSec = Math.max(0, Math.floor(diff / 1000));
                const days = Math.floor(totalSec / 86400);
                const hrs = Math.floor((totalSec % 86400) / 3600);
                const mins = Math.floor((totalSec % 3600) / 60);
                const secs = totalSec % 60;

                const pad = n => String(n).padStart(2, '0');
                this.countdownText = days > 0
                    ? `${prefix}${days}h ${pad(hrs)}j ${pad(mins)}m ${pad(secs)}d`
                    : `${prefix}${pad(hrs)}j ${pad(mins)}m ${pad(secs)}d`;
            }
        };
    }
</script>
@endsection
