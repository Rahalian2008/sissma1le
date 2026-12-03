@extends('layouts.app')

@section('title', "Surat {$surah['name']} ({$surah['translation']}) - Al-Qur'an Digital")

@push('styles')
<style>
    .font-arabic {
        font-family: 'Amiri', 'Traditional Arabic', 'Scheherazade New', 'Noto Naskh Arabic', serif;
        line-height: 2.2;
    }
    .ayah-highlight {
        animation: highlightPulse 2s ease-in-out;
    }
    @keyframes highlightPulse {
        0%, 100% { background-color: transparent; }
        50% { background-color: rgba(16, 185, 129, 0.2); }
    }

    /* Simbol Ornamen Akhir Ayat Al-Qur'an (Rosette / Medallion Tradisional Khas Mushaf) */
    .ayah-marker {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        position: relative;
        width: 1.45em;
        height: 1.45em;
        vertical-align: middle;
        margin: 0 0.25em 0 0.4em;
        user-select: none;
        line-height: 1;
    }
    .ayah-marker svg {
        width: 100%;
        height: 100%;
        display: block;
    }
    .ayah-marker .ayah-num {
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        font-family: 'Amiri', 'Traditional Arabic', serif;
        font-weight: 700;
        line-height: 1;
        padding-top: 0.08em;
    }
    .ayah-marker .ayah-num.digits-1 {
        font-size: 0.52em;
    }
    .ayah-marker .ayah-num.digits-2 {
        font-size: 0.44em;
    }
    .ayah-marker .ayah-num.digits-3 {
        font-size: 0.36em;
    }
</style>
@endpush

