@extends('layouts.app')

@section('title', 'Ujian Online (CBT) - SIS-SMA1LE')

@section('content')
<div class="space-y-6">

    <!-- HERO BANNER & STATS -->
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-indigo-900 via-slate-900 to-indigo-950 p-6 sm:p-8 text-white border border-indigo-500/20 shadow-xl">
        <div class="absolute -right-16 -top-16 w-72 h-72 rounded-full bg-indigo-500/20 blur-3xl pointer-events-none"></div>
        <div class="absolute -left-16 -bottom-16 w-72 h-72 rounded-full bg-amber-500/10 blur-3xl pointer-events-none"></div>

        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="space-y-2 max-w-2xl">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider bg-amber-500/20 text-amber-300 border border-amber-400/30">
                    <span>⚡ Computer-Based Test (CBT)</span>
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span>Standar Kemdikbudristek</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-black text-white tracking-tight">
                    Aplikasi Ujian Online & Bank Soal Asesmen
                </h1>
                <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                    Sistem ujian mandiri berbasis CBT terintegrasi dengan 6 bentuk soal (Pilihan Ganda, PG Kompleks, B-S, Menjodohkan, Isian & Esai), generator AI, anti-cheat auto-block (anti buka tab/minimize), proteksi GPS geofence radius sekolah, serta otomasi dokumen Kisi-Kisi, Kartu Soal, Kartu Peserta, Daftar Hadir, dan Berita Acara Ujian.
                </p>
            </div>

            <!-- Tombol Aksi Utama -->
            <div class="flex items-center gap-2.5 shrink-0 flex-wrap">
                <a href="{{ route('cbt.rooms.index') }}" class="px-4 py-2.5 rounded-xl bg-cyan-500/20 hover:bg-cyan-500/30 border border-cyan-400/40 text-cyan-100 font-bold text-xs sm:text-sm transition flex items-center gap-2 cursor-pointer">
                    <span>🏛️ Menu Ruang Ujian</span>
                </a>
                <a href="{{ route('cbt.rooms.monitor') }}" class="px-4 py-2.5 rounded-xl bg-rose-500/20 hover:bg-rose-500/30 border border-rose-400/40 text-rose-100 font-bold text-xs sm:text-sm transition flex items-center gap-2 cursor-pointer">
                    <span>📹 Monitoring Kamera per Ruang</span>
                </a>
                <a href="{{ route('cbt.exams.create') }}" class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-semibold text-xs sm:text-sm shadow-xs shadow-indigo-600/30 transition flex items-center gap-2 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>Buat Jadwal Ujian Baru</span>
                </a>
            </div>
        </div>

        <!-- STATS CARDS -->
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 mt-6 pt-6 border-t border-white/10">
            <div class="p-3 rounded-2xl bg-white/5 backdrop-blur-sm border border-white/10">
                <div class="text-[11px] text-slate-400 font-bold uppercase">Total Ujian</div>
                <div class="text-xl sm:text-2xl font-black text-white mt-0.5">{{ number_format($stats['total_exams']) }}</div>
            </div>
            <div class="p-3 rounded-2xl bg-white/5 backdrop-blur-sm border border-white/10">
                <div class="text-[11px] text-emerald-400 font-bold uppercase">Ujian Aktif</div>
                <div class="text-xl sm:text-2xl font-black text-emerald-300 mt-0.5">{{ number_format($stats['active_exams']) }}</div>
            </div>
            <div class="p-3 rounded-2xl bg-white/5 backdrop-blur-sm border border-white/10">
                <div class="text-[11px] text-amber-400 font-bold uppercase">Butir Soal</div>
                <div class="text-xl sm:text-2xl font-black text-amber-300 mt-0.5">{{ number_format($stats['total_questions']) }}</div>
            </div>
            <div class="p-3 rounded-2xl bg-white/5 backdrop-blur-sm border border-white/10">
                <div class="text-[11px] text-sky-400 font-bold uppercase">Peserta Mengerjakan</div>
                <div class="text-xl sm:text-2xl font-black text-sky-300 mt-0.5">{{ number_format($stats['total_participants']) }}</div>
            </div>
            <div class="p-3 rounded-2xl bg-white/5 backdrop-blur-sm border border-white/10">
                <div class="text-[11px] text-rose-400 font-bold uppercase">Terblokir Curang</div>
                <div class="text-xl sm:text-2xl font-black text-rose-400 mt-0.5">{{ number_format($stats['blocked_participants']) }}</div>
            </div>
        </div>
    </div>

    <!-- FILTER & PENCARIAN -->
    <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
        <form method="GET" action="{{ route('cbt.index') }}" class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
            <div class="flex-1 relative">
                <input type="text" 
                       name="q" 
                       value="{{ request('q') }}" 
                       placeholder="Cari judul ujian, kode ujian, atau token..." 
                       class="w-full pl-10 pr-4 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-800 dark:text-slate-100 placeholder-slate-400 outline-none focus:ring-2 focus:ring-indigo-500">
                <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                <select name="type" class="px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-700 dark:text-slate-200 outline-none">
                    <option value="">Semua Tipe Asesmen</option>
                    @foreach(\App\Models\CbtExam::OFFICIAL_EXAM_TYPES as $typeCode => $typeLabel)
                        <option value="{{ $typeCode }}" {{ request('type') === $typeCode ? 'selected' : '' }}>{{ $typeLabel }}</option>
                    @endforeach
                </select>

                <select name="status" class="px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-700 dark:text-slate-200 outline-none">
                    <option value="">Semua Status</option>
                    <option value="published" {{ request('status') === 'published' ? 'selected' : '' }}>Diterbitkan (Aktif)</option>
                    <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft (Konsep)</option>
                    <option value="archived" {{ request('status') === 'archived' ? 'selected' : '' }}>Diarsipkan</option>
                </select>

                <button type="submit" class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs transition cursor-pointer">
                    Filter
                </button>

                @if(request()->hasAny(['q', 'type', 'status']))
                    <a href="{{ route('cbt.index') }}" class="px-3 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 text-slate-600 dark:text-slate-300 font-bold text-xs transition">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- DAFTAR PAKET UJIAN -->
    @if($exams->isEmpty())
        <div class="p-12 text-center rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 space-y-3">
            <div class="text-5xl">📝</div>
            <h3 class="text-base font-black text-slate-900 dark:text-white">Belum Ada Paket Ujian</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto">
                Silakan buat paket ujian baru untuk memulai asesmen berbasis komputer bagi siswa Anda.
            </p>
            <div class="pt-2">
                <a href="{{ route('cbt.exams.create') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-indigo-600 text-white font-bold text-xs hover:bg-indigo-500 transition">
                    ➕ Buat Jadwal Ujian Sekarang
                </a>
            </div>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach($exams as $exam)
                <div class="rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 hover:border-indigo-500/40 shadow-xs hover:shadow-md transition flex flex-col justify-between group">
                    
                    <div class="p-5 sm:p-6 space-y-4">
                        <!-- Header Card: Tipe, Status, Token -->
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2.5 py-1 rounded-lg text-[10px] font-black uppercase tracking-wider bg-indigo-500/10 text-indigo-700 dark:text-indigo-300 border border-indigo-500/20 truncate max-w-[180px]" title="{{ $exam->type_label }}">
                                {{ $exam->short_type_code }}
                            </span>

                            <div class="flex items-center gap-1.5">
                                @if(!empty($exam->token))
                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-mono font-black bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-500/30 tracking-wider" title="Token Masuk Ujian">
                                        🔑 {{ $exam->token }}
                                    </span>
                                @endif
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $exam->status === 'published' ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $exam->status === 'published' ? 'Aktif' : ucfirst($exam->status) }}
                                </span>
                            </div>
                        </div>

                        <!-- Judul & Mapel -->
                        <div>
                            <div class="text-[11px] font-bold text-indigo-600 dark:text-indigo-400">
                                {{ $exam->subject?->name ?? 'Mata Pelajaran Umum' }}
                            </div>
                            <h2 class="text-base sm:text-lg font-black text-slate-900 dark:text-white mt-0.5 group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition leading-snug">
                                <a href="{{ route('cbt.exams.show', $exam->id) }}">
                                    {{ $exam->title }}
                                </a>
                            </h2>
                            <div class="text-[11px] font-mono text-slate-400 mt-1">
                                Kode: {{ $exam->exam_code }}
                            </div>
                        </div>

                        <!-- Kelas Target -->
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="text-[11px] font-bold text-slate-400">Rombel:</span>
                            @forelse($exam->classes as $c)
                                <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-[10px] font-bold text-slate-700 dark:text-slate-300">
                                    {{ $c->name }}
                                </span>
                            @empty
                                <span class="text-[10px] text-rose-500 italic">Belum ada kelas ditugaskan</span>
                            @endforelse
                        </div>

                        <!-- Fitur Keamanan & Geofence Badge -->
                        <div class="flex items-center gap-2 flex-wrap pt-2 border-t border-slate-100 dark:border-slate-800 text-[10px]">
                            @if($exam->enable_security_block)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-rose-500/10 text-rose-600 dark:text-rose-400 font-bold border border-rose-500/20" title="Anti Buka Tab Baru / Minimize Browser">
                                    🛡️ Anti-Cheat (Max {{ $exam->max_violations }}x)
                                </span>
                            @else
                                <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-400">
                                    🛡️ Anti-Cheat Nonaktif
                                </span>
                            @endif

                            @if($exam->enable_geofence)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-teal-500/10 text-teal-700 dark:text-teal-300 font-bold border border-teal-500/20" title="Radius {{ $exam->geofence_radius }}m dari Sekolah">
                                    📍 Lock Lokasi ({{ $exam->geofence_radius }}m)
                                </span>
                            @else
                                <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-400">
                                    📍 Lokasi Bebas
                                </span>
                            @endif
                        </div>

                        <!-- Info Durasi & Jumlah Soal -->
                        <div class="grid grid-cols-2 gap-2 pt-2 border-t border-slate-100 dark:border-slate-800 text-xs">
                            <div>
                                <span class="text-[10px] text-slate-400 block font-bold">Durasi Ujian:</span>
                                <span class="font-bold text-slate-800 dark:text-slate-200">⏱️ {{ $exam->duration_minutes }} Menit</span>
                            </div>
                            <div>
                                <span class="text-[10px] text-slate-400 block font-bold">Total Soal:</span>
                                <span class="font-bold text-slate-800 dark:text-slate-200">📚 {{ $exam->questions_count }} Butir Soal</span>
                            </div>
                        </div>
                    </div>

                    <!-- Footer Action Bar -->
                    <div class="p-4 bg-slate-50 dark:bg-slate-850 border-t border-slate-100 dark:border-slate-800 rounded-b-3xl flex items-center justify-between gap-2">
                        <div class="flex items-center gap-1.5">
                            <a href="{{ route('cbt.exams.show', $exam->id) }}" class="px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs shadow-xs transition flex items-center gap-1 cursor-pointer">
                                <span>✏️ Kelola Soal</span>
                            </a>
                            <a href="{{ route('cbt.exams.monitor', $exam->id) }}" class="px-2.5 py-1.5 rounded-xl bg-slate-200 hover:bg-slate-300 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-bold text-xs transition flex items-center gap-1" title="Live Monitor Pengawas">
                                <span>📡 Monitor</span>
                            </a>
                            <a href="{{ route('cbt.exams.results', $exam->id) }}" class="px-2.5 py-1.5 rounded-xl bg-slate-200 hover:bg-slate-300 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-bold text-xs transition flex items-center gap-1" title="Rekap Nilai Siswa">
                                <span>📊 Nilai</span>
                            </a>
                        </div>

                        <!-- Dropdown Dokumen & Menu Lengkap -->
                        <div class="relative" x-data="{ open: false }" @click.away="open = false">
                            <button type="button" 
                                    @click="open = !open" 
                                    class="p-2 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 text-xs font-bold transition cursor-pointer flex items-center gap-1 focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                                    :class="{ 'bg-slate-200 dark:bg-slate-700 text-indigo-600': open }"
                                    aria-haspopup="true"
                                    :aria-expanded="open.toString()">
                                <span>⚙️</span>
                                <svg class="w-3.5 h-3.5 text-slate-500 transition-transform duration-200" :class="{ 'rotate-180 text-indigo-600': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                            </button>

                            <div x-show="open" 
                                 x-cloak
                                 x-transition:enter="transition ease-out duration-150"
                                 x-transition:enter-start="opacity-0 translate-y-2 scale-95"
                                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                 x-transition:leave="transition ease-in duration-100"
                                 x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                 x-transition:leave-end="opacity-0 translate-y-2 scale-95"
                                 data-responsive-popover
                                 class="absolute right-0 bottom-full mb-2 w-[min(16rem,calc(100vw-2rem))] sm:w-64 max-h-[70dvh] overflow-y-auto rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xl py-2 z-50 text-xs divide-y divide-slate-100 dark:divide-slate-800">
                                
                                <div class="py-1">
                                    <div class="px-3 py-1 text-[10px] font-black uppercase tracking-wider text-slate-400">Dokumen Kurikulum</div>
                                    <a href="{{ route('cbt.documents.kisi_kisi', $exam->id) }}" target="_blank" class="flex items-center gap-2.5 px-3 py-1.5 text-slate-700 dark:text-slate-200 hover:bg-indigo-50 dark:hover:bg-indigo-950/40 hover:text-indigo-600 transition">
                                        <span class="text-sm">📑</span>
                                        <span class="font-medium">Cetak Kisi-Kisi Soal</span>
                                    </a>
                                    <a href="{{ route('cbt.documents.kartu_soal', $exam->id) }}" target="_blank" class="flex items-center gap-2.5 px-3 py-1.5 text-slate-700 dark:text-slate-200 hover:bg-indigo-50 dark:hover:bg-indigo-950/40 hover:text-indigo-600 transition">
                                        <span class="text-sm">🎴</span>
                                        <span class="font-medium">Cetak Kartu Soal</span>
                                    </a>
                                </div>

                                <div class="py-1">
                                    <div class="px-3 py-1 text-[10px] font-black uppercase tracking-wider text-slate-400">Dokumen Administrasi Ujian</div>
                                    <a href="{{ route('cbt.documents.kartu_peserta', $exam->id) }}" target="_blank" class="flex items-center gap-2.5 px-3 py-1.5 text-slate-700 dark:text-slate-200 hover:bg-indigo-50 dark:hover:bg-indigo-950/40 hover:text-indigo-600 transition">
                                        <span class="text-sm">🪪</span>
                                        <span class="font-medium">Cetak Kartu Peserta (PIN)</span>
                                    </a>
                                    <a href="{{ route('cbt.documents.daftar_hadir', $exam->id) }}" target="_blank" class="flex items-center gap-2.5 px-3 py-1.5 text-slate-700 dark:text-slate-200 hover:bg-indigo-50 dark:hover:bg-indigo-950/40 hover:text-indigo-600 transition">
                                        <span class="text-sm">📋</span>
                                        <span class="font-medium">Cetak Daftar Hadir (Mapel)</span>
                                    </a>
                                    <a href="{{ route('cbt.documents.berita_acara', $exam->id) }}" target="_blank" class="flex items-center gap-2.5 px-3 py-1.5 text-slate-700 dark:text-slate-200 hover:bg-indigo-50 dark:hover:bg-indigo-950/40 hover:text-indigo-600 transition">
                                        <span class="text-sm">📜</span>
                                        <span class="font-medium">Cetak Berita Acara (Mapel)</span>
                                    </a>
                                    <a href="{{ route('cbt.exams.print_results', $exam->id) }}" target="_blank" class="flex items-center gap-2.5 px-3 py-1.5 text-rose-700 dark:text-rose-300 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition">
                                        <span class="text-sm">🖨️</span>
                                        <span class="font-bold">Cetak Nilai Hasil (PDF)</span>
                                    </a>
                                    <a href="{{ route('cbt.exams.export_excel', $exam->id) }}" class="flex items-center gap-2.5 px-3 py-1.5 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-50 dark:hover:bg-emerald-950/40 transition">
                                        <span class="text-sm">📥</span>
                                        <span class="font-bold">Export Nilai Excel (.xlsx)</span>
                                    </a>
                                </div>

                                <div class="py-1">
                                    <a href="{{ route('cbt.exams.edit', $exam->id) }}" class="flex items-center gap-2.5 px-3 py-1.5 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition font-medium">
                                        <span class="text-sm">🛠️</span>
                                        <span>Edit Konfigurasi</span>
                                    </a>
                                    <form action="{{ route('cbt.exams.destroy', $exam->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus paket ujian ini? Seluruh soal dan jawaban peserta akan ikut terhapus.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="w-full text-left flex items-center gap-2.5 px-3 py-1.5 text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/30 transition cursor-pointer font-medium">
                                            <span class="text-sm">🗑️</span>
                                            <span>Hapus Paket Ujian</span>
                                        </button>
                                    </form>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-6">
            {{ $exams->links() }}
        </div>
    @endif
</div>
@endsection
