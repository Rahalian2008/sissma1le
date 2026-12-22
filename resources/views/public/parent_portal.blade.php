<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-950 text-slate-100">
@php
    $resolvedPortalLogoUrl = $portalLogoUrl
        ?? ($schoolLogoUrl
        ?? ($appLogoUrl
        ?? (!empty($schoolSetting?->logo_path) ? asset('storage/' . ltrim($schoolSetting->logo_path, '/')) : null)));
    $resolvedFaviconUrl = $resolvedPortalLogoUrl ?: ($schoolFaviconUrl ?? asset('images/logo.png'));
@endphp
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Orang Tua Siswa - {{ $student ? $student->name . ' | ' : '' }}{{ $schoolName }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="{{ $resolvedFaviconUrl }}">
    <link rel="shortcut icon" href="{{ $resolvedFaviconUrl }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }
        @media print {
            header, .no-print-portal, footer { display: none !important; }
            body { background: #ffffff !important; color: #0f172a !important; }
        }
    </style>
</head>
<body class="min-h-full flex flex-col bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 text-slate-100">

    <!-- Top Navigation Bar -->
    <header class="border-b border-slate-800/80 bg-slate-900/75 backdrop-blur-xl sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-indigo-500 to-emerald-400 p-0.5 shadow-md shadow-indigo-500/20 shrink-0">
                    <div class="w-full h-full bg-slate-950 rounded-[10px] flex items-center justify-center text-white font-black text-sm overflow-hidden">
                        @if(!empty($resolvedPortalLogoUrl))
                            <img src="{{ $resolvedPortalLogoUrl }}" alt="Logo {{ $schoolName }}" class="w-full h-full object-contain p-0.5 rounded-[10px]">
                        @else
                            1LE
                        @endif
                    </div>
                </div>
                <div class="min-w-0">
                    <h1 class="text-sm font-extrabold text-white tracking-tight flex items-center gap-1.5 flex-wrap">
                        <span>Portal Orang Tua</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                            Tanpa Login
                        </span>
                    </h1>
                    <p class="text-[11px] text-slate-400 truncate">{{ $schoolName }} &bull; SIS-SMA1LE Terpadu</p>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('portal.select') }}" class="hidden sm:inline-flex px-3 py-1.5 rounded-xl bg-slate-800/70 hover:bg-slate-700/80 text-slate-300 text-xs font-semibold border border-slate-700 transition">
                    Portal Utama
                </a>
                <a href="{{ route('login') }}" class="px-3.5 py-1.5 rounded-xl bg-indigo-600/80 hover:bg-indigo-500 text-white text-xs font-bold border border-indigo-500/40 flex items-center gap-1.5 transition">
                    <span>Login Sekolah</span>
                    <span>&rarr;</span>
                </a>
            </div>
        </div>
    </header>

    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-6">

        <!-- Search Bar Card -->
        <div class="no-print-portal relative overflow-hidden bg-slate-900/90 border border-slate-800 rounded-3xl p-5 sm:p-7 shadow-2xl backdrop-blur-xl">
            <div class="absolute -right-12 -top-12 w-60 h-60 rounded-full bg-indigo-500/10 blur-3xl pointer-events-none"></div>
            <div class="relative z-10 max-w-2xl mx-auto text-center mb-5">
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-indigo-500/20 text-indigo-300 border border-indigo-500/30 inline-flex items-center gap-1.5 mb-2">
                    <span>👨‍👩‍👧</span> Pemantauan Perkembangan Ananda Real-Time
                </span>
                <h2 class="text-xl sm:text-2xl font-black text-white">Pantau Kehadiran, Perizinan, Akademik &amp; Karakter Anak</h2>
                <p class="text-xs sm:text-sm text-slate-400 mt-1.5 leading-relaxed">
                    Masukkan nomor <strong>NISN</strong> ananda untuk melihat presensi harian (foto &amp; peta lokasi), izin keluar/pulang cepat, tugas LMS &amp; ujian CBT{{ ($isKurnasPublishedToStudents ?? true) ? ', Rapor Kurnas' : '' }}, ibadah/tahfidz/tadarus, konseling BK, hingga aktivitas literasi secara langsung.
                </p>
            </div>

            <form action="{{ route('parent.portal') }}" method="GET" class="relative z-10 max-w-xl mx-auto">
                <div class="flex flex-col sm:flex-row items-center gap-2.5">
                    <div class="relative w-full">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2" />
                            </svg>
                        </div>
                        <input type="text" name="nisn" value="{{ $nisn }}" required autofocus
                            placeholder="Ketik 10 Digit NISN Siswa (Contoh: 0089234811)"
                            class="w-full pl-11 pr-4 py-3.5 bg-slate-950/90 border border-slate-700 rounded-2xl text-sm sm:text-base font-bold text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 transition tracking-wide">
                    </div>
                    <button type="submit"
                        class="w-full sm:w-auto px-6 py-3.5 bg-gradient-to-r from-indigo-600 to-emerald-600 hover:from-indigo-500 hover:to-emerald-500 text-white font-extrabold rounded-2xl shadow-lg shadow-indigo-600/30 transition shrink-0 flex items-center justify-center gap-2 text-sm cursor-pointer">
                        <span>🔍 Buka Portal</span>
                    </button>
                </div>
                <div class="flex items-center justify-center gap-4 mt-2.5 text-[11px] text-slate-400">
                    <span>💡 Tidak tahu NISN? Cek kartu pelajar, raport, atau hubungi Wali Kelas</span>
                </div>
            </form>
        </div>

        @if($errorMessage)
            <div class="p-4 bg-rose-500/10 border border-rose-500/30 rounded-2xl text-rose-300 text-xs sm:text-sm flex items-start gap-3">
                <span class="text-lg">⚠️</span>
                <div class="flex-1">
                    <div class="font-bold">Data Siswa Tidak Ditemukan</div>
                    <div class="mt-0.5 text-rose-300/90">{{ $errorMessage }}</div>
                </div>
            </div>
        @endif

        @if(! $student && ! $errorMessage)
            <!-- Panduan Informasi yang Didapatkan Orang Tua -->
            <div class="bg-slate-900/75 border border-slate-800 rounded-3xl p-5 sm:p-7 space-y-5">
                <div class="text-center max-w-2xl mx-auto">
                    <h3 class="text-base sm:text-lg font-black text-white">Informasi Penting yang Dapat Dipantau Orang Tua</h3>
                    <p class="text-xs text-slate-400 mt-1">Seluruh layanan pemantauan terbaru di SIS-SMA1LE terintegrasi dalam satu tampilan tanpa perlu kata sandi.</p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 text-xs">
                    <div class="p-4 rounded-2xl bg-slate-950/70 border border-slate-800 space-y-1.5">
                        <div class="text-indigo-400 font-black flex items-center gap-2"><span>📍</span> Presensi &amp; Keamanan Gerbang</div>
                        <p class="text-slate-400 leading-relaxed">Jam masuk/pulang real-time dengan foto selfie &amp; lokasi, rekap kehadiran per periode, serta status izin keluar sekolah &amp; pulang cepat (termasuk verifikasi Pos Satpam).</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-slate-950/70 border border-slate-800 space-y-1.5">
                        <div class="text-violet-400 font-black flex items-center gap-2"><span>💻</span> LMS, Jadwal KBM{{ ($isKurnasPublishedToStudents ?? true) ? ', CBT &amp; Rapor' : ' &amp; CBT' }}</div>
                        <p class="text-slate-400 leading-relaxed">Pantau Jadwal KBM resmi kelas, presensi mapel &amp; refleksi LMS, tugas, nilai kuis &amp; CBT, serta program remedial{{ ($isKurnasPublishedToStudents ?? true) ? ' dan Rapor Kurnas (Mapel, Kokurikuler, Ekskul, Catatan Wali Kelas &amp; SNBP)' : '' }}.</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-slate-950/70 border border-slate-800 space-y-1.5">
                        <div class="text-emerald-400 font-black flex items-center gap-2"><span>🕌</span> 7 KAIH, Ibadah, Tahfidz &amp; Tadarus</div>
                        <p class="text-slate-400 leading-relaxed">Jurnal harian 7 Kebiasaan Anak Hebat, absensi Shalat Dhuha, Dzuhur/Jum'at, Keputrian, progres 37 surat Tahfidz Juz 30, dan bacaan Tadarus Al-Qur'an terverifikasi.</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-slate-950/70 border border-slate-800 space-y-1.5">
                        <div class="text-amber-400 font-black flex items-center gap-2"><span>🏆</span> Prestasi, Peringkat &amp; Beasiswa PIP</div>
                        <p class="text-slate-400 leading-relaxed">Peringkat apresiasi positif se-sekolah &amp; se-kelas, daftar piagam prestasi terverifikasi, serta informasi kepesertaan Beasiswa / Program Indonesia Pintar (PIP).</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-slate-950/70 border border-slate-800 space-y-1.5">
                        <div class="text-fuchsia-400 font-black flex items-center gap-2"><span>🧠</span> Bimbingan Konseling &amp; Psikotes</div>
                        <p class="text-slate-400 leading-relaxed">Informasi pemanggilan orang tua, kunjungan rumah, sesi konseling BK, pelanggaran tata tertib beserta poin pembinaan, hasil psikotes bakat minat (RIASEC), serta kontak WA Wali Kelas &amp; BK.</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-slate-950/70 border border-slate-800 space-y-1.5">
                        <div class="text-cyan-400 font-black flex items-center gap-2"><span>📚</span> Perpustakaan &amp; Ekstrakurikuler</div>
                        <p class="text-slate-400 leading-relaxed">Kunjungan ruang pustaka, pinjaman buku &amp; pengingat jatuh tempo pengembalian, serta keanggotaan dan kehadiran latihan ekstrakurikuler sekolah.</p>
                    </div>
                </div>
            </div>
        @endif

        @if($student)
            @php
                $completedHabitsCount = $todayHabitLogs->where('is_completed', true)->count();
                $habitPct = count($habits) > 0 ? round(($completedHabitsCount / count($habits)) * 100) : 0;
                $permitTotalCount = $schoolExitPermits->count() + $earlyLeaveRequests->count();
            @endphp

            <!-- Student Identity & Positive Ranking Card -->
            <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 rounded-3xl p-5 sm:p-7 border border-indigo-900/50 shadow-xl space-y-4">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5">
                    <div class="flex items-start sm:items-center gap-4 min-w-0">
                        <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-gradient-to-tr from-indigo-500 to-emerald-400 p-1 shrink-0 shadow-lg shadow-indigo-500/30">
                            @if(!empty($student->photo))
                                <img src="{{ asset('storage/' . $student->photo) }}" alt="{{ $student->name }}" class="w-full h-full object-cover rounded-[12px]">
                            @else
                                <div class="w-full h-full bg-slate-900 rounded-[12px] flex items-center justify-center font-black text-xl sm:text-2xl text-white">
                                    {{ strtoupper(substr($student->name, 0, 2)) }}
                                </div>
                            @endif
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="px-2.5 py-0.5 rounded-full bg-indigo-500/25 text-indigo-200 text-[11px] font-bold border border-indigo-500/40">
                                    Kelas {{ $student->schoolClass?->name ?? 'Belum ada kelas' }}
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 text-[11px] font-semibold border border-emerald-500/30">
                                    ● Siswa Aktif
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full bg-amber-500/20 text-amber-300 text-[11px] font-extrabold border border-amber-500/40">
                                    🏅 Peringkat #{{ $overallRank }} Se-Sekolah ({{ $totalStudentsCount }} Siswa)
                                </span>
                                @if($classStudentsCount > 0)
                                    <span class="px-2.5 py-0.5 rounded-full bg-sky-500/20 text-sky-300 text-[11px] font-bold border border-sky-500/30">
                                        Peringkat #{{ $classRank }} Se-Kelas
                                    </span>
                                @endif
                                @if($student->is_pip || $scholarships->isNotEmpty())
                                    <span class="px-2.5 py-0.5 rounded-full bg-teal-500/20 text-teal-300 text-[11px] font-bold border border-teal-500/30">
                                        🎓 Penerima PIP / Beasiswa
                                    </span>
                                @endif
                            </div>

                            <h2 class="text-xl sm:text-2xl font-black text-white mt-1.5">{{ $student->name }}</h2>

                            <div class="flex items-center gap-x-3 gap-y-1 text-xs text-slate-300 mt-1 flex-wrap">
                                <span>NISN: <strong>{{ $student->nisn }}</strong></span>
                                <span>&bull;</span>
                                <span>NIS: <strong>{{ $student->nis }}</strong></span>
                                @if($student->academicYear)
                                    <span>&bull;</span>
                                    <span>Tahun Ajaran: <strong>{{ $student->academicYear->name }} ({{ $student->academicYear->semester }})</strong></span>
                                @endif
                                @if($homeroomTeacher)
                                    <span>&bull;</span>
                                    <span>Wali Kelas: <strong>{{ $homeroomTeacher->name }}</strong></span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="no-print-portal flex flex-wrap items-center gap-2 shrink-0">
                        @if($homeroomTeacher && $homeroomTeacher->phone)
                            <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $homeroomTeacher->phone) }}" target="_blank" class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-bold flex items-center gap-1.5 transition">
                                <span>💬 WA Wali Kelas</span>
                            </a>
                        @endif
                        @if($bkCounselor && $bkCounselor->phone)
                            <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $bkCounselor->phone) }}" target="_blank" class="px-3.5 py-2 bg-fuchsia-600 hover:bg-fuchsia-500 text-white rounded-xl text-xs font-bold flex items-center gap-1.5 transition">
                                <span>💬 Konsultasi BK</span>
                            </a>
                        @endif
                        <a href="{{ route('parent.portal') }}" class="px-3.5 py-2 bg-slate-800 hover:bg-slate-700 text-slate-200 rounded-xl text-xs font-bold border border-slate-700 transition">
                            ✕ Ganti Siswa
                        </a>
                        <button type="button" onclick="window.print()" class="px-3.5 py-2 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl text-xs font-bold transition flex items-center gap-1.5 shadow-md shadow-indigo-600/30 cursor-pointer">
                            <span>🖨️ Cetak Ringkasan</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Live Parent Alerts Banner (Pemberitahuan Penting Hari Ini untuk Orang Tua) -->
            @if(!empty($parentAlerts))
                <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-4 sm:p-5 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-xs font-black uppercase tracking-wider text-amber-300 flex items-center gap-2">
                            <span>🔔</span> Pemberitahuan &amp; Hal Penting yang Perlu Diketahui Orang Tua
                        </h3>
                        <span class="text-[11px] text-slate-400">Klik kartu untuk membuka detail</span>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2.5">
                        @foreach($parentAlerts as $alert)
                            @php
                                $toneStyle = match ($alert['tone']) {
                                    'danger' => 'bg-rose-950/40 border-rose-500/40 text-rose-200 hover:border-rose-400',
                                    'warning' => 'bg-amber-950/35 border-amber-500/40 text-amber-200 hover:border-amber-400',
                                    default => 'bg-sky-950/35 border-sky-500/40 text-sky-200 hover:border-sky-400',
                                };
                            @endphp
                            <button type="button" onclick="switchPortalTab('{{ $alert['tab'] }}')"
                                class="text-left p-3 rounded-2xl border {{ $toneStyle }} transition cursor-pointer flex items-start gap-2.5">
                                <span class="text-lg leading-none mt-0.5">{{ $alert['icon'] }}</span>
                                <div class="min-w-0">
                                    <div class="text-xs font-extrabold text-white">{{ $alert['title'] }}</div>
                                    <div class="text-[11px] opacity-90 mt-0.5 leading-snug">{{ $alert['detail'] }}</div>
                                </div>
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Real-time Presence Card (Masuk & Pulang + Status Izin Keluar/Pulang Cepat Hari Ini) -->
            <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-5 sm:p-6 shadow-xl">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4 pb-3 border-b border-slate-800">
                    <div>
                        <h3 class="text-sm font-black text-white uppercase tracking-wider flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            Presensi Hari Ini ({{ \Carbon\Carbon::today('Asia/Jakarta')->translatedFormat('l, d F Y') }})
                        </h3>
                        <p class="text-xs text-slate-400 mt-0.5">Pemantauan kedatangan, kepulangan &amp; keamanan siswa di gerbang sekolah</p>
                    </div>
                    <div class="flex items-center gap-2 flex-wrap">
                        @if($todayAttendance)
                            <span class="px-3 py-1 rounded-xl text-xs font-extrabold {{ $todayAttendance->status === 'HADIR' ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30' : ($todayAttendance->status === 'TERLAMBAT' ? 'bg-amber-500/20 text-amber-400 border border-amber-500/30' : 'bg-blue-500/20 text-blue-400 border border-blue-500/30') }}">
                                STATUS: {{ $todayAttendance->status }}
                            </span>
                            @if($todayAttendance->is_early_leave)
                                <span class="px-3 py-1 rounded-xl text-xs font-extrabold bg-amber-500/25 text-amber-300 border border-amber-500/40">
                                    ⚡ PULANG CEPAT
                                </span>
                            @endif
                        @else
                            <span class="px-3 py-1 rounded-xl text-xs font-bold bg-amber-500/20 text-amber-400 border border-amber-500/30">
                                BELUM ADA REKAMAN HARI INI
                            </span>
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Sesi 1: Presensi Masuk -->
                    <div class="bg-slate-950/60 border border-slate-800 rounded-2xl p-4 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-3">
                                <span class="text-xs font-bold text-indigo-400 uppercase tracking-wider flex items-center gap-1.5">
                                    <span>🌅</span> SESI 1: PRESENSI MASUK
                                </span>
                                @if($todayAttendance)
                                    <span class="text-[11px] font-bold px-2 py-0.5 rounded-md bg-slate-800 text-slate-300">
                                        {{ $todayAttendance->method }}
                                    </span>
                                @endif
                            </div>

                            @if($todayAttendance)
                                <div class="flex items-center gap-4">
                                    <div class="text-3xl font-black text-white">
                                        {{ $todayAttendance->time ? substr($todayAttendance->time, 0, 5) : '--:--' }} <span class="text-xs font-normal text-slate-400">WIB</span>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-md text-xs font-extrabold {{ $todayAttendance->status === 'HADIR' ? 'bg-emerald-500 text-white' : ($todayAttendance->status === 'TERLAMBAT' ? 'bg-amber-500 text-white' : 'bg-blue-500 text-white') }}">
                                        {{ $todayAttendance->status }}
                                    </span>
                                </div>
                                <div class="mt-3 pt-3 border-t border-slate-800/80 flex items-center justify-between text-xs">
                                    <div class="text-slate-400 flex items-center gap-2 flex-wrap">
                                        @if($todayAttendance->selfie_path)
                                            <a href="{{ asset('storage/' . $todayAttendance->selfie_path) }}" target="_blank" class="px-2 py-1 bg-slate-800 hover:bg-slate-700 text-indigo-300 rounded-lg font-semibold flex items-center gap-1 transition">
                                                <span>📷</span> Lihat Foto Masuk
                                            </a>
                                        @else
                                            <span class="text-[11px] text-slate-500">Tanpa Foto Masuk</span>
                                        @endif
                                        @if($todayAttendance->latitude && $todayAttendance->longitude)
                                            <a href="https://www.google.com/maps?q={{ $todayAttendance->latitude }},{{ $todayAttendance->longitude }}" target="_blank" class="px-2 py-1 bg-slate-800 hover:bg-slate-700 text-emerald-300 rounded-lg font-semibold flex items-center gap-1 transition">
                                                <span>📍</span> Peta Lokasi
                                            </a>
                                        @endif
                                    </div>
                                    <span class="text-[11px] text-slate-400">Tercatat di sistem</span>
                                </div>
                            @else
                                <div class="py-4 text-center text-slate-400 text-xs">
                                    <p class="font-semibold text-slate-300">Belum ada rekaman presensi masuk</p>
                                    <p class="text-[11px] text-slate-400 mt-1">Anak Anda belum melakukan scan RFID/QR, selfie, atau diabsen guru hari ini.</p>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Sesi 2: Presensi Pulang -->
                    <div class="bg-slate-950/60 border border-slate-800 rounded-2xl p-4 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-3">
                                <span class="text-xs font-bold text-amber-400 uppercase tracking-wider flex items-center gap-1.5">
                                    <span>🌇</span> SESI 2: PRESENSI PULANG
                                </span>
                                @if($todayAttendance && $todayAttendance->out_method)
                                    <span class="text-[11px] font-bold px-2 py-0.5 rounded-md bg-slate-800 text-slate-300">
                                        {{ $todayAttendance->out_method }}
                                    </span>
                                @endif
                            </div>

                            @if($todayAttendance && $todayAttendance->time_out)
                                <div class="flex items-center gap-4">
                                    <div class="text-3xl font-black text-white">
                                        {{ substr($todayAttendance->time_out, 0, 5) }} <span class="text-xs font-normal text-slate-400">WIB</span>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-md text-xs font-extrabold bg-blue-500 text-white">
                                        SUDAH PULANG
                                    </span>
                                </div>
                                <div class="mt-3 pt-3 border-t border-slate-800/80 flex items-center justify-between text-xs">
                                    <div class="text-slate-400 flex items-center gap-2 flex-wrap">
                                        @if($todayAttendance->out_selfie_path)
                                            <a href="{{ asset('storage/' . $todayAttendance->out_selfie_path) }}" target="_blank" class="px-2 py-1 bg-slate-800 hover:bg-slate-700 text-indigo-300 rounded-lg font-semibold flex items-center gap-1 transition">
                                                <span>📷</span> Lihat Foto Pulang
                                            </a>
                                        @else
                                            <span class="text-[11px] text-slate-500">Tanpa Foto Pulang</span>
                                        @endif
                                        @if($todayAttendance->out_latitude && $todayAttendance->out_longitude)
                                            <a href="https://www.google.com/maps?q={{ $todayAttendance->out_latitude }},{{ $todayAttendance->out_longitude }}" target="_blank" class="px-2 py-1 bg-slate-800 hover:bg-slate-700 text-emerald-300 rounded-lg font-semibold flex items-center gap-1 transition">
                                                <span>📍</span> Peta Pulang
                                            </a>
                                        @endif
                                    </div>
                                    <span class="text-[11px] text-slate-400">Tercatat di sistem</span>
                                </div>
                            @else
                                <div class="py-4 text-center text-slate-400 text-xs">
                                    <p class="font-semibold text-slate-300">Belum ada rekaman presensi pulang</p>
                                    <p class="text-[11px] text-slate-400 mt-1">Siswa belum melakukan presensi kepulangan sekolah hari ini.</p>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- 5 Summary Indicator Cards (Overview Cepat SIS-SMA1LE) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                <div class="bg-slate-900/90 border border-slate-800 p-4 rounded-3xl shadow-lg">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Kehadiran ({{ $attPeriod }})</span>
                        <span class="w-7 h-7 rounded-xl bg-indigo-500/20 text-indigo-400 flex items-center justify-center text-xs font-bold border border-indigo-500/30">📅</span>
                    </div>
                    <div class="text-2xl font-black text-indigo-300 mt-2.5">{{ $attStats['rate'] ?? 0 }}%</div>
                    <p class="text-[11px] text-slate-400 mt-0.5">{{ ($attStats['hadir'] ?? 0) + ($attStats['terlambat'] ?? 0) }} hadir / {{ $attStats['total'] ?? 0 }} hari</p>
                </div>

                <div class="bg-slate-900/90 border border-slate-800 p-4 rounded-3xl shadow-lg">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Prestasi Terverifikasi</span>
                        <span class="w-7 h-7 rounded-xl bg-amber-500/20 text-amber-400 flex items-center justify-center text-xs font-bold border border-amber-500/30">★</span>
                    </div>
                    <div class="text-2xl font-black text-amber-400 mt-2.5">{{ $student->totalAchievementPoints() }} Poin</div>
                    <p class="text-[11px] text-slate-400 mt-0.5 truncate">{{ $student->reward_status['level'] }}</p>
                </div>

                <div class="bg-slate-900/90 border border-slate-800 p-4 rounded-3xl shadow-lg">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Kedisiplinan</span>
                        <span class="w-7 h-7 rounded-xl bg-rose-500/20 text-rose-400 flex items-center justify-center text-xs font-bold border border-rose-500/30">!</span>
                    </div>
                    <div class="text-2xl font-black text-rose-400 mt-2.5">{{ $student->totalViolationPoints() }} Poin</div>
                    <p class="text-[11px] text-slate-400 mt-0.5 truncate">{{ $student->guidance_status['level'] }}</p>
                </div>

                <div class="bg-slate-900/90 border border-slate-800 p-4 rounded-3xl shadow-lg">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">7 Kebiasaan Hari Ini</span>
                        <span class="w-7 h-7 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center text-xs font-bold border border-emerald-500/30">✓</span>
                    </div>
                    <div class="text-2xl font-black text-emerald-400 mt-2.5">{{ $completedHabitsCount }}/{{ count($habits) }}</div>
                    <div class="w-full bg-slate-800 h-1.5 rounded-full mt-1.5 overflow-hidden">
                        <div class="bg-emerald-500 h-full rounded-full" style="width: {{ $habitPct }}%"></div>
                    </div>
                </div>

                <div class="bg-slate-900/90 border border-slate-800 p-4 rounded-3xl shadow-lg">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">LMS &amp; Tadarus</span>
                        <span class="w-7 h-7 rounded-xl bg-cyan-500/20 text-cyan-400 flex items-center justify-center text-xs font-bold border border-cyan-500/30">📖</span>
                    </div>
                    <div class="text-2xl font-black text-cyan-300 mt-2.5">{{ $lmsStats['submitted'] }}/{{ $lmsStats['total_assignments'] }} <span class="text-xs font-bold text-slate-400">Tugas</span></div>
                    <p class="text-[11px] text-emerald-300 mt-0.5">Tadarus: {{ number_format($tadarusStats['total_ayahs'] ?? 0) }} Ayat</p>
                </div>
            </div>

            <!-- Main Tabbed Workspace (Pure Vanilla JS Switching) -->
            <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-5 sm:p-7 shadow-xl">
                <!-- Quick Action Button from Hero -->
                <div class="no-print-portal border-b border-slate-800 pb-5 space-y-3.5">
                    <!-- Grup 1: Kehadiran, Perizinan & Karakter -->
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400 flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-indigo-400"></span>
                                Kehadiran, Keamanan &amp; Karakter
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" onclick="switchPortalTab('attendance')" data-portal-tab-btn="attendance"
                                class="px-3.5 py-2 rounded-xl text-xs sm:text-sm whitespace-nowrap transition flex items-center gap-2 border cursor-pointer {{ $activeTab === 'attendance' ? 'bg-indigo-600 text-white font-extrabold shadow-md border-transparent' : 'bg-slate-800/80 text-slate-300 font-medium border-slate-700/60 hover:text-white' }}">
                                <span>📅 Riwayat Presensi</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] bg-white/20 text-white font-bold">{{ $periodAttendances->count() }}</span>
                            </button>

                            <button type="button" onclick="switchPortalTab('permits')" data-portal-tab-btn="permits"
                                class="px-3.5 py-2 rounded-xl text-xs sm:text-sm whitespace-nowrap transition flex items-center gap-2 border cursor-pointer {{ $activeTab === 'permits' ? 'bg-sky-600 text-white font-extrabold shadow-md border-transparent' : 'bg-slate-800/80 text-slate-300 font-medium border-slate-700/60 hover:text-white' }}">
                                <span>🚪 Izin Keluar &amp; Pulang Cepat</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] bg-white/20 text-white font-bold">{{ $permitTotalCount }}</span>
                            </button>

                            <button type="button" onclick="switchPortalTab('habits')" data-portal-tab-btn="habits"
                                class="px-3.5 py-2 rounded-xl text-xs sm:text-sm whitespace-nowrap transition flex items-center gap-2 border cursor-pointer {{ $activeTab === 'habits' ? 'bg-emerald-600 text-white font-extrabold shadow-md border-transparent' : 'bg-slate-800/80 text-slate-300 font-medium border-slate-700/60 hover:text-white' }}">
                                <span>🌱 7 Kebiasaan Anak Hebat</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] bg-white/20 text-white font-bold">{{ $completedHabitsCount }}/{{ count($habits) }}</span>
                            </button>

                            <button type="button" onclick="switchPortalTab('achievements')" data-portal-tab-btn="achievements"
                                class="px-3.5 py-2 rounded-xl text-xs sm:text-sm whitespace-nowrap transition flex items-center gap-2 border cursor-pointer {{ $activeTab === 'achievements' ? 'bg-amber-600 text-white font-extrabold shadow-md border-transparent' : 'bg-slate-800/80 text-slate-300 font-medium border-slate-700/60 hover:text-white' }}">
                                <span>🏆 Prestasi &amp; Beasiswa</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] bg-white/20 text-white font-bold">{{ $achievements->count() }}</span>
                            </button>

                            <button type="button" onclick="switchPortalTab('violations')" data-portal-tab-btn="violations"
                                class="px-3.5 py-2 rounded-xl text-xs sm:text-sm whitespace-nowrap transition flex items-center gap-2 border cursor-pointer {{ $activeTab === 'violations' ? 'bg-rose-600 text-white font-extrabold shadow-md border-transparent' : 'bg-slate-800/80 text-slate-300 font-medium border-slate-700/60 hover:text-white' }}">
                                <span>📋 Tata Tertib</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] bg-white/20 text-white font-bold">{{ $violations->count() }}</span>
                            </button>
                        </div>
                    </div>

                    <!-- Grup 2: Akademik LMS, Ujian CBT, Ibadah, BK & Ekstra -->
                    <div class="pt-2.5 border-t border-slate-800/80">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400 flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-teal-400"></span>
                                Pembelajaran, Kerohanian, BK &amp; Literasi
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" onclick="switchPortalTab('lms')" data-portal-tab-btn="lms"
                                class="px-3.5 py-2 rounded-xl text-xs sm:text-sm whitespace-nowrap transition flex items-center gap-2 border cursor-pointer {{ $activeTab === 'lms' ? 'bg-indigo-600 text-white font-extrabold shadow-md border-transparent' : 'bg-slate-800/80 text-slate-300 font-medium border-slate-700/60 hover:text-white' }}">
                                <span>💻 LMS, Tugas, CBT &amp; Remedial</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] bg-white/20 text-white font-bold">{{ $lmsStats['total_assignments'] + $cbtSessions->count() }}</span>
                            </button>

                            <button type="button" onclick="switchPortalTab('worship')" data-portal-tab-btn="worship"
                                class="px-3.5 py-2 rounded-xl text-xs sm:text-sm whitespace-nowrap transition flex items-center gap-2 border cursor-pointer {{ $activeTab === 'worship' ? 'bg-teal-600 text-white font-extrabold shadow-md border-transparent' : 'bg-slate-800/80 text-slate-300 font-medium border-slate-700/60 hover:text-white' }}">
                                <span>🕌 Ibadah &amp; Tahfidz</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] bg-white/20 text-white font-bold">{{ $completedSurahsCount ?? 0 }}/{{ $targetSurahsCount ?? 37 }}</span>
                            </button>

                            <button type="button" onclick="switchPortalTab('tadarus')" data-portal-tab-btn="tadarus"
                                class="px-3.5 py-2 rounded-xl text-xs sm:text-sm whitespace-nowrap transition flex items-center gap-2 border cursor-pointer {{ $activeTab === 'tadarus' ? 'bg-emerald-600 text-white font-extrabold shadow-md border-transparent' : 'bg-slate-800/80 text-slate-300 font-medium border-slate-700/60 hover:text-white' }}">
                                <span>📖 Tadarus Al-Qur'an</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] bg-white/20 text-white font-bold">{{ number_format($tadarusStats['total_ayahs'] ?? 0) }} Ayat</span>
                            </button>

                            @if($isKurnasPublishedToStudents ?? true)
                                <button type="button" onclick="switchPortalTab('kurnas')" data-portal-tab-btn="kurnas"
                                    class="px-3.5 py-2 rounded-xl text-xs sm:text-sm whitespace-nowrap transition flex items-center gap-2 border cursor-pointer {{ $activeTab === 'kurnas' ? 'bg-violet-600 text-white font-extrabold shadow-md border-transparent' : 'bg-slate-800/80 text-slate-300 font-medium border-slate-700/60 hover:text-white' }}">
                                    <span>📝 Rapor Kurnas</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] bg-white/20 text-white font-bold">{{ $kurnasScores->count() }} Mapel</span>
                                </button>
                            @endif

                            <button type="button" onclick="switchPortalTab('counseling')" data-portal-tab-btn="counseling"
                                class="px-3.5 py-2 rounded-xl text-xs sm:text-sm whitespace-nowrap transition flex items-center gap-2 border cursor-pointer {{ $activeTab === 'counseling' ? 'bg-fuchsia-600 text-white font-extrabold shadow-md border-transparent' : 'bg-slate-800/80 text-slate-300 font-medium border-slate-700/60 hover:text-white' }}">
                                <span>🧠 Bimbingan &amp; Psikotes</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] bg-white/20 text-white font-bold">{{ $bkParentCalls->count() + $bkCounselingSessions->count() + $bkPsychologicalResults->count() }}</span>
                            </button>

                            <button type="button" onclick="switchPortalTab('library')" data-portal-tab-btn="library"
                                class="px-3.5 py-2 rounded-xl text-xs sm:text-sm whitespace-nowrap transition flex items-center gap-2 border cursor-pointer {{ $activeTab === 'library' ? 'bg-yellow-600 text-white font-extrabold shadow-md border-transparent' : 'bg-slate-800/80 text-slate-300 font-medium border-slate-700/60 hover:text-white' }}">
                                <span>📚 Pustaka &amp; Literasi</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] bg-white/20 text-white font-bold">{{ $libraryLoans->count() + $libraryVisitsCount }}</span>
                            </button>

                            <button type="button" onclick="switchPortalTab('schedule')" data-portal-tab-btn="schedule"
                                class="px-3.5 py-2 rounded-xl text-xs sm:text-sm whitespace-nowrap transition flex items-center gap-2 border cursor-pointer {{ $activeTab === 'schedule' ? 'bg-cyan-600 text-white font-extrabold shadow-md border-transparent' : 'bg-slate-800/80 text-slate-300 font-medium border-slate-700/60 hover:text-white' }}">
                                <span>⏰ Jadwal KBM &amp; Agenda KBM</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] bg-white/20 text-white font-bold">{{ $masterTimetableEntries->count() ?: $classSchedules->count() }}</span>
                            </button>

                            <button type="button" onclick="switchPortalTab('extracurricular')" data-portal-tab-btn="extracurricular"
                                class="px-3.5 py-2 rounded-xl text-xs sm:text-sm whitespace-nowrap transition flex items-center gap-2 border cursor-pointer {{ $activeTab === 'extracurricular' ? 'bg-sky-600 text-white font-extrabold shadow-md border-transparent' : 'bg-slate-800/80 text-slate-300 font-medium border-slate-700/60 hover:text-white' }}">
                                <span>⚽ Ekstrakurikuler</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] bg-white/20 text-white font-bold">{{ $student->extracurriculars->count() }}</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- TAB 1: REKAPITULASI PRESENSI KEHADIRAN ANAK (PERIODE HARIAN/MINGGUAN/BULANAN/KUSTOM) -->
                <div id="tab-pane-attendance" class="portal-tab-pane {{ $activeTab === 'attendance' ? '' : 'hidden' }} mt-6 space-y-6" data-portal-tab-content="attendance">
                    <div class="p-4 sm:p-5 rounded-2xl bg-slate-950/70 border border-slate-800 space-y-4">
                        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                            <div>
                                <h3 class="text-sm sm:text-base font-black text-white">Rekapitulasi Presensi Kehadiran Anak</h3>
                                <p class="text-xs text-slate-400 mt-0.5">Periode aktif: <strong class="text-indigo-300">{{ $periodLabel }}</strong></p>
                            </div>
                            <form method="GET" action="{{ route('parent.portal') }}" class="flex flex-wrap items-end gap-2">
                                <input type="hidden" name="nisn" value="{{ $student->nisn }}">
                                <input type="hidden" name="tab" value="attendance">
                                <div>
                                    <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Pilihan Periode:</label>
                                    <select id="portal-att-period" name="att_period" onchange="toggleAttPeriodInputs(this.value)"
                                        class="px-3 py-2 text-xs font-bold rounded-xl bg-slate-900 border border-slate-700 text-white outline-none">
                                        <option value="daily" {{ $attPeriod === 'daily' ? 'selected' : '' }}>Harian</option>
                                        <option value="weekly" {{ $attPeriod === 'weekly' ? 'selected' : '' }}>Mingguan</option>
                                        <option value="monthly" {{ $attPeriod === 'monthly' ? 'selected' : '' }}>Bulanan</option>
                                        <option value="custom" {{ $attPeriod === 'custom' ? 'selected' : '' }}>Rentang Kustom</option>
                                    </select>
                                </div>
                                <div id="att-input-daily" class="{{ $attPeriod === 'daily' ? '' : 'hidden' }}">
                                    <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Tanggal</label>
                                    <input type="date" name="att_date" value="{{ $attDate }}" class="px-3 py-2 text-xs font-bold rounded-xl bg-slate-900 border border-slate-700 text-white">
                                </div>
                                <div id="att-input-weekly" class="{{ $attPeriod === 'weekly' ? '' : 'hidden' }}">
                                    <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Minggu Acuan</label>
                                    <input type="date" name="att_week_date" value="{{ $attWeekDate }}" class="px-3 py-2 text-xs font-bold rounded-xl bg-slate-900 border border-slate-700 text-white">
                                </div>
                                <div id="att-input-monthly" class="flex items-end gap-2 {{ $attPeriod === 'monthly' ? '' : 'hidden' }}">
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Bulan</label>
                                        <select name="att_month" class="px-2.5 py-2 text-xs font-bold rounded-xl bg-slate-900 border border-slate-700 text-white">
                                            @for($m = 1; $m <= 12; $m++)
                                                <option value="{{ $m }}" {{ (int)$attMonth === $m ? 'selected' : '' }}>{{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}</option>
                                            @endfor
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Tahun</label>
                                        <input type="number" name="att_year" value="{{ $attYear }}" min="2020" max="2035" class="w-20 px-2.5 py-2 text-xs font-bold rounded-xl bg-slate-900 border border-slate-700 text-white">
                                    </div>
                                </div>
                                <div id="att-input-custom" class="flex items-end gap-2 {{ $attPeriod === 'custom' ? '' : 'hidden' }}">
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Mulai</label>
                                        <input type="date" name="att_start_date" value="{{ $attStartDate }}" class="px-3 py-2 text-xs font-bold rounded-xl bg-slate-900 border border-slate-700 text-white">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Sampai</label>
                                        <input type="date" name="att_end_date" value="{{ $attEndDate }}" class="px-3 py-2 text-xs font-bold rounded-xl bg-slate-900 border border-slate-700 text-white">
                                    </div>
                                </div>
                                <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-extrabold cursor-pointer transition">
                                    Tampilkan Rekap
                                </button>
                            </form>
                        </div>

                        <!-- 4 Stat Cards Periode -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                            <div class="p-4 rounded-2xl bg-emerald-950/35 border border-emerald-500/30">
                                <div class="text-xs font-black text-emerald-400">HADIR</div>
                                <div class="text-2xl font-black text-white mt-1">{{ ($attStats['hadir'] ?? 0) + ($attStats['terlambat'] ?? 0) }}</div>
                                <div class="text-[11px] text-slate-300 mt-1">Total hari ananda hadir</div>
                                <div class="text-[10px] text-emerald-300/90 mt-1">Tepat waktu: {{ $attStats['hadir'] ?? 0 }} &bull; Terlambat: {{ $attStats['terlambat'] ?? 0 }}</div>
                            </div>
                            <div class="p-4 rounded-2xl bg-rose-950/35 border border-rose-500/30">
                                <div class="text-xs font-black text-rose-400">ALPA</div>
                                <div class="text-2xl font-black text-white mt-1">{{ $attStats['alpa'] ?? 0 }}</div>
                                <div class="text-[11px] text-slate-300 mt-1">Jumlah hari tanpa keterangan / tidak hadir tanpa konfirmasi</div>
                            </div>
                            <div class="p-4 rounded-2xl bg-blue-950/35 border border-blue-500/30">
                                <div class="text-xs font-black text-blue-400">IZIN</div>
                                <div class="text-2xl font-black text-white mt-1">{{ $attStats['izin'] ?? 0 }}</div>
                                <div class="text-[11px] text-slate-300 mt-1">Jumlah hari izin terkonfirmasi surat/pemberitahuan orang tua</div>
                            </div>
                            <div class="p-4 rounded-2xl bg-purple-950/35 border border-purple-500/30">
                                <div class="text-xs font-black text-purple-400">SAKIT</div>
                                <div class="text-2xl font-black text-white mt-1">{{ $attStats['sakit'] ?? 0 }}</div>
                                <div class="text-[11px] text-slate-300 mt-1">Jumlah hari izin sakit tercatat surat keterangan/dokter</div>
                            </div>
                        </div>

                        <!-- Summary Row -->
                        <div class="p-3.5 rounded-2xl bg-slate-900 border border-slate-800 flex flex-wrap items-center justify-between gap-4 text-xs">
                            <div class="flex items-center gap-2">
                                <span class="text-slate-400">Persentase Tingkat Kehadiran:</span>
                                <span class="font-black text-emerald-400 text-sm">{{ $attStats['rate'] ?? 0 }}%</span>
                            </div>
                            <div class="flex items-center gap-4">
                                <span><span class="text-slate-400">Total Hari Efektif Sekolah:</span> <strong class="text-white">{{ $attStats['total'] ?? 0 }} Hari</strong></span>
                                <span><span class="text-slate-400">Pulang Cepat:</span> <strong class="text-amber-300">{{ $attStats['pulang_cepat'] ?? 0 }}x</strong></span>
                            </div>
                        </div>
                    </div>

                    <!-- Detail Tabel Kehadiran Periode -->
                    <div class="overflow-x-auto rounded-2xl border border-slate-800">
                        <table class="w-full text-left text-xs text-slate-300">
                            <thead class="bg-slate-950/80 text-slate-400 font-bold uppercase text-[10px] tracking-wider border-b border-slate-800">
                                <tr>
                                    <th class="p-3.5">Tanggal</th>
                                    <th class="p-3.5">Jam Masuk</th>
                                    <th class="p-3.5">Jam Pulang</th>
                                    <th class="p-3.5">Status</th>
                                    <th class="p-3.5">Metode</th>
                                    <th class="p-3.5">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800/80 bg-slate-900/50">
                                @forelse($periodAttendances as $att)
                                    <tr class="hover:bg-slate-800/40 transition">
                                        <td class="p-3.5 font-bold text-white whitespace-nowrap">{{ \Carbon\Carbon::parse($att->date)->translatedFormat('d M Y') }}</td>
                                        <td class="p-3.5 whitespace-nowrap">{{ $att->time ? substr($att->time, 0, 5) . ' WIB' : '-' }}</td>
                                        <td class="p-3.5 whitespace-nowrap">{{ $att->time_out ? substr($att->time_out, 0, 5) . ' WIB' : '-' }}</td>
                                        <td class="p-3.5 whitespace-nowrap">
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold {{ $att->status === 'HADIR' ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30' : ($att->status === 'TERLAMBAT' ? 'bg-amber-500/20 text-amber-400 border border-amber-500/30' : 'bg-blue-500/20 text-blue-400 border border-blue-500/30') }}">
                                                {{ $att->status }}
                                            </span>
                                            @if($att->is_early_leave)
                                                <span class="ml-1 px-2 py-0.5 rounded-full text-[9px] font-bold bg-amber-500/20 text-amber-300">Pulang Cepat</span>
                                            @endif
                                        </td>
                                        <td class="p-3.5 whitespace-nowrap text-slate-400">{{ $att->method }}</td>
                                        <td class="p-3.5 text-slate-400">{{ $att->notes ?? '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="p-8 text-center text-slate-400 italic">Belum ada catatan presensi pada periode terpilih ({{ $periodLabel }}).</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- TAB 2: PERIZINAN KELUAR SEKOLAH & PULANG CEPAT -->
                <div id="tab-pane-permits" class="portal-tab-pane {{ $activeTab === 'permits' ? '' : 'hidden' }} mt-6 space-y-5" data-portal-tab-content="permits">
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                        <!-- Izin Keluar Lingkungan Sekolah -->
                        <div class="space-y-3">
                            <div class="p-4 rounded-2xl bg-sky-950/30 border border-sky-800/50">
                                <h4 class="text-sm font-black text-white">🚪 Riwayat Izin Keluar Sekolah Sementara</h4>
                                <p class="text-xs text-slate-400 mt-0.5">Memantau izin meninggalkan area sekolah sementara beserta jam keluar dan tanda kembali dari Pos Satpam.</p>
                            </div>
                            @forelse($schoolExitPermits as $permit)
                                <div class="p-4 rounded-2xl bg-slate-950/60 border border-slate-800 space-y-1.5 text-xs">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-bold text-white">{{ $permit->purpose }}</span>
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-black {{ $permit->status === 'APPROVED' ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' : ($permit->status === 'REJECTED' ? 'bg-rose-500/20 text-rose-300' : 'bg-amber-500/20 text-amber-300') }}">
                                            {{ $permit->status }}
                                        </span>
                                    </div>
                                    <p class="text-slate-400">{{ $permit->reason }}</p>
                                    <div class="flex flex-wrap items-center gap-2 text-[11px] text-slate-300 pt-1">
                                        <span>📅 {{ $permit->date ? $permit->date->translatedFormat('d M Y') : '-' }}</span>
                                        <span>&bull; Jam Keluar: <strong>{{ $permit->out_time ? substr($permit->out_time, 0, 5) : '-' }} WIB</strong></span>
                                        @if($permit->security_checked_in_at)
                                            <span class="px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300 font-bold">✓ Kembali: {{ $permit->security_checked_in_at->format('H:i') }} WIB</span>
                                        @elseif($permit->security_checked_out_at)
                                            <span class="px-2 py-0.5 rounded bg-amber-500/20 text-amber-300 font-bold">Di Luar Sejak {{ $permit->security_checked_out_at->format('H:i') }} WIB</span>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="p-6 text-center text-xs text-slate-400 bg-slate-950/40 rounded-2xl border border-slate-800">
                                    Tidak ada riwayat surat izin keluar sekolah sementara.
                                </div>
                            @endforelse
                        </div>

                        <!-- Izin Pulang Cepat -->
                        <div class="space-y-3">
                            <div class="p-4 rounded-2xl bg-amber-950/30 border border-amber-800/50">
                                <h4 class="text-sm font-black text-white">⚡ Riwayat Izin Pulang Cepat</h4>
                                <p class="text-xs text-slate-400 mt-0.5">Memantau persetujuan pulang lebih awal karena sakit/kepentingan keluarga lengkap dengan data penjemput.</p>
                            </div>
                            @forelse($earlyLeaveRequests as $leave)
                                <div class="p-4 rounded-2xl bg-slate-950/60 border border-slate-800 space-y-1.5 text-xs">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-bold text-white">{{ $leave->reason_category }} — {{ $leave->reason }}</span>
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-black {{ $leave->status === 'APPROVED' ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' : ($leave->status === 'REJECTED' ? 'bg-rose-500/20 text-rose-300' : 'bg-amber-500/20 text-amber-300') }}">
                                            {{ $leave->status }}
                                        </span>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2 text-[11px] text-slate-300 pt-1">
                                        <span>📅 {{ $leave->date ? $leave->date->translatedFormat('d M Y') : '-' }}</span>
                                        <span>&bull; Pukul: <strong>{{ $leave->leave_time ? substr($leave->leave_time, 0, 5) : '-' }} WIB</strong></span>
                                        @if($leave->pickup_name)
                                            <span>&bull; Penjemput: <strong>{{ $leave->pickup_name }}</strong> ({{ $leave->pickup_relation ?? 'Keluarga' }})</span>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="p-6 text-center text-xs text-slate-400 bg-slate-950/40 rounded-2xl border border-slate-800">
                                    Tidak ada riwayat izin pulang cepat.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <!-- TAB 3: 7 KEBIASAAN ANAK HEBAT -->
                <div id="tab-pane-habits" class="portal-tab-pane {{ $activeTab === 'habits' ? '' : 'hidden' }} mt-6 space-y-4" data-portal-tab-content="habits">
                    <p class="text-xs text-slate-400">Program pembiasaan karakter positif 7 Kebiasaan Anak Indonesia Hebat (harian &amp; tingkat konsistensi):</p>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        @forelse($habits as $habit)
                            @php
                                $log = $todayHabitLogs->get($habit->id);
                                $isDone = $log && $log->is_completed;
                                $summaryHabit = $habitStatsSummary->firstWhere('id', $habit->id);
                            @endphp
                            <div class="p-4 rounded-2xl border transition {{ $isDone ? 'bg-emerald-950/30 border-emerald-800/80 text-emerald-100' : 'bg-slate-950/60 border-slate-800 text-slate-300' }}">
                                <div class="flex items-start gap-3">
                                    <div class="w-9 h-9 rounded-xl font-black text-xs flex items-center justify-center shrink-0 {{ $isDone ? 'bg-emerald-500 text-white' : 'bg-slate-800 text-slate-400' }}">
                                        {{ $habit->order_number }}
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center justify-between gap-2">
                                            <h4 class="font-extrabold text-sm text-white truncate">{{ $habit->title ?? $habit->name }}</h4>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $isDone ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30' : 'bg-slate-800 text-slate-400' }}">
                                                {{ $isDone ? '✓ Terlaksana' : 'Belum Diceklis' }}
                                            </span>
                                        </div>
                                        <p class="text-xs text-slate-400 mt-1 leading-relaxed">{{ $habit->description }}</p>
                                        <div class="flex items-center justify-between text-[10px] text-slate-400 mt-2">
                                            <span>Target: {{ substr((string)$habit->start_time, 0, 5) }} - {{ substr((string)$habit->end_time, 0, 5) }} WIB</span>
                                            @if($summaryHabit)
                                                <span class="font-bold text-emerald-400">Konsistensi: {{ $summaryHabit['rate'] }}% ({{ $summaryHabit['completed_count'] }}/{{ $summaryHabit['total_logs'] }})</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="col-span-2 p-6 text-center text-slate-400 text-xs italic">Belum ada data 7 kebiasaan yang dikonfigurasi.</div>
                        @endforelse
                    </div>
                </div>

                <!-- TAB 4: PRESTASI & BEASISWA / PIP -->
                <div id="tab-pane-achievements" class="portal-tab-pane {{ $activeTab === 'achievements' ? '' : 'hidden' }} mt-6 space-y-5" data-portal-tab-content="achievements">
                    @if($student->is_pip || $scholarships->isNotEmpty())
                        <div class="p-4 rounded-2xl bg-teal-950/35 border border-teal-500/30 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <h4 class="text-sm font-black text-white">🎓 Informasi Program Indonesia Pintar (PIP) &amp; Beasiswa</h4>
                                @if($student->pip_number)
                                    <span class="text-xs font-mono font-bold text-teal-300">No. PIP: {{ $student->pip_number }}</span>
                                @endif
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                                @forelse($scholarships as $sch)
                                    <div class="p-3 rounded-xl bg-slate-950/70 border border-slate-800 space-y-1">
                                        <div class="flex items-center justify-between">
                                            <span class="font-bold text-white">{{ $sch->scholarship_name }}</span>
                                            <span class="px-2 py-0.5 rounded bg-teal-500/20 text-teal-300 font-bold text-[10px]">{{ $sch->status }}</span>
                                        </div>
                                        <div class="text-slate-400">{{ $sch->source }} &bull; Periode {{ $sch->period }}</div>
                                        @if((float)$sch->amount > 0)
                                            <div class="text-emerald-300 font-bold">Nominal: Rp {{ number_format((float)$sch->amount, 0, ',', '.') }}</div>
                                        @endif
                                    </div>
                                @empty
                                    <div class="text-xs text-teal-200">Ananda tercatat sebagai penerima prioritas Program Indonesia Pintar (PIP).</div>
                                @endforelse
                            </div>
                        </div>
                    @endif

                    <div class="space-y-3">
                        @forelse($achievements as $ach)
                            <div class="p-4 rounded-2xl bg-amber-950/20 border border-amber-900/50 text-xs">
                                <div class="flex items-center justify-between mb-1">
                                    <span class="font-black text-sm text-amber-300">{{ $ach->title }}</span>
                                    <span class="font-black text-amber-400 text-sm px-2.5 py-0.5 rounded-lg bg-amber-500/20 border border-amber-500/30">+{{ $ach->points }} Poin</span>
                                </div>
                                <p class="text-slate-300 leading-relaxed">{{ $ach->description }}</p>
                                <div class="flex items-center gap-3 text-[10px] text-slate-400 mt-2">
                                    <span>Tanggal: {{ $ach->date ? $ach->date->format('d M Y') : '-' }}</span>
                                    <span>&bull;</span>
                                    <span>Tingkat: {{ $ach->level ?? 'Sekolah' }}</span>
                                    <span>&bull;</span>
                                    <span class="text-emerald-400 font-bold">Terverifikasi</span>
                                </div>
                            </div>
                        @empty
                            <div class="p-8 text-center text-slate-400 text-xs">Belum ada catatan prestasi atau penghargaan yang terdata untuk siswa ini.</div>
                        @endforelse
                    </div>
                </div>

                <!-- TAB 5: TATA TERTIB & PEMBINAAN -->
                <div id="tab-pane-violations" class="portal-tab-pane {{ $activeTab === 'violations' ? '' : 'hidden' }} mt-6 space-y-4" data-portal-tab-content="violations">
                    <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider">Catatan Pelanggaran Tata Tertib</h4>
                    <div class="space-y-2.5">
                        @forelse($violations as $viol)
                            <div class="p-3.5 rounded-2xl bg-rose-950/20 border border-rose-900/50 text-xs">
                                <div class="flex items-center justify-between mb-1">
                                    <span class="font-bold text-rose-300">{{ $viol->title ?: ($viol->category?->name ?? 'Pelanggaran Disiplin') }}</span>
                                    <span class="font-black text-rose-400 text-sm px-2 py-0.5 rounded-lg bg-rose-500/20 border border-rose-500/30">{{ $viol->points }} Poin</span>
                                </div>
                                <p class="text-slate-300 leading-relaxed">{{ $viol->description }}</p>
                                <div class="text-[10px] text-slate-400 mt-2">Tanggal: {{ $viol->date ? $viol->date->format('d M Y') : '-' }} &bull; Penanganan: {{ $viol->action_taken ?? 'Pembinaan edukatif' }}</div>
                            </div>
                        @empty
                            <div class="p-6 text-center text-slate-400 text-xs bg-slate-950/40 rounded-2xl border border-slate-800">
                                <span class="text-emerald-400 font-bold">Alhamdulillah, tidak ada catatan pelanggaran tata tertib.</span>
                            </div>
                        @endforelse
                    </div>
                </div>

                <!-- TAB 6: LMS PEMBELAJARAN, TUGAS, KUIS, CBT & REMEDIAL -->
                <div id="tab-pane-lms" class="portal-tab-pane {{ $activeTab === 'lms' ? '' : 'hidden' }} mt-6 space-y-5" data-portal-tab-content="lms">
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                        <div class="p-3.5 rounded-2xl bg-slate-950/70 border border-slate-800">
                            <div class="text-[10px] font-bold uppercase text-slate-400">Tugas LMS Terkumpul</div>
                            <div class="text-xl font-black text-emerald-400 mt-1">{{ $lmsStats['submitted'] }}/{{ $lmsStats['total_assignments'] }}</div>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-slate-950/70 border border-slate-800">
                            <div class="text-[10px] font-bold uppercase text-slate-400">Belum Dikumpulkan</div>
                            <div class="text-xl font-black {{ $lmsStats['pending'] > 0 ? 'text-amber-400' : 'text-slate-300' }} mt-1">{{ $lmsStats['pending'] }}</div>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-slate-950/70 border border-slate-800">
                            <div class="text-[10px] font-bold uppercase text-slate-400">Rata-Rata Nilai Tugas</div>
                            <div class="text-xl font-black text-indigo-300 mt-1">{{ $lmsStats['avg_score'] ?? '-' }}</div>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-slate-950/70 border border-slate-800">
                            <div class="text-[10px] font-bold uppercase text-slate-400">Kuis &amp; Ujian CBT</div>
                            <div class="text-xl font-black text-cyan-300 mt-1">{{ $lmsStats['quiz_completed'] + $cbtSessions->whereIn('status', ['submitted', 'finished', 'timed_out'])->count() }} Selesai</div>
                        </div>
                    </div>

                    <!-- Ringkasan Aktivitas LMS Terbaru (Presensi Mapel, Materi & Refleksi Guru) -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="p-3.5 rounded-2xl bg-indigo-950/30 border border-indigo-800/50 flex items-center justify-between">
                            <div>
                                <div class="text-[10px] font-bold uppercase text-indigo-300">Presensi Pertemuan Mapel LMS</div>
                                <div class="text-base font-black text-white mt-0.5">{{ $lmsStats['subject_present_count'] ?? 0 }}/{{ $lmsStats['subject_attendance_count'] ?? 0 }} Hadir</div>
                            </div>
                            <span class="text-xl">📋</span>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-cyan-950/30 border border-cyan-800/50 flex items-center justify-between">
                            <div>
                                <div class="text-[10px] font-bold uppercase text-cyan-300">Materi Pembelajaran Dibaca</div>
                                <div class="text-base font-black text-white mt-0.5">{{ $lmsStats['material_reads_count'] ?? 0 }} Materi</div>
                            </div>
                            <span class="text-xl">📖</span>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-emerald-950/30 border border-emerald-800/50 flex items-center justify-between">
                            <div>
                                <div class="text-[10px] font-bold uppercase text-emerald-300">Refleksi KBM Dikirim</div>
                                <div class="text-base font-black text-white mt-0.5">{{ $lmsStats['reflections_count'] ?? 0 }} Refleksi</div>
                            </div>
                            <span class="text-xl">💬</span>
                        </div>
                    </div>

                    <!-- Tugas LMS -->
                    <div class="space-y-2.5">
                        <h4 class="text-xs font-black uppercase tracking-wider text-slate-300">📝 Tugas Pembelajaran LMS</h4>
                        @forelse($lmsAssignments as $item)
                            @php
                                $a = $item['assignment'];
                                $sub = $item['submission'];
                                $badgeCls = match ($item['status_key']) {
                                    'graded' => 'bg-emerald-500/20 text-emerald-300 border-emerald-500/30',
                                    'submitted' => 'bg-sky-500/20 text-sky-300 border-sky-500/30',
                                    'overdue' => 'bg-rose-500/20 text-rose-300 border-rose-500/30',
                                    default => 'bg-amber-500/20 text-amber-300 border-amber-500/30',
                                };
                            @endphp
                            <div class="p-3.5 rounded-2xl bg-slate-950/60 border border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                                <div>
                                    <div class="font-bold text-white">{{ $a->title }}</div>
                                    <div class="text-[11px] text-slate-400">
                                        {{ $a->courseClass?->subject?->name ?? 'Mapel' }} &bull; Guru: {{ $a->courseClass?->teacher?->name ?? '-' }}
                                        @if($item['due_at'])
                                            &bull; Tenggat: {{ $item['due_at']->translatedFormat('d M Y H:i') }}
                                        @endif
                                    </div>
                                    @if($sub && $sub->feedback)
                                        <div class="text-[11px] text-emerald-300 mt-1">Catatan Guru: "{{ $sub->feedback }}"</div>
                                    @endif
                                </div>
                                <div class="text-right shrink-0">
                                    <span class="px-2.5 py-1 rounded-lg text-[10px] font-extrabold border {{ $badgeCls }}">
                                        {{ $item['status_label'] }}@if($sub && $sub->score !== null) ({{ $sub->score }})@endif
                                    </span>
                                </div>
                            </div>
                        @empty
                            <div class="p-5 text-center text-xs text-slate-400 bg-slate-950/40 rounded-2xl border border-slate-800">Belum ada tugas LMS terjadwal untuk kelas ananda.</div>
                        @endforelse
                    </div>

                    <!-- Ujian Online CBT & Remedial/Pengayaan -->
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                        <div class="space-y-2.5">
                            <h4 class="text-xs font-black uppercase tracking-wider text-slate-300">🖥️ Riwayat Ujian Online (CBT)</h4>
                            @forelse($cbtSessions as $cbt)
                                <div class="p-3.5 rounded-2xl bg-slate-950/60 border border-slate-800 flex items-center justify-between gap-3 text-xs">
                                    <div>
                                        <div class="font-bold text-white">{{ $cbt->exam?->title ?? 'Ujian CBT' }}</div>
                                        <div class="text-[11px] text-slate-400">{{ $cbt->exam?->subject?->name ?? 'Mapel' }} &bull; {{ strtoupper((string)($cbt->exam?->exam_type ?? 'CBT')) }}</div>
                                    </div>
                                    <div class="text-right">
                                        @if($cbt->is_graded && ($cbt->exam?->show_result_to_student ?? true))
                                            <span class="px-2.5 py-1 rounded-lg bg-emerald-500/20 text-emerald-300 font-black">Nilai: {{ $cbt->final_grade ?? $cbt->total_score }}</span>
                                        @else
                                            <span class="px-2.5 py-1 rounded-lg bg-slate-800 text-slate-300 font-bold uppercase text-[10px]">{{ $cbt->is_blocked ? 'DIBLOKIR' : strtoupper((string)$cbt->status) }}</span>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="p-5 text-center text-xs text-slate-400 bg-slate-950/40 rounded-2xl border border-slate-800">Belum ada riwayat sesi ujian CBT.</div>
                            @endforelse
                        </div>

                        <div class="space-y-2.5">
                            <h4 class="text-xs font-black uppercase tracking-wider text-slate-300">🎯 Jadwal Remedial &amp; Pengayaan</h4>
                            @forelse($remediationPlans as $plan)
                                <div class="p-3.5 rounded-2xl bg-slate-950/60 border border-slate-800 text-xs space-y-1">
                                    <div class="flex items-center justify-between">
                                        <span class="font-bold text-white">{{ $plan->courseClass?->subject?->name ?? 'Mapel' }} — {{ $plan->topic }}</span>
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-black uppercase {{ $plan->type === 'remedial' ? 'bg-amber-500/20 text-amber-300' : 'bg-emerald-500/20 text-emerald-300' }}">{{ $plan->type }}</span>
                                    </div>
                                    <div class="text-[11px] text-slate-400">Tanggal: {{ $plan->scheduled_date ? $plan->scheduled_date->translatedFormat('d M Y') : '-' }} &bull; Metode: {{ $plan->remedial_method ?? 'Pendampingan' }}</div>
                                </div>
                            @empty
                                <div class="p-5 text-center text-xs text-slate-400 bg-slate-950/40 rounded-2xl border border-slate-800">Tidak ada jadwal remedial atau pengayaan aktif.</div>
                            @endforelse
                        </div>
                    </div>

                    @if($lmsAttendanceLogs->isNotEmpty() || $lmsReflections->isNotEmpty())
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                            <div class="space-y-2.5">
                                <h4 class="text-xs font-black uppercase tracking-wider text-slate-300">🗓️ Kehadiran Pertemuan Mapel (LMS)</h4>
                                @forelse($lmsAttendanceLogs->take(6) as $log)
                                    <div class="p-3 rounded-2xl bg-slate-950/60 border border-slate-800 flex items-center justify-between gap-2 text-xs">
                                        <div class="min-w-0">
                                            <div class="font-bold text-white truncate">{{ $log->attendance?->courseClass?->subject?->name ?? 'Mata Pelajaran' }}</div>
                                            <div class="text-[11px] text-slate-400 truncate">{{ $log->attendance?->title ?? 'Pertemuan KBM' }} &bull; {{ $log->recorded_at ? $log->recorded_at->translatedFormat('d M Y H:i') : '-' }}</div>
                                        </div>
                                        <span class="px-2.5 py-1 rounded-lg text-[10px] font-black uppercase {{ in_array(strtoupper((string)$log->status), ['HADIR', 'PRESENT'], true) ? 'bg-emerald-500/20 text-emerald-300' : 'bg-amber-500/20 text-amber-300' }}">
                                            {{ $log->status }}
                                        </span>
                                    </div>
                                @empty
                                    <div class="p-4 text-center text-xs text-slate-400 bg-slate-950/40 rounded-2xl border border-slate-800">Belum ada presensi mapel LMS tercatat.</div>
                                @endforelse
                            </div>

                            <div class="space-y-2.5">
                                <h4 class="text-xs font-black uppercase tracking-wider text-slate-300">💬 Refleksi Pembelajaran Siswa (LMS)</h4>
                                @forelse($lmsReflections->take(4) as $ref)
                                    <div class="p-3 rounded-2xl bg-slate-950/60 border border-slate-800 text-xs space-y-1">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-bold text-white">{{ $ref->courseClass?->subject?->name ?? 'Mapel' }} ({{ $ref->topic_or_meeting ?? 'KBM' }})</span>
                                            <span class="px-2 py-0.5 rounded bg-indigo-500/20 text-indigo-300 text-[10px] font-bold">
                                                {{ \App\Models\LmsCourseTeacherReflection::UNDERSTANDING_LABELS[$ref->understanding_level] ?? $ref->understanding_level }}
                                            </span>
                                        </div>
                                        @if($ref->reflection_text)
                                            <p class="text-[11px] text-slate-300 line-clamp-2">"{{ $ref->reflection_text }}"</p>
                                        @endif
                                        @if($ref->teacher_response)
                                            <p class="text-[11px] text-emerald-300">Respon Guru: {{ $ref->teacher_response }}</p>
                                        @endif
                                    </div>
                                @empty
                                    <div class="p-4 text-center text-xs text-slate-400 bg-slate-950/40 rounded-2xl border border-slate-800">Belum ada refleksi pembelajaran dikirimkan.</div>
                                @endforelse
                            </div>
                        </div>
                    @endif
                </div>

                <!-- TAB 7: IBADAH & TAHFIDZ -->
                <div id="tab-pane-worship" class="portal-tab-pane {{ $activeTab === 'worship' ? '' : 'hidden' }} mt-6 space-y-4" data-portal-tab-content="worship">
                    <div class="p-4 rounded-2xl bg-teal-950/25 border border-teal-900/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-teal-500/20 text-teal-300 border border-teal-500/30 uppercase tracking-wider">Pembiasaan Keagamaan</span>
                            <h4 class="text-sm font-extrabold text-white mt-1">Presensi Ibadah Shalat, Keputrian &amp; Tahfidz Al-Qur'an</h4>
                            <p class="text-xs text-slate-400">Pemantauan shalat dhuha, shalat dzuhur berjamaah, keputrian (khusus siswi), dan capaian hafalan Juz 30.</p>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="text-xs text-slate-400 block">Progres Hafalan Kelas {{ $targetGrade ?? 'X' }}</span>
                            <span class="text-xl font-black text-teal-400">{{ $completedSurahsCount ?? 0 }}/{{ $targetSurahsCount ?? 37 }} Surat Tuntas</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        <div class="p-3.5 bg-slate-950/60 border border-slate-800 rounded-2xl">
                            <div class="text-[11px] font-bold text-teal-400 flex items-center justify-between">
                                <span>🌅 Shalat Dhuha</span>
                                <span>{{ $worshipStats['dhuha']['rate'] ?? 0 }}%</span>
                            </div>
                            <div class="text-lg font-black text-white mt-1">{{ $worshipStats['dhuha']['hadir'] ?? 0 }} Sesi Hadir</div>
                            <div class="text-[10px] text-slate-400 mt-0.5">Dari total {{ $worshipStats['dhuha']['total'] ?? 0 }} jadwal</div>
                        </div>

                        <div class="p-3.5 bg-slate-950/60 border border-slate-800 rounded-2xl">
                            <div class="text-[11px] font-bold text-emerald-400 flex items-center justify-between">
                                <span>🕌 Dzuhur / Jum'at</span>
                                <span>{{ $worshipStats['dzuhur']['rate'] ?? 0 }}%</span>
                            </div>
                            <div class="text-lg font-black text-white mt-1">{{ $worshipStats['dzuhur']['hadir'] ?? 0 }} Sesi Hadir</div>
                            <div class="text-[10px] text-slate-400 mt-0.5">Berjamaah di Masjid Sekolah</div>
                        </div>

                        <div class="p-3.5 bg-slate-950/60 border border-slate-800 rounded-2xl">
                            <div class="text-[11px] font-bold text-rose-400 flex items-center justify-between">
                                <span>🌸 Keputrian</span>
                                <span>{{ $isFemale ? ($worshipStats['keputrian']['rate'] ?? 0) . '%' : 'N/A' }}</span>
                            </div>
                            @if($isFemale)
                                <div class="text-lg font-black text-white mt-1">{{ $worshipStats['keputrian']['hadir'] ?? 0 }} Sesi Hadir</div>
                                <div class="text-[10px] text-slate-400 mt-0.5">Kajian hari Jumat khusus siswi</div>
                            @else
                                <div class="text-sm font-bold text-slate-400 mt-2">Khusus Siswi Putri</div>
                                <div class="text-[10px] text-slate-500 mt-0.5">Siswa putra mengikuti Shalat Jum'at</div>
                            @endif
                        </div>

                        <div class="p-3.5 bg-slate-950/60 border border-slate-800 rounded-2xl">
                            <div class="text-[11px] font-bold text-cyan-400 flex items-center justify-between">
                                <span>📖 Tahfidz Juz 30</span>
                                <span>{{ $tahfidzProgressPct ?? 0 }}%</span>
                            </div>
                            <div class="text-lg font-black text-white mt-1">{{ $completedSurahsCount ?? 0 }} Surat Lulus</div>
                            <div class="text-[10px] text-slate-400 mt-0.5">Target {{ $targetSurahsCount ?? 37 }} Surat</div>
                        </div>
                    </div>

                    <!-- Setoran Hafalan Terbaru -->
                    <div>
                        <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Riwayat Setoran Hafalan Qur'an Terbaru</h4>
                        @if(!empty($allStudentTahfidzRecords) && $allStudentTahfidzRecords->isNotEmpty())
                            <div class="space-y-2 max-h-60 overflow-y-auto pr-1">
                                @foreach($allStudentTahfidzRecords->take(10) as $tahfidz)
                                    <div class="p-3 rounded-2xl bg-slate-950/60 border border-slate-800 flex items-center justify-between text-xs">
                                        <div>
                                            <div class="font-bold text-white">{{ $tahfidz->surah_name }} (Surat ke-{{ $tahfidz->surah_number }})</div>
                                            <div class="text-[11px] text-slate-400">Ayat {{ $tahfidz->start_ayah }} - {{ $tahfidz->end_ayah }} &bull; Penguji: {{ $tahfidz->examiner?->name ?? 'Ustadz/Guru PAI' }}</div>
                                        </div>
                                        <div class="text-right">
                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold {{ $tahfidz->overall_grade === 'Lulus' ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30' : 'bg-amber-500/20 text-amber-300 border border-amber-500/30' }}">
                                                {{ $tahfidz->overall_grade }}
                                            </span>
                                            <div class="text-[10px] text-slate-400 mt-0.5">{{ $tahfidz->deposit_date ? \Carbon\Carbon::parse($tahfidz->deposit_date)->format('d M Y') : '-' }}</div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="p-6 text-center text-slate-400 text-xs bg-slate-950/40 rounded-2xl border border-slate-800">Belum ada catatan setoran tahfidz hafalan Al-Qur'an ananda.</div>
                        @endif
                    </div>
                </div>

                <!-- TAB 8: LAPORAN TADARUS AL-QUR'AN ANANDA -->
                <div id="tab-pane-tadarus" class="portal-tab-pane {{ $activeTab === 'tadarus' ? '' : 'hidden' }} mt-6 space-y-4" data-portal-tab-content="tadarus">
                    <div class="p-4 rounded-2xl bg-emerald-950/40 border border-emerald-800/60 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 uppercase tracking-wider">Program Tadarus Terverifikasi</span>
                            <h4 class="text-sm font-extrabold text-white mt-1">Laporan Tadarus Al-Qur'an Ananda</h4>
                            <p class="text-xs text-slate-400">Pantauan bacaan Al-Qur'an harian, periode ({{ $periodLabel }}), beserta rincian surat &amp; ayat yang dibaca.</p>
                        </div>
                        <div class="text-right shrink-0">
                            @if(!empty($tadarusStats['today_done']))
                                <span class="px-3 py-1 rounded-xl text-xs font-extrabold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                                    ✓ Sudah Tadarus Hari Ini ({{ $tadarusStats['today_ayahs'] }} Ayat)
                                </span>
                            @else
                                <span class="px-3 py-1 rounded-xl text-xs font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30">
                                    Belum Ada Tadarus Sah Hari Ini
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                        <div class="p-3.5 bg-slate-950/60 border border-slate-800 rounded-2xl">
                            <div class="text-[11px] font-bold text-emerald-400">Hari Ini</div>
                            <div class="text-xl font-black text-white mt-1">{{ number_format($tadarusStats['today_ayahs'] ?? 0) }} Ayat</div>
                        </div>
                        <div class="p-3.5 bg-slate-950/60 border border-slate-800 rounded-2xl">
                            <div class="text-[11px] font-bold text-teal-400">Periode Terpilih</div>
                            <div class="text-xl font-black text-white mt-1">{{ number_format($tadarusStats['period_ayahs'] ?? 0) }} Ayat</div>
                        </div>
                        <div class="p-3.5 bg-slate-950/60 border border-slate-800 rounded-2xl">
                            <div class="text-[11px] font-bold text-cyan-400">Total Akumulasi</div>
                            <div class="text-xl font-black text-white mt-1">{{ number_format($tadarusStats['total_ayahs'] ?? 0) }} Ayat</div>
                        </div>
                        <div class="p-3.5 bg-slate-950/60 border border-slate-800 rounded-2xl">
                            <div class="text-[11px] font-bold text-amber-400">Konsistensi</div>
                            <div class="text-xl font-black text-white mt-1">{{ $tadarusStats['active_days'] ?? 0 }} Hari</div>
                        </div>
                    </div>

                    <div class="space-y-2 max-h-80 overflow-y-auto pr-1">
                        @forelse($tadarusLogs as $tLog)
                            <div class="p-3.5 rounded-2xl bg-slate-950/60 border border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                                <div>
                                    <div class="font-bold text-white">QS. {{ $tLog->surah_name }} (No. {{ $tLog->surah_number }} &bull; Juz {{ $tLog->juz_number }})</div>
                                    <div class="text-[11px] text-slate-400">Ayat <strong>{{ $tLog->ayah_start }} – {{ $tLog->ayah_end }}</strong> ({{ $tLog->total_ayahs }} Ayat)</div>
                                </div>
                                <div class="text-right">
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                                        {{ $tadarusStatusLabels[$tLog->verification_status] ?? strtoupper((string)$tLog->verification_status) }}
                                    </span>
                                    <div class="text-[10px] text-slate-400 mt-1">{{ $tLog->reading_date ? $tLog->reading_date->translatedFormat('d M Y') : '-' }}</div>
                                </div>
                            </div>
                        @empty
                            <div class="p-6 text-center text-slate-400 text-xs bg-slate-950/40 rounded-2xl border border-slate-800">Belum ada catatan tadarus Al-Qur'an ananda.</div>
                        @endforelse
                    </div>
                </div>

                <!-- TAB 9: RAPOR KURNAS & P5 -->
                <div id="tab-pane-kurnas" class="portal-tab-pane {{ ($activeTab === 'kurnas' && ($isKurnasPublishedToStudents ?? true)) ? '' : 'hidden' }} mt-6 space-y-4" data-portal-tab-content="kurnas">
                    @if(! ($isKurnasPublishedToStudents ?? true))
                        <div class="p-8 rounded-2xl bg-slate-950/60 border border-slate-800 text-center space-y-2">
                            <div class="text-3xl">⏳</div>
                            <h4 class="text-base font-black text-white">Rapor Kurnas Belum Ditampilkan</h4>
                            <p class="text-xs text-slate-400 max-w-md mx-auto">
                                Laporan Hasil Belajar (Rapor Kurnas) saat ini diset <strong>Jangan Tampilkan</strong> oleh Administrator Sekolah dan belum dibuka untuk akun siswa maupun portal orang tua.
                            </p>
                        </div>
                    @else
                    <div class="p-4 rounded-2xl bg-violet-950/20 border border-violet-900/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <h4 class="text-sm font-extrabold text-white">A. Laporan Hasil Belajar (Rapor Akademik Kurnas)</h4>
                            <p class="text-xs text-slate-400">
                                Disajikan sesuai susunan cetak resmi e-Rapor SMA
                                @if($kurnasSetting)
                                    &bull; {{ $kurnasSetting->academicYear->name ?? '2025/2026' }} Semester {{ $kurnasSetting->semester }} ({{ $kurnasSetting->semester == '1' ? 'Ganjil' : 'Genap' }})
                                @endif
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            @if($kurnasTranscript)
                                <div class="px-3.5 py-1.5 rounded-xl {{ $kurnasTranscript->is_eligible_snbp ? 'bg-emerald-600/30 border-emerald-500/40' : 'bg-slate-800/80 border-slate-700' }} border text-center">
                                    <span class="text-[10px] text-slate-300 block uppercase font-bold">Tracker SNBP</span>
                                    <span class="text-xs font-black text-white">{{ $kurnasTranscript->is_eligible_snbp ? 'ELIGIBLE SNBP' : ($kurnasTranscript->status_graduation ?? 'TERPANTAU') }}</span>
                                </div>
                            @endif
                            @if($kurnasAverage)
                                <div class="px-3.5 py-1.5 rounded-xl bg-violet-600/30 border border-violet-500/40 text-center">
                                    <span class="text-[10px] text-violet-300 block uppercase font-bold">Rata-Rata</span>
                                    <span class="text-lg font-black text-white">{{ $kurnasAverage }}</span>
                                </div>
                            @endif
                        </div>
                    </div>

                    @if(! empty($kurnasAcademicSections ?? []) || $kurnasScores->isNotEmpty())
                        <div class="overflow-x-auto rounded-2xl border border-slate-800">
                            <table class="w-full text-left text-xs text-slate-300">
                                <thead class="bg-slate-950/80 text-slate-400 font-bold uppercase text-[10px] border-b border-slate-800">
                                    <tr>
                                        <th class="p-3 w-12 text-center">No</th>
                                        <th class="p-3 w-64">Mata Pelajaran &amp; Guru</th>
                                        <th class="p-3 w-20 text-center">Nilai Akhir</th>
                                        <th class="p-3">Capaian Kompetensi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-800/80 bg-slate-900/50">
                                    @forelse(($kurnasAcademicSections ?? []) as $section)
                                        <tr class="bg-slate-950/90">
                                            <td colspan="4" class="px-3.5 py-2.5 font-black text-violet-300 uppercase tracking-wider text-[11px]">
                                                {{ $section['group_name'] }}
                                            </td>
                                        </tr>
                                        @foreach($section['rows'] as $row)
                                            <tr class="hover:bg-slate-800/40 transition">
                                                <td class="p-3 text-center text-slate-400 font-bold align-top">{{ $row['no'] }}</td>
                                                <td class="p-3 align-top">
                                                    <div class="font-bold text-white">{{ $row['name'] }}</div>
                                                    <div class="text-[10px] text-slate-400">{{ $row['teacher_name'] }}</div>
                                                </td>
                                                <td class="p-3 text-center font-black text-emerald-400 text-sm align-top">
                                                    {{ $row['score'] !== null ? number_format((float) $row['score'], 0) : '-' }}
                                                </td>
                                                <td class="p-3 text-xs text-slate-300 leading-relaxed text-justify align-top">{!! nl2br(e($row['description'] ?? '-')) !!}</td>
                                            </tr>
                                        @endforeach
                                    @empty
                                        @foreach($kurnasScores as $idx => $sc)
                                            <tr>
                                                <td class="p-3 text-center text-slate-400 font-bold align-top">{{ $idx + 1 }}</td>
                                                <td class="p-3 align-top">
                                                    <div class="font-bold text-white">{{ $sc->courseClass?->subject?->name ?? 'Mata Pelajaran' }}</div>
                                                    <div class="text-[10px] text-slate-400">{{ $sc->courseClass?->teacher?->name ?? 'Guru Pengampu' }}</div>
                                                </td>
                                                <td class="p-3 text-center font-black text-emerald-400 text-sm align-top">{{ number_format((float) $sc->score, 0) }}</td>
                                                <td class="p-3 text-xs text-slate-300 leading-relaxed align-top">{{ $sc->full_description ?: ($sc->optimal_description ?: ($sc->improvement_description ?: '-')) }}</td>
                                            </tr>
                                        @endforeach
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="p-6 text-center text-slate-400 text-xs bg-slate-950/40 rounded-2xl border border-slate-800">Data nilai rapor kurnas sedang diproses dewan guru.</div>
                    @endif

                    @php $portalCocoItems = $kurnasCocurricularItems ?? collect(); @endphp
                    @if($portalCocoItems->isNotEmpty() || $kurnasP5Projects->isNotEmpty() || $kurnasHomeroom || $extraKurnasScores->isNotEmpty())
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                            @if($portalCocoItems->isNotEmpty() || $kurnasP5Projects->isNotEmpty())
                                <div class="p-4 rounded-2xl bg-slate-950/60 border border-slate-800 space-y-2.5">
                                    <h5 class="text-xs font-black uppercase tracking-wider text-violet-300">
                                        B. Kokurikuler ({{ ($kurnasSetting && ! $kurnasSetting->usesKokurikuler2025()) ? 'P5' : 'Dimensi Profil Lulusan — PPA 2025' }})
                                    </h5>
                                    @forelse($portalCocoItems as $cItem)
                                        <div class="p-3 rounded-xl bg-slate-900/80 border border-slate-800/80 text-xs space-y-1.5">
                                            <div class="flex items-start justify-between gap-2">
                                                <div>
                                                    <div class="font-bold text-white">{{ $cItem['title'] }}</div>
                                                    @if(! empty($cItem['goal']))
                                                        <div class="text-[10px] text-slate-400 mt-0.5">Tujuan: {{ $cItem['goal'] }}</div>
                                                    @endif
                                                </div>
                                                @if(! empty($cItem['summary_predicate']))
                                                    <span class="px-2 py-0.5 rounded bg-violet-500/20 text-violet-300 text-[10px] font-black shrink-0">{{ $cItem['summary_predicate'] }}</span>
                                                @endif
                                            </div>
                                            @if(! empty($cItem['narrative']))
                                                <p class="text-[11px] text-slate-300 leading-relaxed">{{ $cItem['narrative'] }}</p>
                                            @endif
                                            @if(! empty($cItem['dimension_scores']))
                                                <div class="flex flex-wrap gap-1.5 pt-1 border-t border-slate-800/80">
                                                    @foreach($cItem['dimension_scores'] as $dimName => $predVal)
                                                        @php $predCode = \App\Models\KurnasCocurricularProject::normalizePredicate((string) $predVal, true); @endphp
                                                        <span class="px-2 py-0.5 rounded bg-violet-950/70 border border-violet-700/40 text-violet-200 text-[10px]">
                                                            • {{ $dimName }}: <strong>{{ $predCode }}</strong>
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    @empty
                                        @foreach($kurnasP5Projects as $p5)
                                            <div class="p-3 rounded-xl bg-slate-900/80 border border-slate-800/80 text-xs space-y-1">
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="font-bold text-white">{{ $p5->project?->title ?? $p5->project?->theme ?? 'Proyek Kokurikuler' }}</span>
                                                    <span class="px-2 py-0.5 rounded bg-violet-500/20 text-violet-300 text-[10px] font-black">{{ $p5->summary_predicate ?? 'BSH' }}</span>
                                                </div>
                                                @if($p5->generated_description || $p5->process_notes)
                                                    <p class="text-[11px] text-slate-400">{{ $p5->generated_description ?: $p5->process_notes }}</p>
                                                @endif
                                            </div>
                                        @endforeach
                                    @endforelse
                                </div>
                            @endif

                            @if($kurnasHomeroom || $extraKurnasScores->isNotEmpty())
                                <div class="space-y-3">
                                    @if($kurnasHomeroom)
                                        <div class="p-4 rounded-2xl bg-slate-950/60 border border-slate-800 text-xs space-y-2">
                                            <div class="flex items-center justify-between">
                                                <h5 class="text-xs font-black uppercase tracking-wider text-emerald-300">📝 Ketidakhadiran &amp; Catatan Wali Kelas</h5>
                                                @if($kurnasHomeroom->status_promotion)
                                                    <span class="px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-300 text-[10px] font-black uppercase">{{ $kurnasHomeroom->status_promotion }}</span>
                                                @endif
                                            </div>
                                            <div class="flex flex-wrap gap-2 text-[11px] text-slate-300">
                                                <span class="px-2 py-0.5 rounded bg-slate-900 border border-slate-800">Sakit: <strong>{{ $kurnasHomeroom->sick ?? 0 }} hari</strong></span>
                                                <span class="px-2 py-0.5 rounded bg-slate-900 border border-slate-800">Izin: <strong>{{ $kurnasHomeroom->permission ?? 0 }} hari</strong></span>
                                                <span class="px-2 py-0.5 rounded bg-slate-900 border border-slate-800">Tanpa Keterangan: <strong>{{ $kurnasHomeroom->absent ?? 0 }} hari</strong></span>
                                            </div>
                                            @if($kurnasHomeroom->note)
                                                <p class="text-slate-300 leading-relaxed">{{ $kurnasHomeroom->note }}</p>
                                            @endif
                                            @if($kurnasHomeroom->parent_response)
                                                <div class="p-2.5 rounded-xl bg-slate-900/70 border border-slate-800 text-[11px] text-amber-200">
                                                    Tanggapan Orang Tua: {{ $kurnasHomeroom->parent_response }}
                                                </div>
                                            @endif
                                        </div>
                                    @endif

                                    @if($extraKurnasScores->isNotEmpty())
                                        <div class="p-4 rounded-2xl bg-slate-950/60 border border-slate-800 text-xs space-y-2">
                                            <h5 class="text-xs font-black uppercase tracking-wider text-cyan-300">C. Ekstrakurikuler</h5>
                                            @foreach($extraKurnasScores as $es)
                                                <div class="flex items-start justify-between gap-2 border-b border-slate-800/60 pb-1.5 last:border-0 last:pb-0">
                                                    <div>
                                                        <div class="font-bold text-white">{{ $es->extracurricular?->name ?? 'Ekstrakurikuler' }}</div>
                                                        <div class="text-[11px] text-slate-400">{{ $es->description }}</div>
                                                    </div>
                                                    <span class="px-2 py-0.5 rounded bg-cyan-500/20 text-cyan-300 text-[10px] font-black shrink-0">{{ $es->predicate }}</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endif
                    @endif
                </div>

                <!-- TAB 10: BIMBINGAN KONSELING, PANGGILAN ORANG TUA, KUNJUNGAN RUMAH & PSIKOTES -->
                <div id="tab-pane-counseling" class="portal-tab-pane {{ $activeTab === 'counseling' ? '' : 'hidden' }} mt-6 space-y-4" data-portal-tab-content="counseling">
                    @if($bkParentCalls->isNotEmpty() || $bkHomeVisits->isNotEmpty())
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @if($bkParentCalls->isNotEmpty())
                                <div class="p-4 rounded-2xl bg-rose-950/30 border border-rose-500/35 space-y-2">
                                    <h4 class="text-xs font-black uppercase text-rose-300">📣 Pemanggilan Orang Tua / Wali</h4>
                                    @foreach($bkParentCalls as $call)
                                        <div class="p-3 rounded-xl bg-slate-950/60 border border-slate-800 text-xs space-y-1">
                                            <div class="font-bold text-white">{{ $call->reason }}</div>
                                            <div class="text-slate-400">📅 {{ $call->call_date ? $call->call_date->translatedFormat('d M Y') : '-' }} {{ $call->call_time ?? '' }} &bull; {{ $call->place ?? 'Ruang BK' }}</div>
                                            @if($call->parent_agreement)
                                                <div class="text-emerald-300">Kesepakatan: {{ $call->parent_agreement }}</div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            @if($bkHomeVisits->isNotEmpty())
                                <div class="p-4 rounded-2xl bg-indigo-950/30 border border-indigo-500/35 space-y-2">
                                    <h4 class="text-xs font-black uppercase text-indigo-300">🏠 Kunjungan Rumah (Home Visit)</h4>
                                    @foreach($bkHomeVisits as $hv)
                                        <div class="p-3 rounded-xl bg-slate-950/60 border border-slate-800 text-xs space-y-1">
                                            <div class="font-bold text-white">{{ $hv->case_background }}</div>
                                            <div class="text-slate-400">📅 {{ $hv->visit_date ? $hv->visit_date->translatedFormat('d M Y') : '-' }} &bull; Hasil: {{ $hv->visit_result ?? '-' }}</div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endif

                    @if($bkCounselingSessions->isNotEmpty() || $guidanceRecords->isNotEmpty())
                        <div class="space-y-2">
                            <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider">Riwayat Bimbingan Konseling</h4>
                            @foreach($bkCounselingSessions as $sess)
                                <div class="p-3.5 rounded-2xl bg-slate-950/60 border border-slate-800 text-xs">
                                    <div class="font-bold text-white">{{ $sess->topic ?? ($sess->category ?? 'Sesi Konseling') }}</div>
                                    <div class="text-slate-400 mt-0.5">{{ $sess->date ? \Carbon\Carbon::parse($sess->date)->translatedFormat('d M Y') : '-' }} &bull; Konselor: {{ $sess->counselor?->name ?? 'Guru BK' }}</div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if($bkPsychologicalResults->isNotEmpty())
                        @php $psi = $bkPsychologicalResults->first(); @endphp
                        <div class="p-4 rounded-2xl bg-fuchsia-950/25 border border-fuchsia-500/30 space-y-2 text-xs">
                            <div class="flex items-center justify-between">
                                <h4 class="font-black text-sm text-white">Hasil Tes Psikotes &amp; Minat Bakat ({{ $psi->holland_code ?? ($psi->dominant_dimension ?? 'RIASEC') }})</h4>
                                <span class="px-2.5 py-0.5 rounded bg-fuchsia-500/20 text-fuchsia-300 font-bold">{{ $psi->profile_label ?? 'Profil Siswa' }}</span>
                            </div>
                            <p class="text-slate-300">{{ $psi->analysis_summary }}</p>
                            @if($psi->study_recommendations)
                                <p class="text-fuchsia-200 font-semibold">Rekomendasi Studi Lanjut: {{ $psi->study_recommendations }}</p>
                            @endif
                        </div>
                    @elseif($bkParentCalls->isEmpty() && $bkHomeVisits->isEmpty() && $bkCounselingSessions->isEmpty())
                        <div class="p-6 text-center text-slate-400 text-xs bg-slate-950/40 rounded-2xl border border-slate-800">Belum ada catatan sesi bimbingan atau hasil psikotes BK untuk ananda.</div>
                    @endif
                </div>

                <!-- TAB 11: PERPUSTAKAAN & LITERASI -->
                <div id="tab-pane-library" class="portal-tab-pane {{ $activeTab === 'library' ? '' : 'hidden' }} mt-6 space-y-4" data-portal-tab-content="library">
                    <div class="p-4 rounded-2xl bg-yellow-950/20 border border-yellow-900/50 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h4 class="text-sm font-extrabold text-white">Aktivitas Peminjaman Buku &amp; Kunjungan Perpustakaan</h4>
                            <p class="text-xs text-slate-400">Total kunjungan pustaka: <strong class="text-yellow-300">{{ $libraryVisitsCount }}x</strong> &bull; Buku sedang dipinjam: <strong class="text-white">{{ $libraryActiveLoansCount }}</strong> @if($libraryOverdueCount > 0)<span class="text-rose-400 font-bold">({{ $libraryOverdueCount }} lewat jatuh tempo)</span>@endif</p>
                        </div>
                    </div>

                    @if($libraryLoans->isNotEmpty())
                        <div class="overflow-x-auto rounded-2xl border border-slate-800">
                            <table class="w-full text-left text-xs text-slate-300">
                                <thead class="bg-slate-950/80 text-slate-400 font-bold uppercase text-[10px] border-b border-slate-800">
                                    <tr>
                                        <th class="p-3">Judul Buku</th>
                                        <th class="p-3">Tgl Pinjam</th>
                                        <th class="p-3">Jatuh Tempo</th>
                                        <th class="p-3 text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-800/80 bg-slate-900/50">
                                    @foreach($libraryLoans as $loan)
                                        <tr>
                                            <td class="p-3 font-bold text-white">{{ $loan->book?->title ?? 'Buku Perpustakaan' }}</td>
                                            <td class="p-3">{{ $loan->loan_date ? $loan->loan_date->format('d M Y') : '-' }}</td>
                                            <td class="p-3">{{ $loan->due_date ? $loan->due_date->format('d M Y') : '-' }}</td>
                                            <td class="p-3 text-center">{{ in_array(strtoupper((string)$loan->status), ['RETURNED', 'DIKEMBALIKAN']) ? '✓ Dikembalikan' : 'Sedang Dipinjam' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="p-6 text-center text-slate-400 text-xs bg-slate-950/40 rounded-2xl border border-slate-800">Belum ada riwayat peminjaman buku perpustakaan.</div>
                    @endif
                </div>

                <!-- TAB 12: JADWAL KBM RESMI & AGENDA KBM -->
                <div id="tab-pane-schedule" class="portal-tab-pane {{ $activeTab === 'schedule' ? '' : 'hidden' }} mt-6 space-y-5" data-portal-tab-content="schedule">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <h4 class="text-sm font-extrabold text-white">Jadwal KBM &amp; Agenda Belajar Harian Kelas {{ $student->schoolClass?->name ?? '' }}</h4>
                            @if($activeTimetable)
                                <p class="text-[11px] text-cyan-300 mt-0.5">
                                    Jadwal Master Terpublikasi: {{ $activeTimetable->name }} &bull; Hari Ini: <strong>{{ $todayIndonesianDay }}</strong>
                                </p>
                            @endif
                        </div>
                    </div>

                    @if($activeTimetable && $masterTimetableEntries->isNotEmpty())
                        @php
                            $entriesByDay = $masterTimetableEntries->groupBy('day');
                            $periodsByDay = $masterTimetablePeriods->groupBy('day');
                            $daysToShow = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];
                        @endphp
                        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                            @foreach($daysToShow as $dayName)
                                @php
                                    $dayEntries = ($entriesByDay->get($dayName) ?? collect())->sortBy('period_number');
                                    $isTodayBox = ($todayIndonesianDay === $dayName);
                                @endphp
                                <div class="p-4 rounded-2xl border {{ $isTodayBox ? 'bg-cyan-950/30 border-cyan-500/50' : 'bg-slate-950/60 border-slate-800' }} space-y-2.5">
                                    <div class="flex items-center justify-between border-b border-slate-800/80 pb-2">
                                        <span class="text-xs font-black uppercase tracking-wider {{ $isTodayBox ? 'text-cyan-300' : 'text-white' }}">{{ $dayName }}</span>
                                        @if($isTodayBox)
                                            <span class="px-2 py-0.5 rounded-md bg-cyan-500/20 text-cyan-200 text-[10px] font-bold">HARI INI</span>
                                        @endif
                                    </div>
                                    <div class="space-y-1.5">
                                        @forelse($dayEntries as $mEntry)
                                            @php
                                                $sTime = substr((string) ($mEntry->start_time ?? $mEntry->period?->start_time ?? ''), 0, 5);
                                                $eTime = substr((string) ($mEntry->end_time ?? $mEntry->period?->end_time ?? ''), 0, 5);
                                            @endphp
                                            <div class="p-2.5 rounded-xl bg-slate-900/70 border border-slate-800/80 text-xs flex items-start justify-between gap-2">
                                                <div class="min-w-0">
                                                    <div class="font-bold text-white truncate">{{ $mEntry->subject?->name ?? 'Mata Pelajaran' }}</div>
                                                    <div class="text-[10px] text-slate-400 truncate">{{ $mEntry->teacher?->name ?? 'Guru Pengampu' }}</div>
                                                </div>
                                                <div class="text-right shrink-0">
                                                    <span class="block text-[10px] font-black text-indigo-300">JP {{ $mEntry->period_number }}</span>
                                                    @if($sTime && $eTime)
                                                        <span class="block text-[10px] font-mono text-slate-400">{{ $sTime }}-{{ $eTime }}</span>
                                                    @endif
                                                </div>
                                            </div>
                                        @empty
                                            <div class="text-[11px] text-slate-500 italic py-2">Tidak ada jam pelajaran tercatat.</div>
                                        @endforelse
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @elseif($classSchedules->isNotEmpty())
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2.5">
                            @foreach($classSchedules as $cs)
                                <div class="p-3 rounded-2xl bg-slate-950/60 border border-slate-800 text-xs space-y-1">
                                    <div class="flex items-center justify-between">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase bg-indigo-500/20 text-indigo-300">{{ $cs->day_of_week }}</span>
                                        <span class="text-[10px] font-mono text-slate-400">{{ substr((string)$cs->start_time, 0, 5) }} - {{ substr((string)$cs->end_time, 0, 5) }}</span>
                                    </div>
                                    <div class="font-bold text-white">{{ $cs->subject?->name ?? 'Mapel' }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $cs->teacher?->name ?? 'Guru Pengampu' }}</div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="p-6 text-center text-slate-400 text-xs bg-slate-950/40 rounded-2xl border border-slate-800">Jadwal KBM kelas belum dipublikasikan.</div>
                    @endif

                    @if($classAgendas->isNotEmpty())
                        <div class="space-y-2">
                            <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider">Agenda KBM Kelas Terkini</h4>
                            @foreach($classAgendas->take(6) as $agenda)
                                <div class="p-3.5 rounded-2xl bg-slate-950/60 border border-slate-800 text-xs">
                                    <div class="flex items-center justify-between font-bold text-white">
                                        <span>{{ $agenda->subject }}: {{ $agenda->learning_topic }}</span>
                                        <span class="text-[10px] text-slate-400">{{ $agenda->date ? $agenda->date->format('d M Y') : '-' }}</span>
                                    </div>
                                    <p class="text-slate-300 mt-1">{{ $agenda->activities_summary }}</p>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- TAB 13: EKSTRAKURIKULER & PRESENSI LATIHAN -->
                <div id="tab-pane-extracurricular" class="portal-tab-pane {{ $activeTab === 'extracurricular' ? '' : 'hidden' }} mt-6 space-y-4" data-portal-tab-content="extracurricular">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @forelse($student->extracurriculars as $ex)
                            <div class="p-4 rounded-2xl bg-slate-950/60 border border-slate-800 text-xs space-y-1">
                                <div class="flex items-center justify-between">
                                    <span class="font-extrabold text-white text-sm">{{ $ex->name }}</span>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-sky-500/20 text-sky-300">{{ $ex->pivot->role ?? 'Anggota' }}</span>
                                </div>
                                <div class="text-slate-400">Pembina: <strong class="text-slate-200">{{ $ex->teacher?->name ?? 'Pembina Ekskul' }}</strong></div>
                            </div>
                        @empty
                            <div class="col-span-2 p-6 text-center text-slate-400 text-xs bg-slate-950/40 rounded-2xl border border-slate-800">Ananda belum terdaftar pada kegiatan ekstrakurikuler sekolah.</div>
                        @endforelse
                    </div>

                    @if($extraKurnasScores->isNotEmpty() || ($extraStats['total'] ?? 0) > 0)
                        <div class="p-4 rounded-2xl bg-slate-950/60 border border-slate-800 text-xs space-y-2">
                            <div class="font-bold text-white">Ringkasan Kehadiran Latihan Ekskul: {{ $extraStats['rate'] ?? 0 }}% ({{ $extraStats['hadir'] ?? 0 }} Hadir dari {{ $extraStats['total'] ?? 0 }} Pertemuan)</div>
                            @foreach($extraKurnasScores as $es)
                                <div class="text-slate-300">&bull; <strong>{{ $es->extracurricular?->name ?? 'Ekstrakurikuler' }}</strong>: Predikat <strong>{{ $es->predicate }}</strong> — {{ $es->description }}</div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <!-- Panel Partisipasi Demokrasi Sekolah (E-Voting OSIS / MPK / Ekskul) -->
            @if(($activeElections ?? collect())->isNotEmpty())
                <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-5 sm:p-6 space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <h3 class="text-sm font-black text-sky-300 uppercase tracking-wider flex items-center gap-2">
                            <span>🗳️</span> Partisipasi Demokrasi Sekolah (E-Voting OSIS / MPK / Ekskul)
                        </h3>
                        <span class="text-[11px] text-slate-400">Hanya menampilkan status partisipasi; pilihan suara tetap rahasia</span>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                        @foreach($activeElections as $el)
                            <div class="p-3.5 rounded-2xl bg-slate-950/60 border border-slate-800 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="font-bold text-white truncate">{{ $el->title }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $el->period_label ?? 'Periode Aktif' }} &bull; Status: {{ strtoupper((string) $el->effective_state) }}</div>
                                </div>
                                @if($el->has_student_voted)
                                    <span class="px-2.5 py-1 rounded-lg bg-emerald-500/20 text-emerald-300 text-[10px] font-black shrink-0">✓ SUDAH MEMILIH</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-lg bg-amber-500/20 text-amber-300 text-[10px] font-bold shrink-0">BELUM MEMILIH</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Panel Panduan Pendampingan Orang Tua di Rumah -->
            @if(!empty($parentAdvice))
                <div class="bg-gradient-to-br from-emerald-950/40 via-slate-900 to-indigo-950/40 border border-emerald-800/40 rounded-3xl p-5 sm:p-6 space-y-3">
                    <h3 class="text-sm font-black text-emerald-300 uppercase tracking-wider flex items-center gap-2">
                        <span>🤝</span> Rekomendasi Pendampingan Orang Tua di Rumah
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs text-slate-200">
                        @foreach($parentAdvice as $idx => $advice)
                            <div class="p-3.5 rounded-2xl bg-slate-950/60 border border-slate-800 flex items-start gap-2.5">
                                <span class="w-5 h-5 rounded-full bg-emerald-500/20 text-emerald-300 font-black text-[10px] flex items-center justify-center shrink-0">{{ $idx + 1 }}</span>
                                <span class="leading-relaxed">{{ $advice }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        @endif

    </main>

    <footer class="border-t border-slate-800/80 bg-slate-900/40 mt-12 py-6 text-center text-xs text-slate-500">
        <div class="max-w-7xl mx-auto px-4">
            <p>&copy; {{ date('Y') }} {{ $schoolName }}. Sistem Informasi Manajemen Sekolah Terpadu SIS-SMA1LE.</p>
            <p class="text-[11px] text-slate-400 mt-1">Portal Pemantauan Orang Tua Tanpa Login Berbasis NISN Siswa</p>
        </div>
    </footer>

    <script>
        window.toggleAttPeriodInputs = function(periodValue) {
            const map = {
                daily: 'att-input-daily',
                weekly: 'att-input-weekly',
                monthly: 'att-input-monthly',
                custom: 'att-input-custom'
            };
            Object.entries(map).forEach(function([key, elId]) {
                const el = document.getElementById(elId);
                if (!el) return;
                if (key === periodValue) {
                    el.classList.remove('hidden');
                } else {
                    el.classList.add('hidden');
                }
            });
        };

        window.switchPortalTab = function(targetTab) {
            window.activePortalTab = targetTab;
            const panels = document.querySelectorAll('[data-portal-tab-content]');
            panels.forEach(function(panel) {
                if (panel.getAttribute('data-portal-tab-content') === targetTab) {
                    panel.classList.remove('hidden');
                    panel.style.display = 'block';
                } else {
                    panel.classList.add('hidden');
                    panel.style.display = 'none';
                }
            });

            const tabColors = {
                attendance: 'bg-indigo-600',
                permits: 'bg-sky-600',
                habits: 'bg-emerald-600',
                achievements: 'bg-amber-600',
                violations: 'bg-rose-600',
                lms: 'bg-indigo-600',
                worship: 'bg-teal-600',
                tadarus: 'bg-emerald-600',
                kurnas: 'bg-violet-600',
                counseling: 'bg-fuchsia-600',
                library: 'bg-yellow-600',
                schedule: 'bg-cyan-600',
                extracurricular: 'bg-sky-600'
            };
            const allColors = ['bg-indigo-600', 'bg-sky-600', 'bg-emerald-600', 'bg-amber-600', 'bg-rose-600', 'bg-teal-600', 'bg-violet-600', 'bg-fuchsia-600', 'bg-yellow-600', 'bg-cyan-600'];

            document.querySelectorAll('[data-portal-tab-btn]').forEach(function(btn) {
                const bTab = btn.getAttribute('data-portal-tab-btn');
                allColors.forEach(function(cls) { btn.classList.remove(cls); });
                if (bTab === targetTab) {
                    btn.classList.remove('bg-slate-800/80', 'text-slate-300', 'font-medium', 'border-slate-700/60');
                    btn.classList.add(tabColors[targetTab] || 'bg-indigo-600', 'text-white', 'font-extrabold', 'shadow-md', 'border-transparent');
                } else {
                    btn.classList.remove('text-white', 'font-extrabold', 'shadow-md', 'border-transparent');
                    btn.classList.add('bg-slate-800/80', 'text-slate-300', 'font-medium', 'border-slate-700/60');
                }
            });
        };
    </script>
</body>
</html>
