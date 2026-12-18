@php
    $desktopMode = $isDesktop ?? true;
    $labelClass = $desktopMode ? 'sidebar-label' : '';
    $headingClass = ($desktopMode ? 'sidebar-heading ' : '') . 'text-[10px] font-extrabold text-slate-400 uppercase tracking-wider px-3 pt-3 pb-1';
    $navStudent = $navUser?->student;
    $navExtras = $navStudent ? $navStudent->extracurriculars()->where('is_active', true)->get() : collect();
    $primaryExtraItem = $navExtras->first(fn ($ex): bool => $navUser && $navUser->isExtracurricularSecretary($ex->id)) ?? $navExtras->first();
    $isExtraSec = $primaryExtraItem && $navUser && $navUser->isExtracurricularSecretary($primaryExtraItem->id);
@endphp

{{-- 1. BELAJAR & UJIAN --}}
<div class="{{ $headingClass }}">Belajar &amp; Ujian</div>

<a href="{{ route('curriculum_schedules.index') }}" @if($desktopMode) data-tooltip="Jadwal KBM Kelas" @endif class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13px] font-semibold leading-snug transition {{ request()->routeIs('curriculum_schedules.*') ? 'bg-indigo-600 text-white shadow-xs shadow-indigo-600/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
    <svg class="w-4.5 h-4.5 shrink-0 text-violet-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
    </svg>
    <span class="{{ $labelClass }}">Jadwal KBM Kelas</span>
</a>

<a href="{{ route('lms.index') }}" @if($desktopMode) data-tooltip="Kelas & Tugas (LMS)" @endif class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13px] font-semibold leading-snug transition {{ request()->routeIs('lms.*') ? 'bg-indigo-600 text-white shadow-xs shadow-indigo-600/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
    <svg class="w-4.5 h-4.5 shrink-0 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
    </svg>
    <span class="{{ $labelClass }}">Kelas &amp; Tugas (LMS)</span>
</a>

<a href="{{ route('cbt.index') }}" @if($desktopMode) data-tooltip="Ujian Online (CBT)" @endif class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13px] font-semibold leading-snug transition {{ request()->routeIs('cbt.*') ? 'bg-indigo-600 text-white shadow-xs shadow-indigo-600/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
    <svg class="w-4.5 h-4.5 shrink-0 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
    </svg>
    <span class="{{ $labelClass }} font-bold text-amber-300">Ujian Online (CBT)</span>
</a>

@if(\App\Models\KurnasSetting::isPublishedToStudents())
<a href="{{ route('rapor_kurnas.my_report') }}" @if($desktopMode) data-tooltip="Rapor & Nilai Saya" @endif class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13px] font-semibold leading-snug transition {{ request()->routeIs('rapor_kurnas.*') ? 'bg-indigo-600 text-white shadow-xs shadow-indigo-600/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
    <svg class="w-4.5 h-4.5 shrink-0 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
    </svg>
    <span class="{{ $labelClass }}">Rapor &amp; Nilai Saya</span>
</a>
@endif

{{-- 2. KEHADIRAN & KEGIATAN --}}
<div class="{{ $headingClass }}">Kehadiran &amp; Kegiatan</div>

<a href="{{ route('attendance.index') }}" @if($desktopMode) data-tooltip="Presensi Sekolah" @endif class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13px] font-semibold leading-snug transition {{ request()->routeIs('attendance.*') ? 'bg-indigo-600 text-white shadow-xs shadow-indigo-600/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
    <svg class="w-4.5 h-4.5 shrink-0 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
    </svg>
    <span class="{{ $labelClass }}">Presensi Sekolah</span>
</a>

<a href="{{ route('habits.journal') }}" @if($desktopMode) data-tooltip="7 Kebiasaan Hebat" @endif class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13px] font-semibold leading-snug transition {{ (request()->routeIs('habits.*') || request()->routeIs('ai.*')) ? 'bg-indigo-600 text-white shadow-xs shadow-indigo-600/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
    <svg class="w-4.5 h-4.5 shrink-0 text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
    </svg>
    <span class="{{ $labelClass }}">7 Kebiasaan Hebat</span>
</a>

<a href="{{ route('library.index') }}" @if($desktopMode) data-tooltip="Perpustakaan Digital" @endif class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13px] font-semibold leading-snug transition {{ request()->routeIs('library.*') ? 'bg-indigo-600 text-white shadow-xs shadow-indigo-600/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
    <svg class="w-4.5 h-4.5 shrink-0 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"/>
    </svg>
    <span class="{{ $labelClass }}">Perpustakaan Digital</span>
</a>

@if($primaryExtraItem)
<a href="{{ route('extracurricular.index', ['extra_id' => $primaryExtraItem->id, 'tab' => $isExtraSec ? 'manual' : 'selfie']) }}" @if($desktopMode) data-tooltip="Ekstrakurikuler" @endif class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13px] font-semibold leading-snug transition {{ request()->routeIs('extracurricular.*') ? 'bg-indigo-600 text-white shadow-xs shadow-indigo-600/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
    <svg class="w-4.5 h-4.5 shrink-0 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
    </svg>
    <span class="{{ $labelClass }}">{{ $isExtraSec ? 'Ekskul (Sekretaris)' : 'Ekstrakurikuler' }}</span>
</a>
@endif

{{-- 3. IBADAH & AL-QUR'AN --}}
<div class="{{ $headingClass }}">Ibadah &amp; Al-Qur'an</div>

<a href="{{ route('quran.tadarus.index') }}" @if($desktopMode) data-tooltip="Tadarus Al-Qur'an" @endif class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13px] font-semibold leading-snug transition {{ request()->routeIs('quran.tadarus.*') ? 'bg-emerald-600 text-white shadow-xs shadow-emerald-600/30' : 'text-emerald-200 hover:bg-emerald-900/40 hover:text-white' }}">
    <span class="text-base leading-none shrink-0">🕌</span>
    <span class="{{ $labelClass }} font-bold">Tadarus Al-Qur'an</span>
</a>

<a href="{{ route('tahfidz.index') }}" @if($desktopMode) data-tooltip="Hafalan Qur'an" @endif class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13px] font-semibold leading-snug transition {{ request()->routeIs('tahfidz.*') ? 'bg-indigo-600 text-white shadow-xs shadow-indigo-600/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
    <svg class="w-4.5 h-4.5 shrink-0 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
    </svg>
    <span class="{{ $labelClass }}">Hafalan Qur'an</span>
</a>

<a href="{{ route('quran.index') }}" @if($desktopMode) data-tooltip="Al-Qur'an Digital" @endif class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13px] font-semibold leading-snug transition {{ request()->routeIs('quran.index') || request()->routeIs('quran.show') ? 'bg-emerald-600 text-white shadow-xs shadow-emerald-600/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
    <svg class="w-4.5 h-4.5 shrink-0 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
    </svg>
    <span class="{{ $labelClass }}">Al-Qur'an Digital</span>
</a>

{{-- 4. LAYANAN & ORGANISASI --}}
<div class="{{ $headingClass }}">Layanan &amp; Organisasi</div>

<a href="{{ route('bk.curhat.index') }}" @if($desktopMode) data-tooltip="Konseling BK" @endif class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13px] font-semibold leading-snug transition {{ request()->routeIs('bk.*') ? 'bg-teal-600 text-white shadow-xs shadow-teal-600/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
    <svg class="w-4.5 h-4.5 shrink-0 text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
    </svg>
    <span class="{{ $labelClass }} font-bold text-teal-300">Konseling &amp; Curhat BK</span>
</a>

<a href="{{ route('elections.index') }}" @if($desktopMode) data-tooltip="Pemilihan OSIS & MPK" @endif class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13px] font-semibold leading-snug transition {{ request()->routeIs('elections.*') ? 'bg-indigo-600 text-white shadow-xs shadow-indigo-600/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
    <svg class="w-4.5 h-4.5 shrink-0 text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
    </svg>
    <span class="{{ $labelClass }} font-bold text-teal-300">Pemilihan OSIS &amp; MPK</span>
</a>

@if($canNav('website_content'))
<a href="{{ route('master.website_content') }}" @if($desktopMode) data-tooltip="Kelola Konten Web" @endif class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13px] font-semibold leading-snug transition {{ request()->routeIs('master.website_content*') ? 'bg-indigo-600 text-white shadow-xs shadow-indigo-600/30' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
    <svg class="w-4.5 h-4.5 shrink-0 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/>
    </svg>
    <span class="{{ $labelClass }} font-bold text-sky-300">Kelola Konten Web</span>
</a>
@endif
