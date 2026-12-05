@extends('layouts.app')

@section('title', 'Jurnal Mengajar Harian Guru - LMS SMAN 1 Lengkong')

@section('content')
<div class="space-y-6">
    @include('lms.partials.nav')

    <!-- Flash Alert Messages -->
    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-sm flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>{{ session('success') }}</span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-800">&times;</button>
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 text-sm flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 text-rose-600 dark:text-rose-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>{{ session('error') }}</span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-rose-600 hover:text-rose-800">&times;</button>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 text-xs shadow-xs space-y-1">
            <div class="font-bold">Gagal menyimpan jurnal mengajar:</div>
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Header Banner -->
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 border border-indigo-900/40 p-6 sm:p-8 shadow-xl text-white">
        <div class="absolute -top-12 -right-12 w-64 h-64 bg-indigo-500/20 rounded-full blur-3xl pointer-events-none hidden sm:block"></div>
        <div class="absolute -bottom-10 -left-10 w-64 h-64 bg-cyan-500/20 rounded-full blur-3xl pointer-events-none hidden sm:block"></div>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="space-y-2 max-w-2xl">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-indigo-500/20 border border-indigo-400/30 text-indigo-300 text-xs font-semibold uppercase tracking-wider">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    Agenda & Ketercapaian TP • SMAN 1 Lengkong
                </div>
                <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold tracking-tight text-white">
                    Jurnal Mengajar Harian Guru
                </h1>
                <p class="text-sm sm:text-base text-slate-300 leading-relaxed">
                    Dokumentasi keterlaksanaan KBM per tatap muka, ketercapaian Tujuan Pembelajaran (TP), rekap kehadiran siswa, catatan kendala kelas, serta supervisi akademik pimpinan sekolah.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                @if($isTeacher || $isKurikulum)
                    <button type="button" onclick="openJournalModal()" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs sm:text-sm shadow-lg shadow-indigo-600/30 transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span>+ Isi Jurnal Mengajar</span>
                    </button>
                    <a href="{{ route('lms.journals.print', request()->query()) }}" target="_blank" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-white font-bold text-xs sm:text-sm shadow-md transition border border-slate-700">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                        </svg>
                        <span>Cetak Agenda Guru</span>
                    </a>
                @endif
            </div>
        </div>

        <!-- Quick Stats Matrix -->
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 mt-6 pt-6 border-t border-slate-800/80">
            <div class="p-3 rounded-2xl bg-slate-800/60 border border-slate-700/60">
                <div class="text-[11px] font-bold text-slate-400 uppercase">Total Pertemuan</div>
                <div class="text-xl sm:text-2xl font-black text-white mt-1">{{ $stats['total'] }}</div>
            </div>
            <div class="p-3 rounded-2xl bg-slate-800/60 border border-emerald-600/40">
                <div class="text-[11px] font-bold text-emerald-400 uppercase">TP Tercapai</div>
                <div class="text-xl sm:text-2xl font-black text-emerald-300 mt-1">{{ $stats['tercapai'] }}</div>
            </div>
            <div class="p-3 rounded-2xl bg-slate-800/60 border border-amber-600/40">
                <div class="text-[11px] font-bold text-amber-400 uppercase">Sebagian Tercapai</div>
                <div class="text-xl sm:text-2xl font-black text-amber-300 mt-1">{{ $stats['sebagian'] }}</div>
            </div>
            <div class="p-3 rounded-2xl bg-slate-800/60 border border-rose-600/40">
                <div class="text-[11px] font-bold text-rose-400 uppercase">Belum Tercapai</div>
                <div class="text-xl sm:text-2xl font-black text-rose-300 mt-1">{{ $stats['belum'] }}</div>
            </div>
            <div class="p-3 rounded-2xl bg-slate-800/60 border border-indigo-600/40">
                <div class="text-[11px] font-bold text-indigo-400 uppercase">Terverifikasi Supervisi</div>
                <div class="text-xl sm:text-2xl font-black text-indigo-300 mt-1">{{ $stats['verified'] }}</div>
            </div>
        </div>
    </div>

    <!-- Banner Kebijakan Pengisian Jurnal (Jadwal Aktif & Geolocation Sekolah) -->
    <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs space-y-3">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div class="space-y-1">
                <div class="text-xs font-extrabold text-slate-900 dark:text-white flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                    <span>Ketentuan Pengisian Jurnal Mengajar LMS</span>
                </div>
                <p class="text-xs text-slate-600 dark:text-slate-400">
                    Jurnal mengajar wajib diisi di dalam LMS <strong>hanya pada hari &amp; jam jadwal kelas aktif</strong> serta berada dalam <strong>radius lokasi sekolah</strong> (sama seperti presensi geolocation).
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-[11px] font-bold">
                <span id="wib-live-clock" class="px-3 py-1.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                    🕒 {{ $nowWib->locale('id')->translatedFormat('l, d F Y • H:i') }} WIB
                </span>
                @if($geofenceConfig['enabled'])
                    <span class="px-3 py-1.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                        📍 Geofence Aktif: {{ $geofenceConfig['location_name'] }} (Maks. {{ $geofenceConfig['radius_meters'] }} m)
                    </span>
                @else
                    <span class="px-3 py-1.5 rounded-xl bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800">
                        📍 Geofence Radius Tidak Aktif
                    </span>
                @endif
            </div>
        </div>

        @php
            $activeNowClasses = collect($classScheduleMeta)->where('is_active_now', true);
        @endphp
        @if(($isTeacher || $isKurikulum) && $myClasses->isNotEmpty())
            <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center gap-2">
                <span class="text-[11px] font-bold text-slate-500 dark:text-slate-400">Status Kelas Saat Ini:</span>
                @if($activeNowClasses->isNotEmpty())
                    @foreach($activeNowClasses as $ac)
                        <button type="button" onclick="openJournalModal({{ $ac['id'] }})" class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold transition shadow-xs">
                            🟢 {{ $ac['subject_name'] }} ({{ $ac['class_name'] }}) • {{ $ac['active_slot']['label'] ?? '' }} — Isi Jurnal
                        </button>
                    @endforeach
                @else
                    <span class="px-3 py-1 rounded-xl bg-amber-50 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800 text-[11px] font-semibold">
                        🔒 Tidak ada kelas Anda yang sedang dalam jam jadwal mengajar saat ini. Pengisian jurnal terkunci di luar jam pelajaran.
                    </span>
                @endif
            </div>
        @endif
    </div>

    <!-- Filter Bar -->
    <div class="bg-white dark:bg-slate-900 p-4 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <form method="GET" action="{{ route('lms.journals.index') }}" class="flex flex-wrap items-center gap-3 w-full sm:w-auto">
            <select name="course_class_id" onchange="this.form.submit()" class="text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white">
                <option value="">-- Semua Kelas Pembelajaran --</option>
                @foreach($myClasses as $cls)
                    <option value="{{ $cls->id }}" {{ $classFilter == $cls->id ? 'selected' : '' }}>
                        {{ $cls->subject->name ?? '-' }} ({{ $cls->schoolClass->name ?? '-' }})
                    </option>
                @endforeach
            </select>

            <select name="status" onchange="this.form.submit()" class="text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white">
                <option value="">-- Semua Status Ketercapaian --</option>
                <option value="TERCAPAI" {{ $statusFilter === 'TERCAPAI' ? 'selected' : '' }}>Tercapai</option>
                <option value="SEBAGIAN_TERCAPAI" {{ $statusFilter === 'SEBAGIAN_TERCAPAI' ? 'selected' : '' }}>Sebagian Tercapai</option>
                <option value="BELUM_TERCAPAI" {{ $statusFilter === 'BELUM_TERCAPAI' ? 'selected' : '' }}>Belum Tercapai</option>
            </select>
        </form>

        <span class="text-xs text-slate-500 dark:text-slate-400 font-semibold">
            Menampilkan {{ $journals->total() }} catatan jurnal
        </span>
    </div>

    <!-- Daftar Jurnal Mengajar -->
    @if($journals->isEmpty())
        <div class="p-12 text-center bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800">
            <span class="text-4xl">📖</span>
            <h3 class="text-base font-bold text-slate-800 dark:text-white mt-3">Belum Ada Catatan Jurnal Mengajar</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 max-w-md mx-auto">
                Guru dapat mengisi jurnal mengajar harian langsung di LMS pada jam jadwal mengajar kelas aktif dan di dalam radius area sekolah.
            </p>
            <button type="button" onclick="openJournalModal()" class="mt-4 px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition">
                + Isi Jurnal Sekarang
            </button>
        </div>
    @else
        <div class="space-y-4">
            @foreach($journals as $jrn)
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-xs space-y-4 hover:border-indigo-400 dark:hover:border-indigo-600 transition">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 dark:border-slate-800 pb-3">
                        <div class="flex items-center gap-3">
                            <span class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 font-black text-sm flex items-center justify-center border border-indigo-200 dark:border-indigo-800">
                                #{{ $jrn->meeting_number }}
                            </span>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                                    {{ $jrn->topic }}
                                </h3>
                                <p class="text-xs text-indigo-600 dark:text-indigo-400 font-semibold">
                                    {{ $jrn->courseClass->subject->name ?? 'Mapel' }} • {{ $jrn->courseClass->schoolClass->name ?? 'Kelas' }}
                                    <span class="text-slate-400 font-normal">({{ $jrn->date->translatedFormat('l, d F Y') }} • {{ $jrn->time_slot }})</span>
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <!-- Badge Status Ketercapaian TP -->
                            <span class="px-2.5 py-1 rounded-lg text-[10px] font-black uppercase tracking-wider
                                {{ $jrn->learning_achievement_status === 'TERCAPAI' ? 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-400 border border-emerald-300 dark:border-emerald-800' : '' }}
                                {{ $jrn->learning_achievement_status === 'SEBAGIAN_TERCAPAI' ? 'bg-amber-100 dark:bg-amber-950/60 text-amber-700 dark:text-amber-400 border border-amber-300 dark:border-amber-800' : '' }}
                                {{ $jrn->learning_achievement_status === 'BELUM_TERCAPAI' ? 'bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-400 border border-rose-300 dark:border-rose-800' : '' }}">
                                {{ str_replace('_', ' ', $jrn->learning_achievement_status) }}
                            </span>

                            <!-- Status Supervisi Kurikulum -->
                            @if($jrn->is_verified_by_kurikulum)
                                <span class="px-2.5 py-1 rounded-lg bg-indigo-100 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 text-[10px] font-bold border border-indigo-300 dark:border-indigo-800 flex items-center gap-1">
                                    <span>✓</span>
                                    <span>Terverifikasi Kurikulum</span>
                                </span>
                            @else
                                <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-500 text-[10px] font-semibold">
                                    Belum Disupervisi
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- Kaitan TP & Modul Ajar -->
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        @if($jrn->learningObjective)
                            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-purple-50 dark:bg-purple-950/40 text-purple-700 dark:text-purple-300 border border-purple-200 dark:border-purple-800 font-semibold">
                                <span>🎯 TP {{ $jrn->learningObjective->tp_code }}:</span>
                                <span>{{ $jrn->learningObjective->title }}</span>
                            </div>
                        @endif

                        @if($jrn->lessonPlan)
                            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                                <span>📖 Modul: {{ $jrn->lessonPlan->title }}</span>
                            </div>
                        @endif

                        <!-- Rekap Presensi Siswa -->
                        <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-medium">
                            <span>👥 Kehadiran:</span>
                            <span class="font-bold">{{ $jrn->attendance_summary_text }}</span>
                        </div>

                        @if($jrn->latitude !== null && $jrn->longitude !== null)
                            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 font-semibold">
                                <span>📍 GPS Sekolah</span>
                                @if($jrn->distance_meters !== null)
                                    <span>({{ number_format((float) $jrn->distance_meters, 0) }} m)</span>
                                @endif
                            </div>
                        @endif
                    </div>

                    <!-- Uraian Aktivitas KBM -->
                    <div class="text-xs text-slate-700 dark:text-slate-300 bg-slate-50 dark:bg-slate-800/40 p-3 rounded-xl border border-slate-100 dark:border-slate-800 leading-relaxed whitespace-pre-line">
                        <div class="font-bold text-slate-900 dark:text-white mb-1">Aktivitas KBM Terlaksana:</div>
                        {{ $jrn->teaching_activities }}
                    </div>

                    <!-- Catatan Kendala & Tindak Lanjut -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        @if($jrn->classroom_dynamics_notes)
                            <div class="p-2.5 rounded-xl bg-amber-50/60 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/50 text-amber-900 dark:text-amber-300">
                                <span class="font-bold">⚠️ Dinamika & Hambatan Kelas:</span>
                                <p class="mt-0.5">{{ $jrn->classroom_dynamics_notes }}</p>
                            </div>
                        @endif

                        @if($jrn->follow_up_action)
                            <div class="p-2.5 rounded-xl bg-cyan-50/60 dark:bg-cyan-950/30 border border-cyan-200 dark:border-cyan-800/50 text-cyan-900 dark:text-cyan-300">
                                <span class="font-bold">💡 Rencana Tindak Lanjut:</span>
                                <p class="mt-0.5">{{ $jrn->follow_up_action }}</p>
                            </div>
                        @endif
                    </div>

                    <!-- Footer Toolbar & Supervisi -->
                    <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3 text-xs">
                        <div class="text-[11px] text-slate-500">
                            Guru Pengampu: <strong>{{ $jrn->teacher->user->name ?? $jrn->teacher->name ?? '-' }}</strong>
                            @if($jrn->verified_by)
                                • Diverifikasi oleh: <strong>{{ $jrn->verifier->name ?? 'Kurikulum' }}</strong> pada {{ $jrn->verified_at?->translatedFormat('d M Y H:i') }}
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            @if($isTeacher || $isKurikulum)
                                <button type="button" onclick="openImportJournalToNew({{ $jrn->id }})" class="px-3 py-1.5 rounded-xl bg-cyan-50 dark:bg-cyan-950/50 hover:bg-cyan-100 dark:hover:bg-cyan-900/60 text-cyan-700 dark:text-cyan-300 border border-cyan-200 dark:border-cyan-800 font-bold text-xs transition cursor-pointer">
                                    📋 Impor ke Kelas Lain
                                </button>
                            @endif

                            <!-- Edit (khusus pemilik / admin) -->
                            @if($isKurikulum || (Auth::user()->teacher && Auth::user()->teacher->id === $jrn->teacher_id))
                                <button type="button" onclick="openEditJournalModal({{ $jrn->id }})" class="px-3 py-1.5 rounded-xl bg-amber-50 dark:bg-amber-950/50 hover:bg-amber-100 dark:hover:bg-amber-900/60 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800 font-bold text-xs transition cursor-pointer">
                                    ✏️ Edit
                                </button>
                            @endif

                            <!-- Tombol Supervisi untuk Kurikulum / Admin -->
                            @if($isKurikulum && ! $jrn->is_verified_by_kurikulum)
                                <form method="POST" action="{{ route('lms.journals.verify', $jrn) }}">
                                    @csrf
                                    <button type="submit" onclick="return confirm('Verifikasi catatan jurnal mengajar ini?')" class="px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs transition shadow-xs">
                                        ✓ Verifikasi Supervisi
                                    </button>
                                </form>
                            @endif

                            <!-- Hapus (khusus pemilik / admin) -->
                            @if($isKurikulum || (Auth::user()->teacher && Auth::user()->teacher->id === $jrn->teacher_id))
                                <form method="POST" action="{{ route('lms.journals.destroy', $jrn) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" onclick="return confirm('Hapus catatan jurnal ini?')" class="px-2.5 py-1.5 rounded-xl text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/50 font-semibold transition">
                                        Hapus
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach

            <div class="mt-4">
                {{ $journals->links() }}
            </div>
        </div>
    @endif
</div>

<!-- ========================================== -->
<!-- MODAL: ISI JURNAL MENGAJAR KBM            -->
<!-- ========================================== -->
<div id="modalCreateJournal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 overflow-y-auto">
    <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 max-w-2xl w-full p-5 sm:p-6 shadow-2xl space-y-4 max-h-[90dvh] overflow-y-auto my-auto">
        <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-3">
            <div>
                <h3 class="text-base font-black text-slate-900 dark:text-white">Isi Jurnal Mengajar Harian</h3>
                <p class="text-xs text-slate-500">Catat keterlaksanaan KBM, capaian TP, dan dinamika kelas.</p>
            </div>
            <button onclick="closeModal('modalCreateJournal')" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
        </div>

        <form method="POST" action="{{ route('lms.journals.store') }}" id="form-create-journal" class="space-y-4">
            @csrf
            <input type="hidden" name="latitude" id="journal-latitude" value="{{ old('latitude') }}">
            <input type="hidden" name="longitude" id="journal-longitude" value="{{ old('longitude') }}">
            <input type="hidden" name="imported_from_journal_id" id="journal-imported-from-id" value="{{ old('imported_from_journal_id') }}">

            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Kelas & Mata Pelajaran *</label>
                <select name="course_class_id" id="journal-course-class-id" onchange="updateJournalFormState(); refreshImportSourceOptions();" required class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white">
                    <option value="">-- Pilih Kelas Pembelajaran --</option>
                    @foreach($myClasses as $cls)
                        <option value="{{ $cls->id }}" {{ old('course_class_id', $classFilter) == $cls->id ? 'selected' : '' }}>
                            {{ $cls->subject->name ?? '-' }} ({{ $cls->schoolClass->name ?? '-' }})
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Impor Isi Jurnal dari Kelas Lain -->
            <div class="p-3.5 rounded-2xl border border-cyan-200 dark:border-cyan-800/80 bg-cyan-50/70 dark:bg-cyan-950/30 space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="text-xs font-extrabold text-cyan-900 dark:text-cyan-200">
                        📥 Impor Isi Jurnal dari Kelas Lain (Opsional)
                    </div>
                    <span class="text-[10px] font-semibold text-cyan-700 dark:text-cyan-300">Materi &amp; aktivitas tetap dapat diedit sebelum disimpan</span>
                </div>
                <div class="flex flex-col sm:flex-row gap-2">
                    <select id="journal-import-source" class="flex-1 min-w-0 text-xs rounded-xl border border-cyan-300 dark:border-cyan-700 bg-white dark:bg-slate-900 px-3 py-2 text-slate-900 dark:text-white">
                        <option value="">-- Pilih jurnal dari kelas lain untuk diimpor --</option>
                    </select>
                    <button type="button" onclick="applySelectedJournalImport('create')" class="px-3.5 py-2 rounded-xl bg-cyan-600 hover:bg-cyan-700 text-white font-bold text-xs shrink-0 transition cursor-pointer">
                        Muat ke Form
                    </button>
                </div>
                <div id="journal-import-feedback" class="hidden text-[11px] font-semibold text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 rounded-xl px-3 py-1.5"></div>
            </div>

            <!-- Status Jadwal & Geolocation Real-time -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div id="journal-schedule-status-box" class="p-3 rounded-2xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/60 text-xs space-y-1">
                    <div class="font-bold text-slate-700 dark:text-slate-200">🕒 Status Jam Mengajar</div>
                    <div id="journal-schedule-status-text" class="text-[11px] text-slate-500">Pilih kelas mapel terlebih dahulu.</div>
                </div>
                <div id="journal-gps-status-box" class="p-3 rounded-2xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/60 text-xs space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-slate-700 dark:text-slate-200">📍 Verifikasi Lokasi Sekolah</span>
                        <button type="button" onclick="refreshJournalGps()" class="text-[11px] font-bold text-indigo-600 hover:underline">Muat Ulang</button>
                    </div>
                    <div id="journal-gps-status-text" class="text-[11px] text-slate-500">Menunggu akses koordinat GPS...</div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Tanggal KBM (Hari Ini WIB) *</label>
                    <input type="date" name="date" id="journal-date" value="{{ $nowWib->toDateString() }}" readonly required class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-100 dark:bg-slate-800/70 px-3 py-2 text-slate-700 dark:text-slate-300 cursor-not-allowed">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Pertemuan Ke- *</label>
                    <input type="number" name="meeting_number" id="journal-meeting-number" value="{{ old('meeting_number', 1) }}" min="1" required class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Jam Mengajar Sesuai Jadwal</label>
                    <input type="text" name="time_slot" id="journal-time-slot" value="" readonly placeholder="Otomatis dari jadwal kelas" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-100 dark:bg-slate-800/70 px-3 py-2 text-slate-700 dark:text-slate-300 cursor-not-allowed">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Pokok Bahasan / Materi Pembelajaran *</label>
                <input type="text" name="topic" id="journal-topic" value="{{ old('topic') }}" required placeholder="Contoh: Analisis Data dan Visualisasi Grafis" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white">
            </div>

            <!-- Uraian Aktivitas KBM -->
            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Uraian Aktivitas Pembelajaran Terlaksana *</label>
                <textarea name="teaching_activities" id="journal-teaching-activities" rows="3" required placeholder="Apersepsi pemantik, penyampaian materi, diskusi kelompok kerja lembar tugas, dan kesimpulan pembelajaran..." class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 p-2.5 text-slate-900 dark:text-white">{{ old('teaching_activities') }}</textarea>
            </div>

            <!-- Rekap Presensi Siswa -->
            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Rekapitulasi Kehadiran Siswa Pertemuan Ini</label>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    <div>
                        <span class="text-[10px] text-emerald-600 font-bold block mb-0.5">Hadir</span>
                        <input type="number" name="hadir_count" id="journal-hadir-count" value="{{ old('hadir_count', 32) }}" min="0" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 p-2 text-center text-slate-900 dark:text-white">
                    </div>
                    <div>
                        <span class="text-[10px] text-amber-600 font-bold block mb-0.5">Sakit</span>
                        <input type="number" name="sakit_count" id="journal-sakit-count" value="{{ old('sakit_count', 0) }}" min="0" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 p-2 text-center text-slate-900 dark:text-white">
                    </div>
                    <div>
                        <span class="text-[10px] text-blue-600 font-bold block mb-0.5">Izin</span>
                        <input type="number" name="izin_count" id="journal-izin-count" value="{{ old('izin_count', 0) }}" min="0" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 p-2 text-center text-slate-900 dark:text-white">
                    </div>
                    <div>
                        <span class="text-[10px] text-rose-600 font-bold block mb-0.5">Alfa</span>
                        <input type="number" name="alfa_count" id="journal-alfa-count" value="{{ old('alfa_count', 0) }}" min="0" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 p-2 text-center text-slate-900 dark:text-white">
                    </div>
                </div>
            </div>

            <!-- Status Ketercapaian TP -->
            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Status Ketercapaian Tujuan Pembelajaran *</label>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                    <label class="p-2.5 rounded-xl border border-emerald-300 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-800 dark:text-emerald-300 flex items-center gap-2 cursor-pointer font-bold text-xs">
                        <input type="radio" name="learning_achievement_status" value="TERCAPAI" {{ old('learning_achievement_status', 'TERCAPAI') === 'TERCAPAI' ? 'checked' : '' }} class="text-emerald-600">
                        <span>Tercapai Penuh</span>
                    </label>
                    <label class="p-2.5 rounded-xl border border-amber-300 bg-amber-50 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300 flex items-center gap-2 cursor-pointer font-bold text-xs">
                        <input type="radio" name="learning_achievement_status" value="SEBAGIAN_TERCAPAI" {{ old('learning_achievement_status') === 'SEBAGIAN_TERCAPAI' ? 'checked' : '' }} class="text-amber-600">
                        <span>Sebagian Tercapai</span>
                    </label>
                    <label class="p-2.5 rounded-xl border border-rose-300 bg-rose-50 dark:bg-rose-950/40 text-rose-800 dark:text-rose-300 flex items-center gap-2 cursor-pointer font-bold text-xs">
                        <input type="radio" name="learning_achievement_status" value="BELUM_TERCAPAI" {{ old('learning_achievement_status') === 'BELUM_TERCAPAI' ? 'checked' : '' }} class="text-rose-600">
                        <span>Belum Tercapai</span>
                    </label>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Catatan Hambatan / Dinamika Kelas</label>
                    <textarea name="classroom_dynamics_notes" id="journal-dynamics-notes" rows="2" placeholder="Siswa antusias, beberapa membutuhkan penjelasan ulang konsep variabel..." class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 p-2 text-slate-900 dark:text-white">{{ old('classroom_dynamics_notes') }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Rencana Tindak Lanjut</label>
                    <textarea name="follow_up_action" id="journal-follow-up-action" rows="2" placeholder="Praktik studi kasus lanjutan pada pertemuan berikutnya..." class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 p-2 text-slate-900 dark:text-white">{{ old('follow_up_action') }}</textarea>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-200 dark:border-slate-800">
                <button type="button" onclick="closeModal('modalCreateJournal')" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-bold hover:bg-slate-200">
                    Batal
                </button>
                <button type="submit" id="journal-submit-btn" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-md transition disabled:opacity-50 disabled:cursor-not-allowed">
                    Simpan Jurnal KBM
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================== -->
<!-- MODAL: EDIT JURNAL MENGAJAR KBM            -->
<!-- ========================================== -->
<div id="modalEditJournal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 overflow-y-auto">
    <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 max-w-2xl w-full shadow-2xl max-h-[90dvh] my-auto flex flex-col overflow-hidden">
        <div class="flex items-center justify-between gap-3 px-5 sm:px-6 pt-5 pb-3.5 border-b border-slate-200 dark:border-slate-800 shrink-0">
            <div class="min-w-0">
                <h3 class="text-base font-black text-slate-900 dark:text-white">Edit Jurnal Mengajar Guru</h3>
                <p id="edit-journal-subtitle" class="text-xs text-indigo-600 dark:text-indigo-400 font-semibold truncate">Perbarui topik, uraian KBM, atau rekap kehadiran.</p>
            </div>
            <button type="button" onclick="closeModal('modalEditJournal')" class="p-1.5 rounded-xl text-slate-400 hover:text-slate-600 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 text-xl font-bold shrink-0 cursor-pointer">&times;</button>
        </div>

        <form method="POST" id="form-edit-journal" class="flex flex-col flex-1 min-h-0 m-0">
            @csrf
            @method('PUT')
            <div class="px-5 sm:px-6 py-4 overflow-y-auto flex-1 space-y-4">
                <div class="p-3 rounded-2xl border border-cyan-200 dark:border-cyan-800/80 bg-cyan-50/70 dark:bg-cyan-950/30 space-y-2">
                    <div class="text-xs font-extrabold text-cyan-900 dark:text-cyan-200">
                        📥 Salin / Impor Materi dari Jurnal Kelas Lain (Opsional)
                    </div>
                    <div class="flex flex-col sm:flex-row gap-2">
                        <select id="edit-journal-import-source" class="flex-1 min-w-0 text-xs rounded-xl border border-cyan-300 dark:border-cyan-700 bg-white dark:bg-slate-900 px-3 py-2 text-slate-900 dark:text-white">
                            <option value="">-- Pilih jurnal dari kelas lain --</option>
                        </select>
                        <button type="button" onclick="applySelectedJournalImport('edit')" class="px-3.5 py-2 rounded-xl bg-cyan-600 hover:bg-cyan-700 text-white font-bold text-xs shrink-0 transition cursor-pointer">
                            Terapkan ke Edit
                        </button>
                    </div>
                    <div id="edit-journal-import-feedback" class="hidden text-[11px] font-semibold text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 rounded-xl px-3 py-1.5"></div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Tanggal KBM</label>
                        <input type="text" id="edit-journal-date" readonly class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-100 dark:bg-slate-800/70 px-3 py-2 text-slate-700 dark:text-slate-300 cursor-not-allowed">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Pertemuan Ke- *</label>
                        <input type="number" name="meeting_number" id="edit-journal-meeting-number" min="1" required class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Jam Mengajar</label>
                        <input type="text" id="edit-journal-time-slot" readonly class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-100 dark:bg-slate-800/70 px-3 py-2 text-slate-700 dark:text-slate-300 cursor-not-allowed">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Pokok Bahasan / Materi Pembelajaran *</label>
                    <input type="text" name="topic" id="edit-journal-topic" required class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Uraian Aktivitas Pembelajaran Terlaksana *</label>
                    <textarea name="teaching_activities" id="edit-journal-teaching-activities" rows="3" required class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 p-2.5 text-slate-900 dark:text-white"></textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Rekapitulasi Kehadiran Siswa</label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                        <div>
                            <span class="text-[10px] text-emerald-600 font-bold block mb-0.5">Hadir</span>
                            <input type="number" name="hadir_count" id="edit-journal-hadir-count" min="0" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 p-2 text-center text-slate-900 dark:text-white">
                        </div>
                        <div>
                            <span class="text-[10px] text-amber-600 font-bold block mb-0.5">Sakit</span>
                            <input type="number" name="sakit_count" id="edit-journal-sakit-count" min="0" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 p-2 text-center text-slate-900 dark:text-white">
                        </div>
                        <div>
                            <span class="text-[10px] text-blue-600 font-bold block mb-0.5">Izin</span>
                            <input type="number" name="izin_count" id="edit-journal-izin-count" min="0" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 p-2 text-center text-slate-900 dark:text-white">
                        </div>
                        <div>
                            <span class="text-[10px] text-rose-600 font-bold block mb-0.5">Alfa</span>
                            <input type="number" name="alfa_count" id="edit-journal-alfa-count" min="0" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 p-2 text-center text-slate-900 dark:text-white">
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Status Ketercapaian Tujuan Pembelajaran *</label>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <label class="p-2.5 rounded-xl border border-emerald-300 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-800 dark:text-emerald-300 flex items-center gap-2 cursor-pointer font-bold text-xs">
                            <input type="radio" name="learning_achievement_status" value="TERCAPAI" class="text-emerald-600">
                            <span>Tercapai Penuh</span>
                        </label>
                        <label class="p-2.5 rounded-xl border border-amber-300 bg-amber-50 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300 flex items-center gap-2 cursor-pointer font-bold text-xs">
                            <input type="radio" name="learning_achievement_status" value="SEBAGIAN_TERCAPAI" class="text-amber-600">
                            <span>Sebagian Tercapai</span>
                        </label>
                        <label class="p-2.5 rounded-xl border border-rose-300 bg-rose-50 dark:bg-rose-950/40 text-rose-800 dark:text-rose-300 flex items-center gap-2 cursor-pointer font-bold text-xs">
                            <input type="radio" name="learning_achievement_status" value="BELUM_TERCAPAI" class="text-rose-600">
                            <span>Belum Tercapai</span>
                        </label>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Catatan Hambatan / Dinamika Kelas</label>
                        <textarea name="classroom_dynamics_notes" id="edit-journal-dynamics-notes" rows="2" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 p-2 text-slate-900 dark:text-white"></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Rencana Tindak Lanjut</label>
                        <textarea name="follow_up_action" id="edit-journal-follow-up-action" rows="2" class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 p-2 text-slate-900 dark:text-white"></textarea>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2 px-5 sm:px-6 py-3.5 border-t border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/40 shrink-0">
                <button type="button" onclick="closeModal('modalEditJournal')" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-bold hover:bg-slate-200 cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold shadow-md transition cursor-pointer">
                    Simpan Perubahan Jurnal
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    const journalClassMeta = @json($classScheduleMeta);
    const journalGeofenceConfig = @json($geofenceConfig);
    const importableJournals = @json($importableJournalsPayload);
    const editableJournalsMap = @json($journalEditPayload);
    const serverWibEpochMs = {{ $nowWib->getTimestampMs() }};
    const wibClockOffsetMs = serverWibEpochMs - Date.now();
    const indonesianDayKeys = {
        Sun: 'minggu',
        Mon: 'senin',
        Tue: 'selasa',
        Wed: 'rabu',
        Thu: 'kamis',
        Fri: 'jumat',
        Sat: 'sabtu',
    };

    let journalGpsState = {
        ready: false,
        withinRadius: false,
        distance: null,
        error: null,
    };

    function getCurrentWibParts() {
        const now = new Date(Date.now() + wibClockOffsetMs);
        const formatter = new Intl.DateTimeFormat('en-GB', {
            timeZone: 'Asia/Jakarta',
            weekday: 'short',
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit',
            hourCycle: 'h23',
        });

        const parts = {};
        formatter.formatToParts(now).forEach((p) => {
            parts[p.type] = p.value;
        });

        return {
            dayKey: indonesianDayKeys[parts.weekday] || 'senin',
            date: `${parts.year}-${parts.month}-${parts.day}`,
            time: `${parts.hour}:${parts.minute}`,
        };
    }

    function calculateHaversineMeters(lat1, lon1, lat2, lon2) {
        const earthRadius = 6371000;
        const toRad = (deg) => (deg * Math.PI) / 180;
        const dLat = toRad(lat2 - lat1);
        const dLon = toRad(lon2 - lon1);
        const a = Math.sin(dLat / 2) * Math.sin(dLat / 2)
            + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon / 2) * Math.sin(dLon / 2);
        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));

        return Math.round(earthRadius * c * 100) / 100;
    }

    function findActiveSlotForClass(classId) {
        const meta = journalClassMeta[classId];
        if (!meta || !meta.has_explicit_schedule || !Array.isArray(meta.slots)) {
            return null;
        }

        const wib = getCurrentWibParts();
        for (const slot of meta.slots) {
            if (slot.day_key === wib.dayKey && wib.time >= slot.start_time && wib.time <= slot.end_time) {
                return {
                    ...slot,
                    label: `${slot.start_time} - ${slot.end_time} WIB`,
                };
            }
        }

        return null;
    }

    function updateJournalFormState() {
        const selectEl = document.getElementById('journal-course-class-id');
        const scheduleBox = document.getElementById('journal-schedule-status-box');
        const scheduleText = document.getElementById('journal-schedule-status-text');
        const gpsBox = document.getElementById('journal-gps-status-box');
        const gpsText = document.getElementById('journal-gps-status-text');
        const timeSlotEl = document.getElementById('journal-time-slot');
        const dateEl = document.getElementById('journal-date');
        const submitBtn = document.getElementById('journal-submit-btn');

        const wib = getCurrentWibParts();
        if (dateEl) {
            dateEl.value = wib.date;
        }

        const classId = selectEl ? selectEl.value : '';
        const meta = classId ? journalClassMeta[classId] : null;
        const activeSlot = classId ? findActiveSlotForClass(classId) : null;
        const isScheduleOk = Boolean(meta && activeSlot);

        if (!meta) {
            scheduleBox.className = 'p-3 rounded-2xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/60 text-xs space-y-1';
            scheduleText.textContent = 'Pilih kelas mata pelajaran untuk mengecek jadwal aktif.';
            if (timeSlotEl) timeSlotEl.value = '';
        } else if (!meta.has_explicit_schedule) {
            scheduleBox.className = 'p-3 rounded-2xl border border-rose-200 dark:border-rose-800 bg-rose-50 dark:bg-rose-950/40 text-xs space-y-1';
            scheduleText.innerHTML = `<span class="font-bold text-rose-700 dark:text-rose-300">Jadwal belum diatur di LMS.</span> Atur jadwal kelas di <a href="${meta.course_url}" class="underline font-bold">halaman LMS kelas ini</a> terlebih dahulu.`;
            if (timeSlotEl) timeSlotEl.value = '';
        } else if (activeSlot) {
            scheduleBox.className = 'p-3 rounded-2xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/40 text-xs space-y-1';
            scheduleText.innerHTML = `<span class="font-bold text-emerald-700 dark:text-emerald-300">🟢 Jam Mengajar Aktif: ${activeSlot.day} (${activeSlot.label}).</span> Siap diisi.`;
            if (timeSlotEl) timeSlotEl.value = activeSlot.label;
        } else {
            scheduleBox.className = 'p-3 rounded-2xl border border-rose-200 dark:border-rose-800 bg-rose-50 dark:bg-rose-950/40 text-xs space-y-1';
            scheduleText.innerHTML = `<span class="font-bold text-rose-700 dark:text-rose-300">🔒 Di luar jam mengajar!</span> Jadwal kelas: <strong>${meta.schedule_text}</strong> (Sekarang: ${wib.time} WIB).`;
            if (timeSlotEl) timeSlotEl.value = 'Di luar jam mengajar aktif';
        }

        let isGeoOk = true;
        if (!journalGeofenceConfig.enabled) {
            gpsBox.className = 'p-3 rounded-2xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/40 text-xs space-y-1.5';
            gpsText.innerHTML = '<span class="text-emerald-700 dark:text-emerald-300 font-semibold">ℹ️ Geofence dinonaktifkan admin. Lokasi tetap dicatat bila GPS aktif.</span>';
        } else if (journalGpsState.error) {
            isGeoOk = false;
            gpsBox.className = 'p-3 rounded-2xl border border-rose-200 dark:border-rose-800 bg-rose-50 dark:bg-rose-950/40 text-xs space-y-1.5';
            gpsText.innerHTML = `<span class="text-rose-700 dark:text-rose-300 font-semibold">⚠️ ${journalGpsState.error}</span>`;
        } else if (!journalGpsState.ready) {
            isGeoOk = false;
            gpsBox.className = 'p-3 rounded-2xl border border-amber-200 dark:border-amber-800 bg-amber-50 dark:bg-amber-950/40 text-xs space-y-1.5';
            gpsText.innerHTML = '<span class="text-amber-700 dark:text-amber-300 font-semibold">⏳ Mengambil lokasi GPS perangkat... Pastikan GPS/izin lokasi diaktifkan.</span>';
        } else if (journalGpsState.withinRadius) {
            isGeoOk = true;
            gpsBox.className = 'p-3 rounded-2xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/40 text-xs space-y-1.5';
            gpsText.innerHTML = `<span class="text-emerald-700 dark:text-emerald-300 font-semibold">📍 Di dalam area ${journalGeofenceConfig.location_name} (${Math.round(journalGpsState.distance)} m / maks. ${journalGeofenceConfig.radius_meters} m).</span>`;
        } else {
            isGeoOk = false;
            gpsBox.className = 'p-3 rounded-2xl border border-rose-200 dark:border-rose-800 bg-rose-50 dark:bg-rose-950/40 text-xs space-y-1.5';
            gpsText.innerHTML = `<span class="text-rose-700 dark:text-rose-300 font-semibold">🚫 Di luar area sekolah! Jarak Anda ${Math.round(journalGpsState.distance)} m (Maks. ${journalGeofenceConfig.radius_meters} m).</span>`;
        }

        if (submitBtn) {
            submitBtn.disabled = !(isScheduleOk && isGeoOk);
        }
    }

    function refreshJournalGps() {
        const latInput = document.getElementById('journal-latitude');
        const lngInput = document.getElementById('journal-longitude');

        if (!navigator.geolocation) {
            journalGpsState = {
                ready: false,
                withinRadius: false,
                distance: null,
                error: 'Browser/perangkat ini tidak mendukung Geolocation GPS.',
            };
            updateJournalFormState();
            return;
        }

        journalGpsState = { ready: false, withinRadius: false, distance: null, error: null };
        updateJournalFormState();

        navigator.geolocation.getCurrentPosition(
            (pos) => {
                const lat = pos.coords.latitude;
                const lng = pos.coords.longitude;
                if (latInput) latInput.value = lat;
                if (lngInput) lngInput.value = lng;

                const dist = calculateHaversineMeters(
                    Number(journalGeofenceConfig.latitude),
                    Number(journalGeofenceConfig.longitude),
                    lat,
                    lng
                );

                journalGpsState = {
                    ready: true,
                    withinRadius: dist <= Number(journalGeofenceConfig.radius_meters),
                    distance: dist,
                    error: null,
                };
                updateJournalFormState();
            },
            (err) => {
                journalGpsState = {
                    ready: false,
                    withinRadius: false,
                    distance: null,
                    error: `Akses GPS ditolak/gagal (${err.message}). Aktifkan izin lokasi lalu klik Muat Ulang.`,
                };
                updateJournalFormState();
            },
            { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 }
        );
    }

    function refreshImportSourceOptions(selectId = 'journal-import-source', targetCourseClassId = null, preselectJournalId = null) {
        const importSelect = document.getElementById(selectId);
        if (!importSelect) {
            return;
        }

        const chosenClassId = targetCourseClassId ?? (document.getElementById('journal-course-class-id')?.value || '');
        const chosenMeta = chosenClassId ? journalClassMeta[chosenClassId] : null;
        const chosenSubjectId = chosenMeta ? chosenMeta.subject_id : null;

        const candidates = importableJournals
            .filter((item) => !chosenClassId || String(item.course_class_id) !== String(chosenClassId))
            .sort((a, b) => {
                const aSameSubject = chosenSubjectId && String(a.subject_id) === String(chosenSubjectId) ? 0 : 1;
                const bSameSubject = chosenSubjectId && String(b.subject_id) === String(chosenSubjectId) ? 0 : 1;
                return aSameSubject - bSameSubject;
            });

        importSelect.innerHTML = '<option value="">-- Pilih jurnal dari kelas lain untuk diimpor --</option>';
        candidates.forEach((item) => {
            const opt = document.createElement('option');
            opt.value = item.id;
            const prefix = chosenSubjectId && String(item.subject_id) === String(chosenSubjectId) ? '⭐ ' : '';
            opt.textContent = `${prefix}${item.subject_name} (${item.class_name}) • Pertemuan #${item.meeting_number} • ${item.date_label} — ${item.topic}`;
            if (preselectJournalId && String(preselectJournalId) === String(item.id)) {
                opt.selected = true;
            }
            importSelect.appendChild(opt);
        });
    }

    function applySelectedJournalImport(mode = 'create', explicitJournalId = null) {
        const isEdit = mode === 'edit';
        const sourceId = explicitJournalId ?? document.getElementById(isEdit ? 'edit-journal-import-source' : 'journal-import-source')?.value;
        const source = importableJournals.find((item) => String(item.id) === String(sourceId));
        if (!source) {
            return;
        }

        const prefix = isEdit ? 'edit-journal-' : 'journal-';
        const formId = isEdit ? 'form-edit-journal' : 'form-create-journal';

        if (!isEdit) {
            const importedInput = document.getElementById('journal-imported-from-id');
            if (importedInput) importedInput.value = source.id;
        }

        const meetingEl = document.getElementById(`${prefix}meeting-number`);
        const topicEl = document.getElementById(`${prefix}topic`);
        const activitiesEl = document.getElementById(`${prefix}teaching-activities`);
        const dynamicsEl = document.getElementById(`${prefix}dynamics-notes`);
        const followUpEl = document.getElementById(`${prefix}follow-up-action`);

        if (meetingEl) meetingEl.value = source.meeting_number || 1;
        if (topicEl) topicEl.value = source.topic || '';
        if (activitiesEl) activitiesEl.value = source.teaching_activities || '';
        if (dynamicsEl) dynamicsEl.value = source.classroom_dynamics_notes || '';
        if (followUpEl) followUpEl.value = source.follow_up_action || '';

        const statusValue = source.learning_achievement_status || 'TERCAPAI';
        const formEl = document.getElementById(formId);
        if (formEl) {
            const radio = formEl.querySelector(`input[name="learning_achievement_status"][value="${statusValue}"]`);
            if (radio) radio.checked = true;
        }

        const feedbackEl = document.getElementById(isEdit ? 'edit-journal-import-feedback' : 'journal-import-feedback');
        if (feedbackEl) {
            feedbackEl.textContent = `✓ Materi & aktivitas diimpor dari ${source.subject_name} (${source.class_name}) Pertemuan #${source.meeting_number}. Silakan edit kembali jika ada penyesuaian.`;
            feedbackEl.classList.remove('hidden');
        }
    }

    function openImportJournalToNew(sourceJournalId) {
        openJournalModal(null, sourceJournalId);
    }

    function openEditJournalModal(journalId) {
        const jrn = editableJournalsMap[journalId];
        if (!jrn) {
            return;
        }

        const formEl = document.getElementById('form-edit-journal');
        if (formEl) {
            formEl.action = jrn.update_url;
        }

        const subtitleEl = document.getElementById('edit-journal-subtitle');
        if (subtitleEl) {
            subtitleEl.textContent = `${jrn.subject_name} • ${jrn.class_name} (${jrn.date_label})`;
        }

        const setVal = (id, val) => {
            const el = document.getElementById(id);
            if (el) el.value = val ?? '';
        };

        setVal('edit-journal-date', jrn.date_label);
        setVal('edit-journal-time-slot', jrn.time_slot);
        setVal('edit-journal-meeting-number', jrn.meeting_number || 1);
        setVal('edit-journal-topic', jrn.topic);
        setVal('edit-journal-teaching-activities', jrn.teaching_activities);
        setVal('edit-journal-hadir-count', jrn.hadir_count ?? 0);
        setVal('edit-journal-sakit-count', jrn.sakit_count ?? 0);
        setVal('edit-journal-izin-count', jrn.izin_count ?? 0);
        setVal('edit-journal-alfa-count', jrn.alfa_count ?? 0);
        setVal('edit-journal-dynamics-notes', jrn.classroom_dynamics_notes);
        setVal('edit-journal-follow-up-action', jrn.follow_up_action);

        if (formEl) {
            const radio = formEl.querySelector(`input[name="learning_achievement_status"][value="${jrn.learning_achievement_status || 'TERCAPAI'}"]`);
            if (radio) radio.checked = true;
        }

        const editFeedback = document.getElementById('edit-journal-import-feedback');
        if (editFeedback) editFeedback.classList.add('hidden');

        refreshImportSourceOptions('edit-journal-import-source', jrn.course_class_id);
        openModal('modalEditJournal');
    }

    function openJournalModal(preselectClassId = null, preselectImportJournalId = null) {
        const selectEl = document.getElementById('journal-course-class-id');
        if (selectEl && preselectClassId) {
            selectEl.value = String(preselectClassId);
        } else if (selectEl && preselectImportJournalId) {
            const source = importableJournals.find((item) => String(item.id) === String(preselectImportJournalId));
            if (source) {
                const candidateClass = Object.values(journalClassMeta).find((meta) =>
                    String(meta.subject_id) === String(source.subject_id) && String(meta.id) !== String(source.course_class_id)
                );
                if (candidateClass) {
                    selectEl.value = String(candidateClass.id);
                }
            }
        }

        const feedbackEl = document.getElementById('journal-import-feedback');
        if (feedbackEl) feedbackEl.classList.add('hidden');

        const importedInput = document.getElementById('journal-imported-from-id');
        if (importedInput && !preselectImportJournalId) {
            importedInput.value = '';
        }

        refreshImportSourceOptions('journal-import-source', selectEl ? selectEl.value : null, preselectImportJournalId);
        if (preselectImportJournalId) {
            applySelectedJournalImport('create', preselectImportJournalId);
        }

        openModal('modalCreateJournal');
        updateJournalFormState();
        refreshJournalGps();
    }

    function openModal(id) {
        const el = document.getElementById(id);
        if (el) el.classList.remove('hidden');
    }
    function closeModal(id) {
        const el = document.getElementById(id);
        if (el) el.classList.add('hidden');
    }

    document.addEventListener('DOMContentLoaded', () => {
        refreshImportSourceOptions('journal-import-source');
        updateJournalFormState();
        setInterval(updateJournalFormState, 15000);
    });
</script>
@endsection

