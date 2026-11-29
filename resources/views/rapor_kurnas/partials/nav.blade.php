<div class="bg-white border-b border-gray-200 shadow-sm mb-6 rounded-xl">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between py-3 overflow-x-auto gap-2 text-sm font-medium">
            <a href="{{ route('rapor-kurnas.index') }}" 
               class="px-3.5 py-2 rounded-lg transition-all flex items-center gap-2 whitespace-nowrap {{ request()->routeIs('rapor-kurnas.index') ? 'bg-indigo-600 text-white shadow-sm' : 'text-gray-600 hover:text-indigo-600 hover:bg-gray-100' }}">
                <span>🏠</span> Dashboard
            </a>
            
            <a href="{{ route('rapor-kurnas.users') }}" 
               class="px-3.5 py-2 rounded-lg transition-all flex items-center gap-2 whitespace-nowrap {{ request()->routeIs('rapor-kurnas.users') ? 'bg-indigo-600 text-white shadow-sm' : 'text-gray-600 hover:text-indigo-600 hover:bg-gray-100' }}">
                <span>👥</span> Data Pengguna
            </a>

            <a href="{{ route('rapor-kurnas.references') }}" 
               class="px-3.5 py-2 rounded-lg transition-all flex items-center gap-2 whitespace-nowrap {{ request()->routeIs('rapor-kurnas.references*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-gray-600 hover:text-indigo-600 hover:bg-gray-100' }}">
                <span>📚</span> Data Referensi
            </a>

            <a href="{{ route('rapor-kurnas.learning-goals.index') }}" 
               class="px-3.5 py-2 rounded-lg transition-all flex items-center gap-2 whitespace-nowrap {{ request()->routeIs('rapor-kurnas.learning-goals*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-gray-600 hover:text-indigo-600 hover:bg-gray-100' }}">
                <span>🎯</span> Tujuan Pembelajaran (TP)
            </a>

            <a href="{{ route('rapor-kurnas.scores.index') }}" 
               class="px-3.5 py-2 rounded-lg transition-all flex items-center gap-2 whitespace-nowrap {{ request()->routeIs('rapor-kurnas.scores*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-gray-600 hover:text-indigo-600 hover:bg-gray-100' }}">
                <span>📝</span> Nilai Guru
            </a>

            <a href="{{ route('rapor-kurnas.homeroom.index') }}" 
               class="px-3.5 py-2 rounded-lg transition-all flex items-center gap-2 whitespace-nowrap {{ request()->routeIs('rapor-kurnas.homeroom*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-gray-600 hover:text-indigo-600 hover:bg-gray-100' }}">
                <span>📋</span> Wali Kelas
            </a>

            <a href="{{ route('rapor-kurnas.print.index') }}" 
               class="px-3.5 py-2 rounded-lg transition-all flex items-center gap-2 whitespace-nowrap {{ request()->routeIs('rapor-kurnas.print*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-gray-600 hover:text-indigo-600 hover:bg-gray-100' }}">
                <span>🖨️</span> Cetak Rapor & Leger
            </a>

            <a href="{{ route('rapor-kurnas.status.index') }}" 
               class="px-3.5 py-2 rounded-lg transition-all flex items-center gap-2 whitespace-nowrap {{ request()->routeIs('rapor-kurnas.status*') || request()->routeIs('rapor-kurnas.growth*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-gray-600 hover:text-indigo-600 hover:bg-gray-100' }}">
                <span>📈</span> Monitoring & SNBP
            </a>

            <a href="{{ route('rapor-kurnas.backup-restore.index') }}" 
               class="px-3.5 py-2 rounded-lg transition-all flex items-center gap-2 whitespace-nowrap {{ request()->routeIs('rapor-kurnas.backup-restore*') ? 'bg-emerald-600 text-white shadow-sm' : 'text-emerald-700 hover:bg-emerald-50' }}">
                <span>💾</span> Backup & Restore
            </a>
        </div>
    </div>
</div>