@section('content')
<div class="space-y-6 max-w-5xl mx-auto" x-data="quranReaderApp()">

    <!-- NAVIGASI TADARUS MENYAMPING -->
    @include('quran.tadarus.partials.nav')

    <!-- TOP NAV BAR: KEMBALI, PILIH SURAT & NAVIGASI -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
        <div class="flex items-center gap-2 flex-wrap">
            <a href="{{ route('quran.index') }}" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 font-bold text-xs transition flex items-center gap-1.5 cursor-pointer">
                <span>⬅</span>
                <span class="hidden sm:inline">Daftar Surat</span>
            </a>

            <a href="{{ route('quran.tadarus.index') }}" class="px-3 py-2 rounded-xl bg-teal-50 hover:bg-teal-100 dark:bg-teal-950/60 dark:hover:bg-teal-900/60 text-teal-700 dark:text-teal-300 border border-teal-200 dark:border-teal-800 font-bold text-xs transition flex items-center gap-1.5">
                <span>🕌</span>
                <span class="hidden sm:inline">Tadarus Saya</span>
            </a>

            <!-- Dropdown Pindah Surat Cepat -->
            <select @change="window.location.href = '{{ url('/quran/surah') }}/' + $event.target.value" class="px-3 py-2 text-xs font-bold bg-slate-100 dark:bg-slate-800 border-none rounded-xl outline-none text-slate-900 dark:text-white cursor-pointer max-w-[220px]">
                @foreach($allSurahs as $s)
                    <option value="{{ $s['number'] }}" {{ $s['number'] == $surah['number'] ? 'selected' : '' }}>
                        {{ $s['number'] }}. {{ $s['name'] }} ({{ $s['ayah_count'] }} ay.)
                    </option>
                @endforeach
            </select>
        </div>

        <div class="flex items-center gap-1.5 self-end sm:self-center">
            @if(!empty($surah['prev_surah']))
                <a href="{{ route('quran.show', $surah['prev_surah']['number']) }}" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 font-bold text-xs transition flex items-center gap-1" title="Surat Sebelumnya">
                    <span>⬅</span>
                    <span class="hidden md:inline">{{ $surah['prev_surah']['name'] }}</span>
                </a>
            @endif

            @if(!empty($surah['next_surah']))
                <a href="{{ route('quran.show', $surah['next_surah']['number']) }}" class="px-3 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs transition flex items-center gap-1 shadow-xs" title="Surat Berikutnya">
                    <span class="hidden md:inline">{{ $surah['next_surah']['name'] }}</span>
                    <span>➡</span>
                </a>
            @endif
        </div>
    </div>

    <!-- HERO HEADER SURAT & FULL AUDIO PLAYER -->
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-900 via-teal-950 to-slate-950 p-6 sm:p-8 text-white border border-emerald-500/30 shadow-2xl">
        <div class="absolute -right-20 -top-20 w-80 h-80 rounded-full bg-emerald-500/20 blur-3xl pointer-events-none"></div>

        <div class="relative z-10 text-center space-y-4 max-w-2xl mx-auto">
            <!-- Badges -->
            <div class="flex items-center justify-center gap-2 flex-wrap">
                <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-500/20 text-emerald-300 border border-emerald-400/30">
                    SURAT KE-{{ $surah['number'] }} ({{ $surah['number_arabic'] ?? App\Services\QuranDataService::toArabicDigits($surah['number']) }})
                </span>
                <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-white/10 text-slate-200">
                    {{ $surah['revelation'] }}
                </span>
                <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-teal-500/20 text-teal-300 border border-teal-400/30">
                    {{ $surah['ayah_count'] }} AYAT ({{ $surah['ayah_count_arabic'] ?? App\Services\QuranDataService::toArabicDigits($surah['ayah_count']) }})
                </span>
            </div>

            <!-- Kaligrafi & Nama Surat -->
            <div class="font-arabic text-4xl sm:text-6xl font-bold text-amber-300 tracking-wide drop-shadow-md" dir="rtl">
                {{ $surah['arabic'] }}
            </div>

            <div>
                <h1 class="text-2xl sm:text-3xl font-black text-white tracking-tight">
                    Surat {{ $surah['name'] }}
                </h1>
                <div class="text-sm text-emerald-200 font-medium mt-1">
                    Arti: <span class="font-bold text-amber-300">"{{ $surah['translation'] }}"</span>
                </div>
            </div>

            <!-- AUDIO PLAYER 1 SURAT PENUH -->
            @if(!empty($surah['audio_full']))
                <div class="p-4 rounded-2xl bg-white/10 backdrop-blur-md border border-white/15 max-w-lg mx-auto space-y-3">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <button type="button" @click="toggleFullSurahAudio()" class="w-11 h-11 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 flex items-center justify-center text-lg font-black shadow-lg transition cursor-pointer shrink-0">
                                <span x-text="isFullAudioPlaying ? '⏸' : '▶'"></span>
                            </button>
                            <div class="text-left">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-amber-300">AUDIO MUROTTAL 1 SURAT LENGKAP</div>
                                <div class="text-xs font-black text-white truncate">Syaikh Mishary Rashid Alafasy</div>
                            </div>
                        </div>

                        <div class="text-right font-mono text-[11px] text-emerald-200">
                            <span x-text="audioCurrentFormatted">00:00</span> / <span x-text="audioDurationFormatted">--:--</span>
                        </div>
                    </div>

                    <!-- Audio Progress Bar -->
                    <div class="w-full bg-white/20 rounded-full h-2 cursor-pointer relative" @click="seekFullAudio($event)">
                        <div class="bg-amber-400 h-2 rounded-full transition-all" :style="'width: ' + audioProgressPercent + '%'"></div>
                    </div>
                </div>
            @endif

            <!-- Deskripsi / Asbabun Nuzul Toggle -->
            @if(!empty($surah['description']))
                <div class="pt-2">
                    <button type="button" @click="showDescription = !showDescription" class="text-xs font-bold text-emerald-300 hover:text-white transition flex items-center gap-1.5 mx-auto cursor-pointer">
                        <span x-text="showDescription ? '▼ Sembunyikan Deskripsi & Sejarah Surat' : '▶ Baca Penjelasan & Sejarah Surat'"></span>
                    </button>
                    <div x-show="showDescription" x-transition class="mt-3 p-4 rounded-2xl bg-slate-950/70 border border-white/10 text-left text-xs text-slate-200 leading-relaxed max-w-2xl mx-auto">
                        {{ $surah['description'] }}
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- PANEL PELACAK SESI TADARUS TERVERIFIKASI -->
    <div class="p-4 sm:p-5 rounded-2xl sm:rounded-3xl bg-white dark:bg-slate-900 border border-emerald-500/30 dark:border-emerald-800 shadow-sm space-y-3">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl flex items-center justify-center text-lg shrink-0"
                     :class="tadarusPaused ? 'bg-amber-500/15 text-amber-600 dark:text-amber-400' : 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'">
                    <span x-text="tadarusCompleted ? '✅' : (tadarusPaused ? '⏸' : '⏱')"></span>
                </div>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="text-xs font-black text-slate-900 dark:text-white">
                            Sesi Tadarus Terverifikasi
                        </span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider"
                              :class="tadarusCompleted ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' : (tadarusPaused ? 'bg-amber-500/15 text-amber-700 dark:text-amber-300' : 'bg-teal-500/15 text-teal-700 dark:text-teal-300')"
                              x-text="tadarusCompleted ? 'Selesai Tercatat' : (tadarusPaused ? 'Jeda (Tab Tidak Aktif)' : 'Merekam Fokus Baca')">
                        </span>
                    </div>
                    <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 flex items-center gap-2 flex-wrap">
                        <span>Durasi Aktif: <strong class="font-mono text-emerald-600 dark:text-emerald-400" x-text="formatTime(tadarusActiveSeconds)"></strong></span>
                        <span>•</span>
                        <span>Terpantau s.d. Ayat <strong class="text-slate-800 dark:text-slate-200" x-text="tadarusMaxScrolledAyah"></strong></span>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <div class="flex items-center gap-1.5 text-xs bg-slate-100 dark:bg-slate-800 px-2.5 py-1.5 rounded-xl">
                    <span class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">Ayat:</span>
                    <input type="number" min="1" max="{{ $surah['ayah_count'] }}" x-model.number="tadarusStartAyah"
                           class="w-12 px-1.5 py-0.5 text-xs font-bold text-center bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg text-slate-900 dark:text-white outline-none">
                    <span class="text-slate-400">–</span>
                    <input type="number" min="1" max="{{ $surah['ayah_count'] }}" x-model.number="tadarusEndAyah"
                           class="w-12 px-1.5 py-0.5 text-xs font-bold text-center bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg text-slate-900 dark:text-white outline-none">
                </div>

                <button type="button"
                        @click="openTadarusVerificationModal()"
                        :disabled="tadarusLoadingCheckpoint"
                        class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-extrabold text-xs shadow-xs transition flex items-center gap-1.5 cursor-pointer disabled:opacity-50">
                    <span>✓</span>
                    <span x-text="tadarusLoadingCheckpoint ? 'Menyiapkan Uji Ayat...' : 'Selesai & Verifikasi Tadarus'"></span>
                </button>
            </div>
        </div>
    </div>

    <!-- STICKY TOOLBAR PENGATURAN BACA (UKURAN FONT, TOGGLE LATIN, TOGGLE ARTI, LOMPAT AYAT) -->
    <div class="sticky top-20 z-30 p-3 sm:p-4 rounded-2xl sm:rounded-3xl bg-white/95 dark:bg-slate-900/95 backdrop-blur-md border border-slate-200 dark:border-slate-800 shadow-lg flex flex-col md:flex-row md:items-center justify-between gap-3">
        <!-- Pengatur Ukuran Font Teks Arab -->
        <div class="flex items-center gap-1.5 flex-wrap">
            <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mr-1">Teks Arab:</span>
            <button type="button" @click="fontSize = 'text-2xl'" :class="fontSize === 'text-2xl' ? 'bg-emerald-600 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300'" class="px-2.5 py-1 rounded-lg text-xs font-bold transition cursor-pointer">
                Kecil
            </button>
            <button type="button" @click="fontSize = 'text-3xl'" :class="fontSize === 'text-3xl' ? 'bg-emerald-600 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300'" class="px-2.5 py-1 rounded-lg text-xs font-bold transition cursor-pointer">
                Normal
            </button>
            <button type="button" @click="fontSize = 'text-4xl'" :class="fontSize === 'text-4xl' ? 'bg-emerald-600 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300'" class="px-2.5 py-1 rounded-lg text-xs font-bold transition cursor-pointer">
                Besar
            </button>
            <button type="button" @click="fontSize = 'text-5xl'" :class="fontSize === 'text-5xl' ? 'bg-emerald-600 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300'" class="px-2.5 py-1 rounded-lg text-xs font-bold transition cursor-pointer">
                Sangat Besar
            </button>
        </div>

        <!-- Toggles: Latin & Terjemah -->
        <div class="flex items-center gap-2 flex-wrap text-xs">
            <!-- Mode Baca Switcher -->
            <div class="flex items-center gap-1 p-1 rounded-xl bg-slate-100 dark:bg-slate-800 text-[11px]">
                <button type="button" @click="showLatin = true; showTranslation = true" :class="(showLatin && showTranslation) ? 'bg-white dark:bg-slate-700 text-emerald-600 dark:text-emerald-400 font-black shadow-xs' : 'text-slate-500'" class="px-2 py-1 rounded-lg transition cursor-pointer">
                    Lengkap
                </button>
                <button type="button" @click="showLatin = false; showTranslation = false" :class="(!showLatin && !showTranslation) ? 'bg-white dark:bg-slate-700 text-emerald-600 dark:text-emerald-400 font-black shadow-xs' : 'text-slate-500'" class="px-2 py-1 rounded-lg transition cursor-pointer">
                    Mushaf (Arab)
                </button>
            </div>

            <label class="flex items-center gap-1.5 cursor-pointer select-none text-slate-700 dark:text-slate-300">
                <input type="checkbox" x-model="showLatin" class="rounded text-emerald-600 focus:ring-0">
                <span>Latin</span>
            </label>

            <label class="flex items-center gap-1.5 cursor-pointer select-none text-slate-700 dark:text-slate-300">
                <input type="checkbox" x-model="showTranslation" class="rounded text-emerald-600 focus:ring-0">
                <span>Terjemah</span>
            </label>

            <!-- Lompat ke Ayat -->
            <select @change="scrollToAyah($event.target.value)" class="px-2.5 py-1 text-xs font-bold bg-slate-100 dark:bg-slate-800 border-none rounded-xl outline-none text-slate-700 dark:text-slate-300 cursor-pointer">
                <option value="">Lompat Ayat</option>
                @for($a = 1; $a <= $surah['ayah_count']; $a++)
                    <option value="{{ $a }}">Ayat {{ $a }} ({{ App\Services\QuranDataService::toArabicDigits($a) }})</option>
                @endfor
            </select>
        </div>
    </div>

    <!-- BISMILLAH CALLIGRAPHY (KECUALI SURAT AT-TAUBAH NO 9) -->
    @if($surah['number'] != 9 && $surah['number'] != 1)
        <div class="py-6 sm:py-8 text-center bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-xs">
            <div class="font-arabic text-3xl sm:text-5xl font-bold text-emerald-800 dark:text-emerald-400" dir="rtl">
                بِسْمِ اللّٰهِ الرَّحْمٰنِ الرَّحِيْمِ
            </div>
            <div class="text-xs text-slate-500 dark:text-slate-400 mt-2 font-medium italic">
                Dengan nama Allah Yang Maha Pengasih lagi Maha Penyayang
            </div>
        </div>
    @endif

    <!-- DAFTAR AYAT-AYAT SURAH -->
    <div class="space-y-4">
        @forelse($surah['verses'] as $verse)
            <div id="ayah-{{ $verse['number'] }}" 
                 class="p-5 sm:p-6 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs space-y-4 transition-all duration-200 hover:border-emerald-500/40 relative"
                 :class="{ 'ring-2 ring-emerald-500 bg-emerald-50/20 dark:bg-emerald-950/20': currentAyahPlaying === {{ $verse['number'] }} }">

                <!-- Header Ayat: Nomor Ayat & Tombol Aksi -->
                <div class="flex items-center justify-between gap-3 pb-3 border-b border-slate-100 dark:border-slate-800">
                    <div class="flex items-center gap-2">
                        <!-- Nomor Ayat Badge -->
                        <span class="w-8 h-8 rounded-xl bg-emerald-500/10 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 border border-emerald-500/30 font-bold text-xs flex items-center justify-center">
                            {{ $verse['number'] }}
                        </span>
                        <span class="text-[11px] text-slate-400 font-bold uppercase tracking-wider flex items-center gap-1">
                            <span>Ayat {{ $verse['number'] }}</span>
                            <span class="font-arabic text-emerald-600 dark:text-emerald-400 font-bold text-xs leading-none">({{ $verse['number_arabic'] ?? App\Services\QuranDataService::toArabicDigits($verse['number']) }})</span>
                        </span>
                    </div>

                    <!-- Tombol Aksi Ayat: Audio, Bookmark, Salin, Tafsir -->
                    <div class="flex items-center gap-1">
                        @if(!empty($verse['audio']))
                            <button type="button" 
                                    @click="playAyahAudio('{{ $verse['audio'] }}', {{ $verse['number'] }})" 
                                    class="p-2 rounded-xl text-xs font-bold transition flex items-center gap-1 cursor-pointer"
                                    :class="currentAyahPlaying === {{ $verse['number'] }} ? 'bg-amber-500 text-slate-950' : 'bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300'"
                                    title="Dengarkan Audio Ayat">
                                <span x-text="currentAyahPlaying === {{ $verse['number'] }} ? '⏸' : '▶️'"></span>
                            </button>
                        @endif

                        <!-- Bookmark Button -->
                        <button type="button" 
                                @click="saveBookmark({{ $surah['number'] }}, '{{ addslashes($surah['name']) }}', {{ $verse['number'] }})" 
                                class="p-2 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 transition text-xs cursor-pointer"
                                title="Tandai Terakhir Dibaca">
                            <span>🔖</span>
                        </button>

                        <!-- Tandai Progres Tadarus -->
                        <button type="button"
                                @click="markAyahProgress({{ $verse['number'] }})"
                                class="px-2 py-1.5 rounded-xl text-[11px] font-bold transition cursor-pointer"
                                :class="tadarusEndAyah >= {{ $verse['number'] }} && tadarusStartAyah <= {{ $verse['number'] }} ? 'bg-emerald-600 text-white shadow-xs' : 'bg-slate-100 hover:bg-emerald-100 dark:bg-slate-800 dark:hover:bg-emerald-900/50 text-slate-700 dark:text-slate-300'"
                                title="Tandai sudah membaca sampai ayat ini">
                            <span>✓ Tandai</span>
                        </button>

                        <!-- Copy Button -->
                        <button type="button" 
                                @click="copyAyahText('{{ addslashes($verse['arabic']) }}', '{{ addslashes($verse['latin']) }}', '{{ addslashes($verse['translation']) }}', {{ $verse['number'] }})" 
                                class="p-2 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 transition text-xs cursor-pointer"
                                title="Salin Teks Ayat">
                            <span>📋</span>
                        </button>

                        <!-- Tafsir Button -->
                        @if(isset($tafsir[$verse['number']]))
                            <button type="button" 
                                    @click="toggleTafsir({{ $verse['number'] }})" 
                                    class="px-2.5 py-1.5 rounded-xl bg-teal-500/10 hover:bg-teal-500/20 text-teal-700 dark:text-teal-300 border border-teal-500/20 transition text-[11px] font-bold cursor-pointer"
                                    title="Baca Tafsir Kemenag">
                                <span>💡 Tafsir</span>
                            </button>
                        @endif
                    </div>
                </div>

                <!-- Teks Arab Ayat (Kemenag Utsmani) -->
                <div class="py-2.5 text-right leading-loose" dir="rtl">
                    <span class="font-arabic font-normal text-slate-900 dark:text-emerald-100 tracking-wide inline" :class="fontSize">
                        {{ $verse['arabic'] }}
                    </span>
                    <!-- Simbol Ornamen Akhir Ayat (Rosette Tradisional Mushaf dengan Angka Arab) -->
                    <span class="ayah-marker text-amber-600 dark:text-amber-400 select-none align-middle" :class="fontSize" title="Ayat {{ $verse['number'] }} ({{ $verse['number_arabic'] ?? App\Services\QuranDataService::toArabicDigits($verse['number']) }})">
                        <svg viewBox="0 0 44 44" fill="none" class="w-full h-full drop-shadow-2xs">
                            <circle cx="22" cy="22" r="19" stroke="currentColor" stroke-width="1.1" stroke-dasharray="2 2" class="opacity-40" />
                            <path d="M22,3 L27.4,9.1 L35.4,8.6 L34.9,16.6 L41,22 L34.9,27.4 L35.4,35.4 L27.4,34.9 L22,41 L16.6,34.9 L8.6,35.4 L9.1,27.4 L3,22 L9.1,16.6 L8.6,8.6 L16.6,9.1 Z" 
                                  stroke="currentColor" stroke-width="1.3" fill="currentColor" fill-opacity="0.08" />
                            <circle cx="22" cy="22" r="12.5" stroke="currentColor" stroke-width="1.4" />
                            <circle cx="22" cy="22" r="10.8" stroke="currentColor" stroke-width="0.6" class="opacity-40" />
                            <circle cx="22" cy="4.5" r="1.1" fill="currentColor" />
                            <circle cx="40.5" cy="22" r="1.1" fill="currentColor" />
                            <circle cx="22" cy="39.5" r="1.1" fill="currentColor" />
                            <circle cx="3.5" cy="22" r="1.1" fill="currentColor" />
                        </svg>
                        <span class="ayah-num digits-{{ strlen((string)$verse['number']) }} text-amber-700 dark:text-amber-300">
                            {{ $verse['number_arabic'] ?? App\Services\QuranDataService::toArabicDigits($verse['number']) }}
                        </span>
                    </span>
                </div>

                <!-- Transliterasi Latin (Cara Membaca) -->
                <div x-show="showLatin" x-transition class="text-xs sm:text-sm text-teal-600 dark:text-teal-300 font-medium italic leading-relaxed pt-1">
                    {{ $verse['latin'] }}
                </div>

                <!-- Terjemahan Bahasa Indonesia -->
                <div x-show="showTranslation" x-transition class="text-xs sm:text-sm text-slate-700 dark:text-slate-300 leading-relaxed pt-1">
                    <span class="font-bold text-slate-400 text-xs mr-1">Artinya:</span>
                    {{ $verse['translation'] }}
                </div>

                <!-- Box Tafsir Ringkas Kemenag (Jika Diklik) -->
                @if(isset($tafsir[$verse['number']]))
                    <div x-show="openTafsir === {{ $verse['number'] }}" x-transition class="p-4 rounded-2xl bg-teal-50/50 dark:bg-teal-950/30 border border-teal-200 dark:border-teal-800 text-xs text-slate-700 dark:text-teal-100 leading-relaxed space-y-1">
                        <div class="font-bold text-teal-700 dark:text-teal-300 flex items-center justify-between">
                            <span>Tafsir Ringkas Kemenag RI (Ayat {{ $verse['number'] }}):</span>
                            <button type="button" @click="openTafsir = null" class="text-slate-400 hover:text-slate-600 cursor-pointer">✕</button>
                        </div>
                        <p class="pt-1 text-slate-600 dark:text-slate-300">
                            {{ $tafsir[$verse['number']] }}
                        </p>
                    </div>
                @endif
            </div>
        @empty
            <div class="py-12 text-center text-slate-400 bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800">
                <div class="text-3xl mb-2">📖</div>
                <div class="text-sm font-bold">Sedang memuat data ayat...</div>
                <p class="text-xs text-slate-500 mt-1">Pastikan koneksi internet aktif untuk sinkronisasi pertama kali.</p>
            </div>
        @endforelse
    </div>

    <!-- BOTTOM BAR: NAVIGASI KE SURAT LAIN & TOP -->
    <div class="flex items-center justify-between gap-3 p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
        <div>
            @if(!empty($surah['prev_surah']))
                <a href="{{ route('quran.show', $surah['prev_surah']['number']) }}" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 font-bold text-xs transition flex items-center gap-2">
                    <span>⬅</span>
                    <span>Surat Sebelumnya ({{ $surah['prev_surah']['name'] }})</span>
                </a>
            @else
                <a href="{{ route('quran.index') }}" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-bold text-xs transition">
                    ⬅ Kembali ke Index
                </a>
            @endif
        </div>

        <button type="button" @click="window.scrollTo({ top: 0, behavior: 'smooth' })" class="p-2.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-950/60 dark:hover:bg-emerald-900/60 text-emerald-600 dark:text-emerald-400 font-bold text-xs transition flex items-center gap-1 cursor-pointer">
            <span>⬆</span>
            <span class="hidden sm:inline">Ke Atas</span>
        </button>

        <div>
            @if(!empty($surah['next_surah']))
                <a href="{{ route('quran.show', $surah['next_surah']['number']) }}" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs transition flex items-center gap-2 shadow-xs">
                    <span>Surat Selanjutnya ({{ $surah['next_surah']['name'] }})</span>
                    <span>➡</span>
                </a>
            @else
                <a href="{{ route('quran.index') }}" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs transition">
                    Tuntas (Ke Index) ➔
                </a>
            @endif
        </div>
    </div>

    <!-- MODAL VERIFIKASI TADARUS MULTI-LAPIS -->
    <div x-show="tadarusModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/75 backdrop-blur-xs">
        <div @click.away="tadarusModalOpen = false" class="w-full max-w-xl rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden">
            <div class="p-5 sm:p-6 bg-gradient-to-r from-emerald-900 to-teal-950 text-white flex items-center justify-between gap-3">
                <div>
                    <div class="text-[10px] font-black uppercase tracking-widest text-emerald-300">Verifikasi Anti-Palsu Tadarus</div>
                    <h3 class="text-base sm:text-lg font-black">Konfirmasi Bacaan Surat {{ $surah['name'] }}</h3>
                </div>
                <button type="button" @click="tadarusModalOpen = false" class="px-2.5 py-1 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-bold cursor-pointer">✕</button>
            </div>

            <div class="p-5 sm:p-6 space-y-4 max-h-[80vh] overflow-y-auto">
                <!-- Ringkasan Telemetri -->
                <div class="grid grid-cols-3 gap-2.5 text-center">
                    <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700">
                        <div class="text-[10px] font-bold uppercase text-slate-400">Rentang Baca</div>
                        <div class="text-sm font-black text-slate-900 dark:text-white mt-0.5" x-text="'Ayat ' + tadarusStartAyah + '–' + tadarusEndAyah"></div>
                    </div>
                    <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700">
                        <div class="text-[10px] font-bold uppercase text-slate-400">Durasi Fokus</div>
                        <div class="text-sm font-black text-emerald-600 dark:text-emerald-400 mt-0.5" x-text="formatTime(tadarusActiveSeconds)"></div>
                    </div>
                    <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700">
                        <div class="text-[10px] font-bold uppercase text-slate-400">Min. Wajar</div>
                        <div class="text-sm font-black text-amber-600 dark:text-amber-400 mt-0.5" x-text="formatTime(tadarusMinExpected)"></div>
                    </div>
                </div>

                <!-- Peringatan jujur bila membaca terlalu cepat -->
                <template x-if="!tadarusResult && tadarusActiveSeconds < Math.ceil(tadarusMinExpected * 0.75)">
                    <div class="p-3 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-800 text-xs text-amber-800 dark:text-amber-300">
                        ⏱ <strong>Perhatian:</strong> Durasi aktif di layar (<span x-text="tadarusActiveSeconds"></span> dtk) masih di bawah estimasi wajar minimal (<span x-text="Math.ceil(tadarusMinExpected * 0.75)"></span> dtk) untuk rentang ayat ini. Anda tetap dapat mengirim, tetapi status otomatis dicatat sebagai <strong>Perlu Tinjauan Pimpinan</strong> hingga selesai membaca dengan tartil.
                    </div>
                </template>

                <!-- Soal Checkpoint Ayat -->
                <template x-if="!tadarusResult && tadarusChallenge">
                    <div class="space-y-3">
                        <div x-show="tadarusChallenge.arabic_preview" class="p-4 rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-right font-arabic text-2xl leading-loose text-slate-900 dark:text-emerald-100" dir="rtl" x-text="tadarusChallenge.arabic_preview"></div>

                        <div class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100" x-text="tadarusChallenge.question"></div>

                        <div class="space-y-2">
                            <template x-for="opt in tadarusChallenge.options" :key="opt.key">
                                <label class="flex items-start gap-2.5 p-3 rounded-2xl border cursor-pointer transition text-xs"
                                       :class="tadarusSelectedOption === opt.key ? 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-500 text-emerald-900 dark:text-emerald-200 font-bold' : 'bg-slate-50 dark:bg-slate-800/60 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 hover:border-emerald-400'">
                                    <input type="radio" name="tadarus_checkpoint_opt" :value="opt.key" x-model="tadarusSelectedOption" class="mt-0.5 text-emerald-600 focus:ring-0">
                                    <span x-text="opt.label"></span>
                                </label>
                            </template>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-600 dark:text-slate-400 mb-1">Catatan Hikmah / Refleksi Singkat (Opsional):</label>
                            <textarea x-model="tadarusReflection" rows="2" placeholder="Tuliskan satu pelajaran atau doa dari ayat yang baru dibaca..."
                                      class="w-full px-3.5 py-2 text-xs rounded-2xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-white outline-none focus:border-emerald-500"></textarea>
                        </div>

                        <div x-show="tadarusError" class="p-3 rounded-xl bg-rose-50 dark:bg-rose-950/50 border border-rose-300 dark:border-rose-800 text-xs text-rose-700 dark:text-rose-300 font-semibold" x-text="tadarusError"></div>

                        <div class="flex items-center justify-end gap-2 pt-2">
                            <button type="button" @click="tadarusModalOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-xs font-bold cursor-pointer">
                                Lanjut Baca Dulu
                            </button>
                            <button type="button"
                                    @click="submitTadarusComplete()"
                                    :disabled="tadarusSubmitting || !tadarusSelectedOption"
                                    class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-extrabold shadow-md transition cursor-pointer disabled:opacity-50">
                                <span x-text="tadarusSubmitting ? 'Memverifikasi...' : 'Kirim & Simpan Laporan Tadarus'"></span>
                            </button>
                        </div>
                    </div>
                </template>

                <!-- Hasil Verifikasi Server -->
                <template x-if="tadarusResult">
                    <div class="space-y-4">
                        <div class="p-4 rounded-2xl border text-xs space-y-2"
                             :class="tadarusResult.log.verification_status === 'verified' ? 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-400 text-emerald-900 dark:text-emerald-200' : 'bg-amber-50 dark:bg-amber-950/40 border-amber-400 text-amber-900 dark:text-amber-200'">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-black text-sm" x-text="tadarusResult.log.verification_status === 'verified' ? '✅ TERVERIFIKASI SISTEM' : '⚠️ PERLU VERIFIKASI MANUAL / ANOMALI'"></span>
                                <span class="px-2.5 py-0.5 rounded-full font-black text-[11px] bg-white/70 dark:bg-slate-900/70" x-text="'Skor Keabsahan: ' + tadarusResult.log.validity_score + '%'"></span>
                            </div>
                            <p class="leading-relaxed" x-text="tadarusResult.summary"></p>
                        </div>

                        <div class="flex items-center justify-end gap-2">
                            <button type="button" @click="tadarusModalOpen = false" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-bold cursor-pointer">
                                Tutup
                            </button>
                            <a href="{{ route('quran.tadarus.index') }}" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-extrabold">
                                Lihat Dashboard Tadarus Saya ➔
                            </a>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>

