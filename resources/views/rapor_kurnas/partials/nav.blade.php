@php
    $u = auth()->user();
    $canManage = $u ? ($u->isSuperAdmin() || $u->isAdmin() || $u->isWakasekKurikulum() || $u->isKepalaSekolah() || $u->isOperator()) : false;
    $isHomeroom = $u ? ($u->isHomeroom() || (bool) $u->teacher?->homeroomClass) : false;
    $isTeacher = $u ? ($u->isTeacher() || (bool) $u->teacher) : false;
    $isCounselor = $u ? $u->isCounselor() : false;
    $isExtracurricular = $u ? ($u->isPembinaEkstra() || $u->hasRole('pembina_ekstrakurikuler') || $u->hasRole('ekstrakurikuler')) : false;
@endphp

<div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm mb-6 rounded-2xl p-2 sm:p-2.5">
    <div class="flex flex-wrap items-center justify-start lg:justify-between gap-1.5 sm:gap-2">
        <a href="{{ route('rapor_kurnas.index') }}" 
           class="px-3 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5 whitespace-nowrap {{ request()->routeIs('rapor_kurnas.index') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:text-indigo-600 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
            <span>🏠</span> <span>Dashboard</span>
        </a>
        
        @if($canManage)
            <a href="{{ route('rapor_kurnas.users') }}" 
               class="px-3 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5 whitespace-nowrap {{ request()->routeIs('rapor_kurnas.users') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:text-indigo-600 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                <span>👥</span> <span>Data Pengguna</span>
            </a>

            <a href="{{ route('rapor_kurnas.references') }}" 
               class="px-3 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5 whitespace-nowrap {{ request()->routeIs('rapor_kurnas.references*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:text-indigo-600 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                <span>📚</span> <span>Data Referensi</span>
            </a>
        @endif

        @if($canManage || $isTeacher || $isHomeroom)
            <a href="{{ route('rapor_kurnas.learning_goals') }}" 
               class="px-3 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5 whitespace-nowrap {{ request()->routeIs('rapor_kurnas.learning_goals*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:text-indigo-600 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                <span>🎯</span> <span>Tujuan (TP)</span>
            </a>

            <a href="{{ route('rapor_kurnas.scores') }}" 
               class="px-3 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5 whitespace-nowrap {{ request()->routeIs('rapor_kurnas.scores*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:text-indigo-600 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                <span>📝</span> <span>Nilai Guru</span>
            </a>

            <a href="{{ route('rapor_kurnas.cocurricular') }}" 
               class="px-3 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5 whitespace-nowrap {{ request()->routeIs('rapor_kurnas.cocurricular*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:text-indigo-600 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                <span>🌟</span> <span>Kokurikuler</span>
            </a>
        @endif

        @if($canManage || $isExtracurricular || $isHomeroom || $isTeacher)
            <a href="{{ route('rapor_kurnas.extracurriculars') }}" 
               class="px-3 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5 whitespace-nowrap {{ request()->routeIs('rapor_kurnas.extracurriculars*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:text-indigo-600 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                <span>🏆</span> <span>Ekstrakurikuler</span>
            </a>
        @endif

        @if($canManage || $isHomeroom)
            <a href="{{ route('rapor_kurnas.homeroom') }}" 
               class="px-3 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5 whitespace-nowrap {{ request()->routeIs('rapor_kurnas.homeroom*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:text-indigo-600 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                <span>📋</span> <span>Wali Kelas</span>
            </a>

            <a href="{{ route('rapor_kurnas.print_hub') }}" 
               class="px-3 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5 whitespace-nowrap {{ request()->routeIs('rapor_kurnas.print*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:text-indigo-600 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                <span>🖨️</span> <span>Cetak Rapor</span>
            </a>
        @endif

        @if($canManage || $isCounselor || $isHomeroom)
            <a href="{{ route('rapor_kurnas.monitoring') }}" 
               class="px-3 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5 whitespace-nowrap {{ request()->routeIs('rapor_kurnas.monitoring*') || request()->routeIs('rapor_kurnas.growth*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:text-indigo-600 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                <span>📈</span> <span>Monitoring & SNBP</span>
            </a>
        @endif

        @if($canManage)
            <a href="{{ route('rapor_kurnas.settings') }}" 
               class="px-3 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5 whitespace-nowrap {{ request()->routeIs('rapor_kurnas.settings*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:text-indigo-600 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                <span>⚙️</span> <span>Pengaturan</span>
            </a>

            <a href="{{ route('rapor_kurnas.backup_restore') }}" 
               class="px-3 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5 whitespace-nowrap {{ request()->routeIs('rapor_kurnas.backup_restore*') ? 'bg-emerald-600 text-white shadow-xs' : 'text-emerald-700 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-950/40 border border-emerald-300/40' }}">
                <span>💾</span> <span>Backup & Restore</span>
            </a>
        @endif
    </div>
</div>
