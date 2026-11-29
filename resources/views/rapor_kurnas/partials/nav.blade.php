<div class="bg-white dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 shadow-sm mb-6 rounded-2xl">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between py-3 overflow-x-auto gap-2 text-xs font-bold scrollbar-none">
            <a href="{{ route('rapor_kurnas.index') }}" 
               class="px-3.5 py-2 rounded-xl transition-all flex items-center gap-2 whitespace-nowrap {{ request()->routeIs('rapor_kurnas.index') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:text-indigo-600 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                <span>🏠</span> Dashboard
            </a>
            
            <a href="{{ route('rapor_kurnas.users') }}" 
               class="px-3.5 py-2 rounded-xl transition-all flex items-center gap-2 whitespace-nowrap {{ request()->routeIs('rapor_kurnas.users') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:text-indigo-600 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                <span>👥</span> Data Pengguna
            </a>

            <a href="{{ route('rapor_kurnas.references') }}" 
               class="px-3.5 py-2 rounded-xl transition-all flex items-center gap-2 whitespace-nowrap {{ request()->routeIs('rapor_kurnas.references*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:text-indigo-600 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                <span>📚</span> Data Referensi
            </a>

            <a href="{{ route('rapor_kurnas.learning_goals') }}" 
               class="px-3.5 py-2 rounded-xl transition-all flex items-center gap-2 whitespace-nowrap {{ request()->routeIs('rapor_kurnas.learning_goals*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:text-indigo-600 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                <span>🎯</span> Tujuan Pembelajaran (TP)
            </a>

            <a href="{{ route('rapor_kurnas.scores') }}" 
               class="px-3.5 py-2 rounded-xl transition-all flex items-center gap-2 whitespace-nowrap {{ request()->routeIs('rapor_kurnas.scores*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:text-indigo-600 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                <span>📝</span> Nilai Guru
            </a>

            <a href="{{ route('rapor_kurnas.homeroom') }}" 
               class="px-3.5 py-2 rounded-xl transition-all flex items-center gap-2 whitespace-nowrap {{ request()->routeIs('rapor_kurnas.homeroom*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:text-indigo-600 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                <span>📋</span> Wali Kelas
            </a>

            <a href="{{ route('rapor_kurnas.print_hub') }}" 
               class="px-3.5 py-2 rounded-xl transition-all flex items-center gap-2 whitespace-nowrap {{ request()->routeIs('rapor_kurnas.print*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:text-indigo-600 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                <span>🖨️</span> Cetak Rapor & Leger
            </a>

            <a href="{{ route('rapor_kurnas.monitoring') }}" 
               class="px-3.5 py-2 rounded-xl transition-all flex items-center gap-2 whitespace-nowrap {{ request()->routeIs('rapor_kurnas.monitoring*') || request()->routeIs('rapor_kurnas.growth*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:text-indigo-600 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                <span>📈</span> Monitoring & SNBP
            </a>

            <a href="{{ route('rapor_kurnas.backup_restore') }}" 
               class="px-3.5 py-2 rounded-xl transition-all flex items-center gap-2 whitespace-nowrap {{ request()->routeIs('rapor_kurnas.backup_restore*') ? 'bg-emerald-600 text-white shadow-xs' : 'text-emerald-700 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-950/40' }}">
                <span>💾</span> Backup & Restore
            </a>
        </div>
    </div>
</div>