<script>
    function quranReaderApp() {
        return {
            fontSize: 'text-3xl',
            showLatin: true,
            showTranslation: true,
            showDescription: false,
            openTafsir: null,
            currentAyahPlaying: null,
            activeAyahAudio: null,

            // Full Surah Audio State
            fullAudioElement: null,
            isFullAudioPlaying: false,
            audioCurrentFormatted: '00:00',
            audioDurationFormatted: '--:--',
            audioProgressPercent: 0,

            // Sesi Tadarus Terverifikasi State
            tadarusLogId: {{ $activeTadarusLog?->id ?? 'null' }},
            tadarusStartAyah: {{ $activeTadarusLog?->ayah_start ?? 1 }},
            tadarusEndAyah: {{ min((int) $surah['ayah_count'], max(1, (int) ($activeTadarusLog?->max_scrolled_ayah ?? $surah['ayah_count']))) }},
            tadarusMaxScrolledAyah: {{ max(1, (int) ($activeTadarusLog?->max_scrolled_ayah ?? 1)) }},
            tadarusActiveSeconds: {{ (int) ($activeTadarusLog?->active_seconds ?? 0) }},
            tadarusAudioSeconds: {{ (int) ($activeTadarusLog?->audio_seconds ?? 0) }},
            tadarusUnsentActiveDelta: 0,
            tadarusUnsentAudioDelta: 0,
            tadarusPaused: false,
            tadarusCompleted: false,
            tadarusModalOpen: false,
            tadarusLoadingCheckpoint: false,
            tadarusSubmitting: false,
            tadarusChallenge: null,
            tadarusMinExpected: 4,
            tadarusSelectedOption: '',
            tadarusReflection: '',
            tadarusError: '',
            tadarusResult: null,
            tadarusTimerHandle: null,
            tadarusHeartbeatHandle: null,

            init() {
                if (window.location.hash) {
                    setTimeout(() => {
                        const target = document.querySelector(window.location.hash);
                        if (target) {
                            target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            target.classList.add('ayah-highlight');
                        }
                    }, 400);
                }

                @if(!empty($surah['audio_full']))
                    this.fullAudioElement = new Audio('{{ $surah['audio_full'] }}');
                    this.fullAudioElement.addEventListener('timeupdate', () => {
                        if (!this.fullAudioElement) return;
                        const cur = this.fullAudioElement.currentTime;
                        const dur = this.fullAudioElement.duration || 1;
                        this.audioCurrentFormatted = this.formatTime(cur);
                        this.audioDurationFormatted = this.formatTime(dur);
                        this.audioProgressPercent = (cur / dur) * 100;
                    });
                    this.fullAudioElement.addEventListener('ended', () => {
                        this.isFullAudioPlaying = false;
                        this.audioProgressPercent = 0;
                    });
                @endif

                this.initTadarusTracking();
            },

            async initTadarusTracking() {
                if (!this.tadarusLogId) {
                    try {
                        const res = await fetch('{{ route('quran.tadarus.start') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({
                                surah_number: {{ (int) $surah['number'] }},
                                ayah_start: this.tadarusStartAyah
                            })
                        });
                        const data = await res.json();
                        if (data.success && data.log) {
                            this.tadarusLogId = data.log.id;
                            this.tadarusActiveSeconds = data.log.active_seconds || this.tadarusActiveSeconds;
                            this.tadarusAudioSeconds = data.log.audio_seconds || this.tadarusAudioSeconds;
                            this.tadarusMaxScrolledAyah = Math.max(this.tadarusMaxScrolledAyah, data.log.max_scrolled_ayah || 1);
                        }
                    } catch (e) {
                        console.warn('Gagal memulai pelacakan tadarus:', e);
                    }
                }

                // Deteksi tab terlihat / tersembunyi (anti-tinggal-tidur / anti-tab-background)
                document.addEventListener('visibilitychange', () => {
                    this.tadarusPaused = document.visibilityState !== 'visible';
                });

                // Observer ayat di viewport untuk memantau jangkauan baca nyata
                if ('IntersectionObserver' in window) {
                    const observer = new IntersectionObserver((entries) => {
                        entries.forEach((entry) => {
                            if (entry.isIntersecting && entry.target.id && entry.target.id.startsWith('ayah-')) {
                                const num = parseInt(entry.target.id.replace('ayah-', ''), 10);
                                if (!isNaN(num) && num > this.tadarusMaxScrolledAyah) {
                                    this.tadarusMaxScrolledAyah = num;
                                }
                            }
                        });
                    }, { threshold: 0.35 });

                    document.querySelectorAll('[id^="ayah-"]').forEach((el) => observer.observe(el));
                }

                // Timer 1 detik hanya berjalan ketika tab aktif di depan layar & belum selesai
                this.tadarusTimerHandle = setInterval(() => {
                    if (this.tadarusCompleted) return;
                    const visible = document.visibilityState === 'visible';
                    this.tadarusPaused = !visible;
                    if (visible) {
                        this.tadarusActiveSeconds += 1;
                        this.tadarusUnsentActiveDelta += 1;
                        if (this.isFullAudioPlaying || this.currentAyahPlaying !== null) {
                            this.tadarusAudioSeconds += 1;
                            this.tadarusUnsentAudioDelta += 1;
                        }
                    }
                }, 1000);

                // Heartbeat setiap 15 detik ke server
                this.tadarusHeartbeatHandle = setInterval(() => {
                    this.flushTadarusHeartbeat();
                }, 15000);
            },

            async flushTadarusHeartbeat() {
                if (!this.tadarusLogId || this.tadarusCompleted) return;
                if (this.tadarusUnsentActiveDelta <= 0 && this.tadarusUnsentAudioDelta <= 0) return;

                const deltaActive = Math.min(60, this.tadarusUnsentActiveDelta);
                const deltaAudio = Math.min(60, this.tadarusUnsentAudioDelta);
                this.tadarusUnsentActiveDelta = Math.max(0, this.tadarusUnsentActiveDelta - deltaActive);
                this.tadarusUnsentAudioDelta = Math.max(0, this.tadarusUnsentAudioDelta - deltaAudio);

                try {
                    const url = '{{ url('/quran/tadarus') }}/' + this.tadarusLogId + '/heartbeat';
                    await fetch(url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({
                            active_delta_seconds: deltaActive,
                            audio_delta_seconds: deltaAudio,
                            max_scrolled_ayah: this.tadarusMaxScrolledAyah
                        })
                    });
                } catch (e) {
                    // Kembalikan delta jika gagal sementara
                    this.tadarusUnsentActiveDelta += deltaActive;
                }
            },

            markAyahProgress(ayahNum) {
                if (ayahNum < this.tadarusStartAyah) {
                    this.tadarusStartAyah = ayahNum;
                }
                this.tadarusEndAyah = ayahNum;
                if (ayahNum > this.tadarusMaxScrolledAyah) {
                    this.tadarusMaxScrolledAyah = ayahNum;
                }
                this.flushTadarusHeartbeat();
            },

            async openTadarusVerificationModal() {
                this.tadarusError = '';
                this.tadarusResult = null;
                this.tadarusSelectedOption = '';

                if (!this.tadarusLogId) {
                    await this.initTadarusTracking();
                }
                if (!this.tadarusLogId) {
                    alert('Gagal menghubungkan sesi tadarus ke server. Silakan muat ulang halaman.');
                    return;
                }

                this.tadarusEndAyah = Math.max(this.tadarusStartAyah, Math.min({{ (int) $surah['ayah_count'] }}, this.tadarusEndAyah || this.tadarusMaxScrolledAyah));
                this.tadarusLoadingCheckpoint = true;
                await this.flushTadarusHeartbeat();

                try {
                    const url = '{{ url('/quran/tadarus') }}/' + this.tadarusLogId + '/checkpoint?ayah_start=' + this.tadarusStartAyah + '&ayah_end=' + this.tadarusEndAyah;
                    const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    if (data.success && data.challenge) {
                        this.tadarusChallenge = data.challenge;
                        this.tadarusMinExpected = data.min_expected_seconds || 4;
                        this.tadarusModalOpen = true;
                    } else {
                        alert('Tidak dapat memuat soal verifikasi ayat.');
                    }
                } catch (e) {
                    alert('Koneksi bermasalah saat memuat uji verifikasi.');
                } finally {
                    this.tadarusLoadingCheckpoint = false;
                }
            },

            async submitTadarusComplete() {
                if (!this.tadarusLogId || !this.tadarusChallenge || !this.tadarusSelectedOption) return;
                this.tadarusSubmitting = true;
                this.tadarusError = '';

                try {
                    const url = '{{ url('/quran/tadarus') }}/' + this.tadarusLogId + '/complete';
                    const res = await fetch(url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({
                            ayah_start: this.tadarusStartAyah,
                            ayah_end: this.tadarusEndAyah,
                            active_seconds: this.tadarusActiveSeconds,
                            audio_seconds: this.tadarusAudioSeconds,
                            max_scrolled_ayah: this.tadarusMaxScrolledAyah,
                            checkpoint_token: this.tadarusChallenge.token,
                            selected_option_key: this.tadarusSelectedOption,
                            reflection_note: this.tadarusReflection
                        })
                    });
                    const data = await res.json();
                    if (res.ok && data.success) {
                        this.tadarusCompleted = true;
                        this.tadarusResult = data;
                    } else {
                        this.tadarusError = data.message || 'Gagal memverifikasi sesi tadarus.';
                    }
                } catch (e) {
                    this.tadarusError = 'Terjadi kesalahan koneksi saat menyimpan verifikasi tadarus.';
                } finally {
                    this.tadarusSubmitting = false;
                }
            },

            formatTime(seconds) {
                if (isNaN(seconds)) return '00:00';
                const m = Math.floor(seconds / 60);
                const s = Math.floor(seconds % 60);
                return String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
            },

            toggleFullSurahAudio() {
                if (!this.fullAudioElement) return;
                this.stopAyahAudio();

                if (this.isFullAudioPlaying) {
                    this.fullAudioElement.pause();
                    this.isFullAudioPlaying = false;
                } else {
                    this.fullAudioElement.play().catch(e => console.warn('Audio play failed:', e));
                    this.isFullAudioPlaying = true;
                }
            },

            seekFullAudio(e) {
                if (!this.fullAudioElement || !this.fullAudioElement.duration) return;
                const rect = e.currentTarget.getBoundingClientRect();
                const pos = (e.clientX - rect.left) / rect.width;
                this.fullAudioElement.currentTime = pos * this.fullAudioElement.duration;
            },

            playAyahAudio(url, ayahNum) {
                if (this.fullAudioElement && this.isFullAudioPlaying) {
                    this.fullAudioElement.pause();
                    this.isFullAudioPlaying = false;
                }

                if (this.activeAyahAudio) {
                    this.activeAyahAudio.pause();
                    if (this.currentAyahPlaying === ayahNum) {
                        this.currentAyahPlaying = null;
                        this.activeAyahAudio = null;
                        return;
                    }
                }

                this.activeAyahAudio = new Audio(url);
                this.currentAyahPlaying = ayahNum;
                this.activeAyahAudio.play().catch(e => console.warn('Ayah audio play error:', e));

                this.activeAyahAudio.onended = () => {
                    this.currentAyahPlaying = null;
                    this.activeAyahAudio = null;
                };
            },

            stopAyahAudio() {
                if (this.activeAyahAudio) {
                    this.activeAyahAudio.pause();
                    this.activeAyahAudio = null;
                    this.currentAyahPlaying = null;
                }
            },

            scrollToAyah(num) {
                if (!num) return;
                const el = document.getElementById('ayah-' + num);
                if (el) {
                    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    el.classList.add('ayah-highlight');
                    setTimeout(() => el.classList.remove('ayah-highlight'), 2500);
                }
            },

            saveBookmark(surahNum, surahName, ayahNum) {
                const now = new Date();
                const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                const timeStr = `${days[now.getDay()]}, ${now.getDate()} ${months[now.getMonth()]} ${now.getFullYear()} pukul ${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`;

                const data = {
                    surahNumber: surahNum,
                    surahName: surahName,
                    ayahNumber: ayahNum,
                    savedAt: timeStr
                };

                try {
                    localStorage.setItem('sissma1le_quran_last_read', JSON.stringify(data));
                    alert(`✅ Berhasil Menandai Bookmark!\n\nSurat: ${surahName}\nAyat: ${ayahNum}\n\nAnda dapat melanjutkan membaca kapan saja dari halaman utama Al-Qur'an Digital.`);
                } catch (e) {
                    alert('Gagal menyimpan bookmark ke penyimpanan browser.');
                }
            },

            toArabicDigits(num) {
                const eastern = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
                return String(num).replace(/[0-9]/g, d => eastern[parseInt(d, 10)]);
            },

            copyAyahText(arabic, latin, trans, num) {
                const arNum = this.toArabicDigits(num);
                const text = `Surat {{ $surah['name'] }} Ayat ${num} (${arNum})\n\n${arabic} ۝${arNum}\n\nLatin: ${latin}\n\nArtinya:\n"${trans}"\n\n(Al-Qur'an Digital SMAN 1 Lengkong)`;
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(text).then(() => {
                        alert('📋 Teks Ayat ' + num + ' (' + arNum + ') berhasil disalin ke clipboard!');
                    }).catch(() => {
                        this.fallbackCopy(text);
                    });
                } else {
                    this.fallbackCopy(text);
                }
            },

            fallbackCopy(text) {
                const ta = document.createElement('textarea');
                ta.value = text;
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
                alert('📋 Teks ayat berhasil disalin!');
            },

            toggleTafsir(ayahNum) {
                if (this.openTafsir === ayahNum) {
                    this.openTafsir = null;
                } else {
                    this.openTafsir = ayahNum;
                }
            }
        };
    }
</script>
@endsection

