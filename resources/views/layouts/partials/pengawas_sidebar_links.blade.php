@php
    $desktopMode = $isDesktop ?? true;
    $labelClass = $desktopMode ? 'sidebar-label' : '';
    $headingClass = ($desktopMode ? 'sidebar-heading ' : '') . 'text-[10.5px] font-bold text-slate-400 uppercase tracking-wider px-3 pt-3 pb-1';
    $navLinks = [
        [
            'section' => '1. Kesiswaan & Laporan',
            'items' => [
                [
                    'label' => 'Monitoring Kesiswaan',
                    'route' => 'pengawas.kesiswaan',
                    'active' => request()->routeIs('pengawas.kesiswaan'),
                    'icon' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z',
                    'color' => 'text-indigo-400',
                    'blank' => false,
                ],
                [
                    'label' => 'Rekap Laporan Sekolah',
                    'route' => 'reports.index',
                    'active' => request()->routeIs('reports.index') || request()->routeIs('reports.student.*'),
                    'icon' => 'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
                    'color' => 'text-sky-400',
                    'blank' => false,
                ],
                [
                    'label' => 'Laporan Gabungan Cetak',
                    'route' => 'reports.print.combined',
                    'active' => request()->routeIs('reports.print.combined'),
                    'icon' => 'M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z',
                    'color' => 'text-indigo-300',
                    'blank' => false,
                ],
                [
                    'label' => 'Laporan Kehadiran',
                    'route' => 'reports.print.attendance',
                    'active' => request()->routeIs('reports.print.attendance'),
                    'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
                    'color' => 'text-emerald-400',
                    'blank' => false,
                ],
                [
                    'label' => 'Disiplin & Tatib Sekolah',
                    'route' => 'discipline.report',
                    'active' => request()->routeIs('discipline.*'),
                    'icon' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
                    'color' => 'text-amber-400',
                    'blank' => false,
                ],
                [
                    'label' => 'Perkembangan 7 KAIH',
                    'route' => 'reports.print.habits',
                    'active' => request()->routeIs('reports.print.habits'),
                    'icon' => 'M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z',
                    'color' => 'text-rose-400',
                    'blank' => false,
                ],
                [
                    'label' => 'Monitor E-Voting Sekolah',
                    'route' => 'elections.index',
                    'active' => request()->routeIs('elections.*'),
                    'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
                    'color' => 'text-teal-400',
                    'blank' => false,
                ],
            ],
        ],
        [
            'section' => '2. Kurikulum (Jadwal, Ujian, LMS, Rapor)',
            'items' => [
                [
                    'label' => 'Monitoring Jadwal KBM',
                    'route' => 'curriculum_schedules.index',
                    'active' => request()->routeIs('curriculum_schedules.*'),
                    'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
                    'color' => 'text-indigo-400',
                    'blank' => false,
                ],
                [
                    'label' => 'Monitoring Ujian (CBT)',
                    'route' => 'pengawas.kurikulum.ujian',
                    'active' => request()->routeIs('pengawas.kurikulum.ujian'),
                    'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01',
                    'color' => 'text-purple-400',
                    'blank' => false,
                ],
                [
                    'label' => 'Monitoring LMS & Mengajar',
                    'route' => 'pengawas.kurikulum.lms',
                    'active' => request()->routeIs('pengawas.kurikulum.lms'),
                    'icon' => 'M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z',
                    'color' => 'text-sky-400',
                    'blank' => false,
                ],
                [
                    'label' => 'Monitoring Rapor Kurnas',
                    'route' => 'pengawas.kurikulum.rapor',
                    'active' => request()->routeIs('pengawas.kurikulum.rapor'),
                    'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
                    'color' => 'text-violet-400',
                    'blank' => false,
                ],
            ],
        ],
        [
            'section' => "3. BK, Pustaka & Tadarus Qur'an",
            'items' => [
                [
                    'label' => 'Bimbingan Konseling (BK)',
                    'route' => 'pengawas.bk',
                    'active' => request()->routeIs('pengawas.bk'),
                    'icon' => 'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z',
                    'color' => 'text-fuchsia-400',
                    'blank' => false,
                ],
                [
                    'label' => 'Monitoring Perpustakaan',
                    'route' => 'pengawas.perpustakaan',
                    'active' => request()->routeIs('pengawas.perpustakaan'),
                    'icon' => 'M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z',
                    'color' => 'text-cyan-400',
                    'blank' => false,
                ],
                [
                    'label' => 'Pengunjung Perpustakaan',
                    'route' => 'library.reports.visitors',
                    'active' => request()->routeIs('library.reports.visitors*'),
                    'icon' => 'M16 8v8m-4-5v5m-4-2v2m-2 4h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z',
                    'color' => 'text-cyan-300',
                    'blank' => false,
                ],
                [
                    'label' => 'Inventaris & Buku Pustaka',
                    'route' => 'library.reports.index',
                    'active' => request()->routeIs('library.reports.index') || request()->routeIs('library.reports.loans*'),
                    'icon' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253',
                    'color' => 'text-yellow-400',
                    'blank' => false,
                ],
                [
                    'label' => "Monitoring Tadarus Al-Qur'an",
                    'route' => 'pengawas.tadarus',
                    'active' => request()->routeIs('pengawas.tadarus'),
                    'icon' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253',
                    'color' => 'text-emerald-400',
                    'blank' => false,
                ],
                [
                    'label' => "Laporan Tadarus Al-Qur'an",
                    'route' => 'quran.tadarus.report',
                    'active' => request()->routeIs('quran.tadarus.report*'),
                    'icon' => 'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
                    'color' => 'text-emerald-300',
                    'blank' => false,
                ],
                [
                    'label' => 'Ranking Tadarus Sekolah',
                    'route' => 'quran.tadarus.ranking',
                    'active' => request()->routeIs('quran.tadarus.ranking'),
                    'icon' => 'M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z',
                    'color' => 'text-amber-300',
                    'blank' => false,
                ],
                [
                    'label' => 'Laporan Tahfidz Juz 30',
                    'route' => 'tahfidz.report',
                    'active' => request()->routeIs('tahfidz.*'),
                    'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
                    'color' => 'text-teal-300',
                    'blank' => false,
                ],
            ],
        ],
        [
            'section' => '4. Administrasi Ketatausahaan',
            'items' => [
                [
                    'label' => 'Adm. Ketatausahaan (TU)',
                    'route' => 'pengawas.tu',
                    'active' => request()->routeIs('pengawas.tu'),
                    'icon' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
                    'color' => 'text-orange-400',
                    'blank' => false,
                ],
            ],
        ],
    ];
@endphp

<div class="{{ $labelClass }} mx-1 my-2 px-3 py-2 rounded-xl bg-sky-500/10 border border-sky-500/30 text-[11px] text-sky-300 font-semibold leading-snug">
    🛡️ Mode Supervisi Eksternal (Read-Only)
</div>

@foreach($navLinks as $group)
    <div class="{{ $headingClass }}">{{ $group['section'] }}</div>
    @foreach($group['items'] as $item)
        <a href="{{ route($item['route']) }}"
           @if($desktopMode) data-tooltip="{{ $item['label'] }}" @endif
           @if($item['blank']) target="_blank" @endif
           class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13px] font-semibold leading-snug transition {{ $item['active'] ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800/70 hover:text-white' }}">
            <svg class="w-4.5 h-4.5 shrink-0 {{ $item['active'] ? 'text-white' : $item['color'] }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $item['icon'] }}"/>
            </svg>
            <span class="{{ $labelClass }} truncate">{{ $item['label'] }}</span>
        </a>
    @endforeach
@endforeach
