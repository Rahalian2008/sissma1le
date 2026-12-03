@php
    $navViewer = Auth::user();
    $canSeeTadarusReport = $navViewer ? $navViewer->canViewTadarusLeadershipReport() : false;
@endphp

<div class="p-2 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs overflow-x-auto">
    <div class="flex items-center gap-2 sm:flex-wrap min-w-max sm:min-w-0">
        <a href="{{ route('quran.tadarus.index') }}"
           class="px-3.5 py-2 rounded-xl text-xs font-extrabold transition flex items-center gap-1.5 whitespace-nowrap {{ request()->routeIs('quran.tadarus.index') ? 'bg-emerald-600 text-white shadow-xs' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-emerald-50 dark:hover:bg-emerald-950/50 hover:text-emerald-700 dark:hover:text-emerald-300' }}">
            <span>🎯</span>
            <span>Tadarus Saya</span>
        </a>

        <a href="{{ route('quran.index') }}"
           class="px-3.5 py-2 rounded-xl text-xs font-extrabold transition flex items-center gap-1.5 whitespace-nowrap {{ (request()->routeIs('quran.index') || request()->routeIs('quran.show')) ? 'bg-teal-600 text-white shadow-xs' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-teal-50 dark:hover:bg-teal-950/50 hover:text-teal-700 dark:hover:text-teal-300' }}">
            <span>📖</span>
            <span>Mushaf (Mulai Baca)</span>
        </a>

        <a href="{{ route('quran.tadarus.ranking') }}"
           class="px-3.5 py-2 rounded-xl text-xs font-extrabold transition flex items-center gap-1.5 whitespace-nowrap {{ request()->routeIs('quran.tadarus.ranking*') ? 'bg-amber-500 text-slate-950 shadow-xs' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-amber-50 dark:hover:bg-amber-950/40 hover:text-amber-700 dark:hover:text-amber-300' }}">
            <span>🏆</span>
            <span>Ranking &amp; Piagam</span>
        </a>

        @if($canSeeTadarusReport)
            <a href="{{ route('quran.tadarus.report') }}"
               class="px-3.5 py-2 rounded-xl text-xs font-extrabold transition flex items-center gap-1.5 whitespace-nowrap {{ request()->routeIs('quran.tadarus.report*') ? 'bg-indigo-600 text-white shadow-xs' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-indigo-50 dark:hover:bg-indigo-950/50 hover:text-indigo-700 dark:hover:text-indigo-300' }}">
                <span>📋</span>
                <span>Laporan Pimpinan</span>
            </a>
        @endif
    </div>
</div>
