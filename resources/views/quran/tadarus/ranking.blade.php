@extends('layouts.app')

@section('title', 'Ranking Tadarus & Piagam Penghargaan - SMAN 1 Lengkong')

@section('content')
<div class="space-y-6">

    <!-- NAVIGASI TADARUS MENYAMPING -->
    @include('quran.tadarus.partials.nav')

    <!-- HERO HEADER RANKING & PIAGAM -->
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-amber-900 via-emerald-950 to-slate-950 p-6 sm:p-8 text-white border border-amber-500/30 shadow-2xl">
        <div class="absolute -right-16 -top-16 w-80 h-80 rounded-full bg-amber-500/15 blur-3xl pointer-events-none"></div>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="space-y-2 max-w-2xl">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest bg-amber-500/20 text-amber-300 border border-amber-400/30">
                        🏆 PENGHARGAAN TADARUS AL-QUR'AN
                    </span>
                    <span class="px-3 py-1 rounded-full text-[10px] font-bold bg-white/10 text-emerald-200">
                        {{ $range['label'] }}
                    </span>
                </div>

                <h1 class="text-2xl sm:text-3xl font-black tracking-tight text-white">
                    Ranking Bacaan Ayat Terbanyak &amp; Piagam Penghargaan
                </h1>

                <p class="text-xs sm:text-sm text-amber-100 leading-relaxed">
                    Pemeringkatan resmi warga SMAN 1 Lengkong berdasarkan <strong>total ayat Al-Qur'an terverifikasi terbanyak</strong> untuk 3 kategori penghargaan terpisah: <strong>Siswa, Dewan Guru, dan Staf Tata Usaha (TU)</strong> berdasarkan rentang tanggal atau periode kompetisi. Peraih peringkat terbaik berhak mendapatkan <strong>Piagam Penghargaan Resmi Sekolah</strong>.
                </p>
            </div>

            <!-- Form Pilih Periode Mingguan / Bulanan / Rentang Tanggal -->
            <form method="GET" action="{{ route('quran.tadarus.ranking') }}"
                  x-data="{ period: '{{ $period }}' }"
                  class="p-4 rounded-2xl bg-white/10 border border-white/15 backdrop-blur-md flex flex-wrap items-end gap-2.5 shrink-0">
                <div>
                    <label class="block text-[10px] font-black uppercase tracking-wider text-amber-200 mb-1">Periode</label>
                    <select name="period" x-model="period" class="px-3 py-2 text-xs font-bold rounded-xl bg-slate-900/90 border border-white/20 text-white outline-none">
                        <option value="weekly" {{ $period === 'weekly' ? 'selected' : '' }}>Mingguan (Senin–Minggu)</option>
                        <option value="monthly" {{ $period === 'monthly' ? 'selected' : '' }}>Bulanan (1 Bulan Penuh)</option>
                        <option value="custom" {{ $period === 'custom' ? 'selected' : '' }}>Rentang Tanggal Bebas</option>
                    </select>
                </div>
                <div x-show="period !== 'custom'">
                    <label class="block text-[10px] font-black uppercase tracking-wider text-amber-200 mb-1">Tanggal Acuan</label>
                    <input type="date" name="date" value="{{ $filters['date'] }}"
                           class="px-3 py-2 text-xs font-bold rounded-xl bg-slate-900/90 border border-white/20 text-white outline-none">
                </div>
                <div x-show="period === 'custom'" x-cloak>
                    <label class="block text-[10px] font-black uppercase tracking-wider text-amber-200 mb-1">Dari Tanggal</label>
                    <input type="date" name="start_date" value="{{ $filters['start_date'] ?? $range['start_date'] }}"
                           class="px-3 py-2 text-xs font-bold rounded-xl bg-slate-900/90 border border-white/20 text-white outline-none">
                </div>
                <div x-show="period === 'custom'" x-cloak>
                    <label class="block text-[10px] font-black uppercase tracking-wider text-amber-200 mb-1">Sampai Tanggal</label>
                    <input type="date" name="end_date" value="{{ $filters['end_date'] ?? $range['end_date'] }}"
                           class="px-3 py-2 text-xs font-bold rounded-xl bg-slate-900/90 border border-white/20 text-white outline-none">
                </div>
                <input type="hidden" name="category" value="{{ $filters['category'] }}">
                <button type="submit" class="px-4 py-2 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 text-xs font-black shadow-md transition cursor-pointer">
                    Tampilkan Ranking
                </button>
            </form>
        </div>
    </div>

    <!-- FLASH MESSAGES -->
    @if(session('error'))
        <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/50 border border-rose-300 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-xs font-bold">
            ⚠️ {{ session('error') }}
        </div>
    @endif

    <!-- PANEL POSISI PRIBADI SESUAI PERAN -->
    @if(!empty($roleContext))
        @php
            $myGroupKey = $roleContext['ranking_group'] ?? 'siswa';
            $myEntry = $roleContext['my_weekly_entry'] ?? null;
        @endphp
        <div class="p-4 sm:p-5 rounded-3xl bg-white dark:bg-slate-900 border border-emerald-300 dark:border-emerald-800 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <div class="text-[10px] font-black uppercase tracking-wider text-emerald-600 dark:text-emerald-400">
                    {{ $roleContext['role_badge'] ?? 'Warga Sekolah' }}
                </div>
                <div class="text-sm font-black text-slate-900 dark:text-white mt-0.5">
                    @if($myEntry)
                        Peringkat Mingguan Anda: <span class="text-amber-600 dark:text-amber-400">#{{ $myEntry['rank'] }}</span> di Kategori {{ $roleContext['ranking_category_label'] ?? '' }} ({{ number_format($myEntry['total_ayahs']) }} ayat sah)
                    @else
                        Kategori Penghargaan Anda: <strong>{{ $roleContext['ranking_category_label'] ?? 'Warga Sekolah' }}</strong> • Ayo baca minimal {{ $roleContext['daily_target_ayahs'] ?? 10 }} ayat hari ini!
                    @endif
                </div>
            </div>
            <a href="{{ route('quran.tadarus.ranking', ['period' => $period, 'date' => $filters['date'], 'start_date' => $filters['start_date'] ?? $range['start_date'], 'end_date' => $filters['end_date'] ?? $range['end_date'], 'category' => $myGroupKey]) }}"
               class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-extrabold transition shrink-0">
                Fokus ke Kategori {{ $roleContext['ranking_category_label'] ?? '' }}
            </a>
        </div>
    @endif

    <!-- TAB FILTER KATEGORI PENGHARGAAN (SISWA / GURU / TU) -->
    <div class="flex flex-wrap items-center gap-2">
        @php
            $catTabs = [
                'all' => '🌟 Semua Kategori (Siswa, Guru & TU)',
                'siswa' => '🎓 Kategori Siswa',
                'guru' => '👨‍🏫 Kategori Dewan Guru',
                'tu' => '🗂️ Kategori Staf TU',
            ];
            $viewerGroupOrder = array_keys($categories);
            $preferredCat = $roleContext['ranking_group'] ?? null;
            if ($preferredCat && in_array($preferredCat, $viewerGroupOrder, true)) {
                $viewerGroupOrder = array_values(array_unique(array_merge([$preferredCat], $viewerGroupOrder)));
            }
        @endphp
        @foreach($catTabs as $catKey => $catLabel)
            <a href="{{ route('quran.tadarus.ranking', ['period' => $period, 'date' => $filters['date'], 'start_date' => $filters['start_date'] ?? $range['start_date'], 'end_date' => $filters['end_date'] ?? $range['end_date'], 'category' => $catKey]) }}"
               class="px-4 py-2.5 rounded-xl text-xs font-extrabold transition {{ $filters['category'] === $catKey ? 'bg-emerald-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-800 hover:border-emerald-400' }}">
                {{ $catLabel }}
            </a>
        @endforeach
    </div>

    <!-- DAFTAR KATEGORI RANKING & PODIUM -->
    <div class="space-y-6">
        @foreach($viewerGroupOrder as $catKey)
            @php $cat = $categories[$catKey]; @endphp
            @if($filters['category'] === 'all' || $filters['category'] === $catKey)
                <div class="rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs overflow-hidden">
                    <div class="p-5 sm:p-6 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="text-base sm:text-lg font-black text-slate-900 dark:text-white">{{ $cat['title'] }}</h2>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300">
                                    {{ $cat['total_participants'] }} Peserta Aktif
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                                Total bacaan sah kategori ini: <strong class="text-emerald-600 dark:text-emerald-400">{{ number_format($cat['total_ayahs']) }} ayat</strong> • Penilaian berdasar jumlah ayat terverifikasi terbanyak.
                            </p>
                        </div>
                        @if($canIssueCertificates && $cat['rows']->isNotEmpty())
                            @php $catFirstWinner = $cat['rows']->first(); @endphp
                            <a href="{{ route('quran.tadarus.certificate', ['user' => $catFirstWinner['user_id'], 'period' => $period, 'date' => $filters['date'], 'start_date' => $filters['start_date'] ?? $range['start_date'], 'end_date' => $filters['end_date'] ?? $range['end_date'], 'category' => $catKey]) }}"
                               target="_blank"
                               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-black shadow-xs transition shrink-0">
                                <span>🏆</span>
                                <span>Cetak Piagam Juara #1 ({{ $cat['short_label'] }})</span>
                            </a>
                        @endif
                    </div>

                    @if($cat['top_three']->isNotEmpty())
                        <!-- PODIUM JUARA 1, 2, 3 -->
                        <div class="p-5 sm:p-6 grid grid-cols-1 md:grid-cols-3 gap-4 bg-slate-50/70 dark:bg-slate-800/30 border-b border-slate-100 dark:border-slate-800">
                            @foreach($cat['top_three'] as $winner)
                                @php
                                    $medal = match ($winner['rank']) {
                                        1 => '🥇',
                                        2 => '🥈',
                                        default => '🥉',
                                    };
                                    $podiumStyle = match ($winner['rank']) {
                                        1 => 'border-amber-400 bg-gradient-to-br from-amber-50 to-white dark:from-amber-950/40 dark:to-slate-900 shadow-md',
                                        2 => 'border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900',
                                        default => 'border-amber-700/30 dark:border-amber-900/50 bg-white dark:bg-slate-900',
                                    };
                                    $canPrintThisCert = $canIssueCertificates || ((int) $user->id === (int) $winner['user_id']);
                                @endphp
                                <div class="p-4 rounded-2xl border {{ $podiumStyle }} flex flex-col justify-between gap-3">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="flex items-center gap-2.5">
                                            <div class="text-2xl leading-none">{{ $medal }}</div>
                                            <div>
                                                <div class="text-[10px] font-black uppercase tracking-wider text-amber-600 dark:text-amber-400">
                                                    Peringkat #{{ $winner['rank'] }}
                                                </div>
                                                <div class="text-sm font-black text-slate-900 dark:text-white leading-snug">
                                                    {{ $winner['name'] }}
                                                </div>
                                                <div class="text-[11px] text-slate-500 dark:text-slate-400">
                                                    {{ $winner['subtitle'] }}
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-3 gap-2 pt-2 border-t border-slate-200/70 dark:border-slate-800 text-center">
                                        <div>
                                            <div class="text-base font-black text-emerald-600 dark:text-emerald-400">{{ number_format($winner['total_ayahs']) }}</div>
                                            <div class="text-[10px] font-bold text-slate-400">Ayat Sah</div>
                                        </div>
                                        <div>
                                            <div class="text-base font-black text-slate-800 dark:text-slate-200">{{ $winner['surahs_count'] }}</div>
                                            <div class="text-[10px] font-bold text-slate-400">Surat</div>
                                        </div>
                                        <div>
                                            <div class="text-base font-black text-teal-600 dark:text-teal-400">{{ $winner['total_minutes'] }}</div>
                                            <div class="text-[10px] font-bold text-slate-400">Menit</div>
                                        </div>
                                    </div>

                                    @if($canPrintThisCert)
                                        <a href="{{ route('quran.tadarus.certificate', ['user' => $winner['user_id'], 'period' => $period, 'date' => $filters['date'], 'start_date' => $filters['start_date'] ?? $range['start_date'], 'end_date' => $filters['end_date'] ?? $range['end_date'], 'category' => $catKey]) }}"
                                           target="_blank"
                                           class="w-full py-2 px-3 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-xs text-center shadow-xs transition">
                                            🏅 Cetak Piagam Penghargaan
                                        </a>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <!-- TABEL LENGKAP PERINGKAT KATEGORI -->
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-slate-50 dark:bg-slate-800/70 text-[10px] font-black uppercase tracking-wider text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800">
                                    <th class="px-4 py-3 text-center w-16">Rank</th>
                                    <th class="px-4 py-3">Nama &amp; Identitas</th>
                                    <th class="px-4 py-3">Keterangan / Kelas</th>
                                    <th class="px-4 py-3 text-center">Total Ayat Sah</th>
                                    <th class="px-4 py-3 text-center">Sesi / Surat</th>
                                    <th class="px-4 py-3 text-center">Durasi</th>
                                    <th class="px-4 py-3 text-right">Piagam</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @forelse($cat['rows'] as $row)
                                    @php
                                        $canPrintRow = $canIssueCertificates || ($row['is_winner'] && (int) $user->id === (int) $row['user_id']);
                                    @endphp
                                    <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30 transition">
                                        <td class="px-4 py-3 text-center font-black text-sm {{ $row['rank'] <= 3 ? 'text-amber-600 dark:text-amber-400' : 'text-slate-500' }}">
                                            #{{ $row['rank'] }}
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="font-black text-slate-900 dark:text-white">{{ $row['name'] }}</div>
                                            <div class="text-[10px] font-mono text-slate-400">{{ $row['identifier'] }}</div>
                                        </td>
                                        <td class="px-4 py-3 text-slate-600 dark:text-slate-300 font-semibold">
                                            {{ $row['subtitle'] }}
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            <span class="px-2.5 py-1 rounded-full bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 font-black">
                                                {{ number_format($row['total_ayahs']) }} ayat
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-center text-slate-600 dark:text-slate-300">
                                            {{ $row['sessions_count'] }} sesi • {{ $row['surahs_count'] }} surat
                                        </td>
                                        <td class="px-4 py-3 text-center font-bold text-slate-700 dark:text-slate-300">
                                            {{ $row['total_minutes'] }} mnt
                                        </td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap">
                                            @if($canPrintRow)
                                                <a href="{{ route('quran.tadarus.certificate', ['user' => $row['user_id'], 'period' => $period, 'date' => $filters['date'], 'start_date' => $filters['start_date'] ?? $range['start_date'], 'end_date' => $filters['end_date'] ?? $range['end_date'], 'category' => $catKey]) }}"
                                                   target="_blank"
                                                   class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-[11px] font-black transition">
                                                    <span>🏅</span>
                                                    <span>Cetak Piagam</span>
                                                </a>
                                            @else
                                                <span class="text-[10px] text-slate-400">-</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="px-4 py-8 text-center text-slate-500 dark:text-slate-400">
                                            Belum ada peserta dengan bacaan ayat terverifikasi pada periode ini di kategori {{ $cat['short_label'] }}.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        @endforeach
    </div>
</div>
@endsection
