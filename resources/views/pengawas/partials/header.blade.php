@php
    $pengawasNav = [
        ['label' => 'Beranda Supervisi', 'route' => 'dashboard', 'active' => request()->routeIs('dashboard')],
        ['label' => 'Kesiswaan', 'route' => 'pengawas.kesiswaan', 'active' => request()->routeIs('pengawas.kesiswaan')],
        ['label' => 'Kurikulum: Ujian CBT', 'route' => 'pengawas.kurikulum.ujian', 'active' => request()->routeIs('pengawas.kurikulum.ujian')],
        ['label' => 'Kurikulum: LMS', 'route' => 'pengawas.kurikulum.lms', 'active' => request()->routeIs('pengawas.kurikulum.lms')],
        ['label' => 'Kurikulum: Rapor', 'route' => 'pengawas.kurikulum.rapor', 'active' => request()->routeIs('pengawas.kurikulum.rapor')],
        ['label' => 'Bimbingan Konseling', 'route' => 'pengawas.bk', 'active' => request()->routeIs('pengawas.bk')],
        ['label' => 'Perpustakaan', 'route' => 'pengawas.perpustakaan', 'active' => request()->routeIs('pengawas.perpustakaan')],
        ['label' => "Tadarus Al-Qur'an", 'route' => 'pengawas.tadarus', 'active' => request()->routeIs('pengawas.tadarus')],
        ['label' => 'Ketatausahaan (TU)', 'route' => 'pengawas.tu', 'active' => request()->routeIs('pengawas.tu')],
    ];
@endphp

<div class="space-y-4">
    <div class="bg-gradient-to-r from-slate-950 via-slate-900 to-indigo-950 rounded-3xl p-5 sm:p-6 text-white shadow-xl border border-sky-500/20">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-3 py-1 rounded-full bg-sky-500/20 text-sky-300 border border-sky-500/30 text-[11px] font-black uppercase tracking-wider">
                        Pengawas Pembina • Supervisi Eksternal
                    </span>
                    <span class="px-3 py-1 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 text-[11px] font-bold">
                        Mode Pantau Read-Only
                    </span>
                </div>
                <h1 class="text-xl sm:text-2xl font-black tracking-tight text-white">
                    {{ $pageTitle ?? 'Panel Monitoring Pengawas Pembina' }}
                </h1>
                <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                    {{ $pageSubtitle ?? 'Pemantauan data operasional & capaian program SMA Negeri 1 Lengkong secara real-time tanpa hak ubah.' }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route('reports.index') }}" class="px-3.5 py-2 rounded-xl bg-sky-600 hover:bg-sky-500 text-white text-xs font-bold transition">
                    📊 Pusat Laporan
                </a>
                <a href="{{ route('reports.print.combined') }}" class="px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white border border-white/20 text-xs font-bold transition">
                    🖨️ Cetak Gabungan
                </a>
            </div>
        </div>
    </div>

    <!-- Quick Domain Switcher Bar -->
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-2 shadow-xs overflow-x-auto">
        <div class="flex items-center gap-1.5 min-w-max">
            @foreach($pengawasNav as $nav)
                <a href="{{ route($nav['route']) }}"
                   class="px-3 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition {{ $nav['active'] ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                    {{ $nav['label'] }}
                </a>
            @endforeach
        </div>
    </div>
</div>
