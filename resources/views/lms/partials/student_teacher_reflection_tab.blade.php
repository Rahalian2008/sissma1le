@php
    $nowWib = $nowWib ?? \Carbon\Carbon::now('Asia/Jakarta');
    $todayDateWib = $todayDateWib ?? $nowWib->toDateString();
    $todayFormattedWib = $todayFormattedWib ?? $nowWib->copy()->locale('id')->translatedFormat('l, d F Y');
    $hasExplicitCourseSchedule = $hasExplicitCourseSchedule ?? $courseClass->hasExplicitSchedule();
    $activeReflectionSlot = $activeReflectionSlot ?? $courseClass->getActiveScheduleSlot($nowWib, true);
    $courseScheduleSlots = $courseScheduleSlots ?? collect($courseClass->getNormalizedSchedulesList(true));
    $todayReflectionForActiveSlot = $todayReflectionForActiveSlot ?? null;
@endphp

<div class="space-y-6">
    <!-- Header Banner -->
    <div class="p-5 sm:p-6 rounded-3xl bg-gradient-to-r from-indigo-950 via-slate-900 to-cyan-950 border border-indigo-800/50 text-white shadow-lg space-y-4">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="space-y-1.5 max-w-2xl">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-indigo-500/20 border border-indigo-400/30 text-indigo-200 text-[11px] font-bold uppercase tracking-wider">
                    <span>💬 Evaluasi &amp; Refleksi Pembelajaran Dua Arah</span>
                </div>
                <h2 class="text-lg sm:text-xl font-black tracking-tight text-white">
                    Refleksi &amp; Penilaian Siswa Terhadap Pembelajaran Guru
                </h2>
                <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                    Mata Pelajaran: <strong>{{ $courseClass->subject->name ?? '-' }}</strong> • Guru Pengampu: <strong>{{ $courseClass->teacher->name ?? '-' }}</strong> • Kelas <strong>{{ $courseClass->schoolClass->name ?? '-' }}</strong>
                </p>
            </div>
            <div class="flex items-center gap-3 shrink-0">
                <div class="px-4 py-2.5 rounded-2xl bg-slate-800/60 border border-slate-700 text-center">
                    <div class="text-[10px] font-bold uppercase text-slate-400">Rerata Skor Guru</div>
                    <div class="text-xl font-black text-amber-300">
                        {{ ($reflectionAnalytics['count'] ?? 0) > 0 ? number_format($reflectionAnalytics['avg_overall'], 1) . ' / 5.0' : 'Belum Ada' }}
                    </div>
                </div>
                <div class="px-4 py-2.5 rounded-2xl bg-slate-800/60 border border-slate-700 text-center">
                    <div class="text-[10px] font-bold uppercase text-slate-400">Total Refleksi</div>
                    <div class="text-xl font-black text-emerald-300">{{ $reflectionAnalytics['count'] ?? 0 }}</div>
                </div>
            </div>
        </div>

        <!-- Bar Tanggal Hari Ini & Status Jadwal Aktif -->
        <div class="pt-3 border-t border-slate-800/80 flex flex-wrap items-center justify-between gap-2.5 text-xs">
            <div class="flex flex-wrap items-center gap-2">
                <span class="px-3 py-1.5 rounded-xl bg-slate-800/80 border border-slate-700 text-cyan-200 font-bold">
                    📅 Tanggal: {{ $todayFormattedWib }} ({{ $nowWib->format('H:i') }} WIB)
                </span>
                @if($activeReflectionSlot)
                    <span class="px-3 py-1.5 rounded-xl bg-emerald-500/20 border border-emerald-400/40 text-emerald-200 font-bold">
                        🟢 Sesi Pelajaran Aktif: {{ $activeReflectionSlot['day'] }} • {{ $activeReflectionSlot['label'] }}
                    </span>
                @elseif(! $hasExplicitCourseSchedule)
                    <span class="px-3 py-1.5 rounded-xl bg-amber-500/20 border border-amber-400/40 text-amber-200 font-bold">
                        ⚠️ Jadwal Pelajaran Kelas Belum Diatur
                    </span>
                @else
                    <span class="px-3 py-1.5 rounded-xl bg-amber-500/20 border border-amber-400/40 text-amber-200 font-bold">
                        🔒 Di Luar Jam Jadwal Pelajaran Kelas
                    </span>
                @endif
            </div>

            @if($courseScheduleSlots->isNotEmpty())
                <div class="flex flex-wrap items-center gap-1.5">
                    @foreach($courseScheduleSlots as $slot)
                        @php $isSlotActive = (bool) ($slot['is_active_now'] ?? false); @endphp
                        <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold border {{ $isSlotActive ? 'bg-emerald-600 text-white border-emerald-400' : 'bg-slate-800/80 text-slate-300 border-slate-700' }}">
                            🗓️ {{ $slot['day'] }} ({{ $slot['start_time'] }} - {{ $slot['end_time'] }} WIB)
                        </span>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <!-- Flash Alerts -->
    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-xs font-semibold">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-xs font-semibold">
            {{ session('error') }}
        </div>
    @endif

    <!-- Flash Validation Errors if any -->
    @if($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-xs space-y-1">
            <div class="font-bold">Gagal mengirim refleksi:</div>
            <ul class="list-disc pl-5 space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if($isStudent && $student)
        @if($activeReflectionSlot && ! $todayReflectionForActiveSlot)
            <!-- FORM REFLEKSI & PENILAIAN SISWA TERHADAP GURU -->
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-5 sm:p-6 shadow-xs space-y-5">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-800 pb-3">
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900 dark:text-white flex items-center gap-2">
                            <span>✍️ Tulis Refleksi &amp; Penilaian untuk Guru Pengampu</span>
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Ditulis setiap jadwal pelajaran berlangsung di kelas. Berikan umpan balik jujur dan santun mengenai penjelasan guru, kenyamanan belajar, serta saran untuk pertemuan berikutnya.
                        </p>
                    </div>
                    <div class="px-3.5 py-2 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-xs font-extrabold shrink-0">
                        📅 {{ $todayFormattedWib }} • {{ $activeReflectionSlot['label'] }}
                    </div>
                </div>

                <form action="{{ route('lms.student_reflections.store', $courseClass->id) }}" method="POST" class="space-y-5">
                    @csrf
                    <input type="hidden" name="reflection_date" value="{{ $todayDateWib }}">
                    <input type="hidden" name="schedule_slot" value="{{ $activeReflectionSlot['label'] }}">

                    <!-- Tanggal & Jadwal Pelajaran Aktif -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 p-4 rounded-2xl bg-indigo-50/70 dark:bg-indigo-950/30 border border-indigo-200 dark:border-indigo-800">
                        <div>
                            <label class="block text-xs font-bold text-indigo-900 dark:text-indigo-200 mb-1.5">
                                📅 Tanggal Jadwal Pelajaran
                            </label>
                            <input type="text"
                                   readonly
                                   value="{{ $todayFormattedWib }}"
                                   class="w-full text-xs font-bold rounded-xl border border-indigo-200 dark:border-indigo-700 bg-white dark:bg-slate-900 px-3.5 py-2.5 text-slate-900 dark:text-white cursor-not-allowed">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-indigo-900 dark:text-indigo-200 mb-1.5">
                                🕒 Sesi Jadwal Pelajaran Kelas
                            </label>
                            <input type="text"
                                   readonly
                                   value="{{ $activeReflectionSlot['day'] }} • {{ $activeReflectionSlot['label'] }}"
                                   class="w-full text-xs font-bold rounded-xl border border-indigo-200 dark:border-indigo-700 bg-white dark:bg-slate-900 px-3.5 py-2.5 text-emerald-700 dark:text-emerald-300 cursor-not-allowed">
                        </div>
                    </div>

                    <!-- Topik & Pemahaman -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                            Topik / Materi Pertemuan yang Dinilai
                        </label>
                        <input type="text"
                               name="topic_or_meeting"
                               list="lms-course-topics-list"
                               value="{{ old('topic_or_meeting') }}"
                               placeholder="Contoh: Penjelasan Bab 2 atau Pertemuan Hari Ini"
                               class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-slate-900 dark:text-white">
                        @if(isset($courseTopics) && $courseTopics->isNotEmpty())
                            <datalist id="lms-course-topics-list">
                                @foreach($courseTopics as $tpName)
                                    <option value="{{ $tpName }}"></option>
                                @endforeach
                            </datalist>
                        @endif
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                            Tingkat Pemahaman Anda Saat Diajar Guru Ini *
                        </label>
                        <select name="understanding_level" required class="w-full text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-slate-900 dark:text-white font-semibold">
                            <option value="SANGAT_PAHAM" {{ old('understanding_level') === 'SANGAT_PAHAM' ? 'selected' : '' }}>🌟 Sangat Paham (Penjelasan sangat jelas)</option>
                            <option value="PAHAM" {{ old('understanding_level', 'PAHAM') === 'PAHAM' ? 'selected' : '' }}>✅ Paham (Sebagian besar materi dipahami)</option>
                            <option value="CUKUP_PAHAM" {{ old('understanding_level') === 'CUKUP_PAHAM' ? 'selected' : '' }}>💡 Cukup Paham (Masih ada bagian perlu contoh lagi)</option>
                            <option value="PERLU_PENDALAMAN" {{ old('understanding_level') === 'PERLU_PENDALAMAN' ? 'selected' : '' }}>📌 Perlu Penjelasan Ulang (Kesulitan memahami konsep)</option>
                        </select>
                    </div>
                </div>

                <!-- 4 Indikator Rating Bintang 1-5 -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-2">
                        Penilaian Kinerja Pembelajaran Guru (Skala 1 = Kurang s.d. 5 = Sangat Baik) *
                    </label>
                    @php
                        $ratingDimensions = [
                            ['field' => 'clarity_rating', 'title' => 'Kejelasan Penjelasan', 'desc' => 'Penyampaian konsep mudah dipahami & runtut'],
                            ['field' => 'interaction_rating', 'title' => 'Interaktivitas & Komunikasi', 'desc' => 'Terbuka atas pertanyaan & sabar membimbing'],
                            ['field' => 'mastery_rating', 'title' => 'Penguasaan Materi & Kelas', 'desc' => 'Metode mengajar menarik & kelas kondusif'],
                            ['field' => 'feedback_rating', 'title' => 'Umpan Balik & Motivasi', 'desc' => 'Membantu kesulitan belajar & memberi semangat'],
                        ];
                    @endphp
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        @foreach($ratingDimensions as $dim)
                            @php $oldVal = (int) old($dim['field'], 5); @endphp
                            <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 space-y-2">
                                <div>
                                    <div class="text-xs font-extrabold text-slate-800 dark:text-slate-200">{{ $dim['title'] }}</div>
                                    <div class="text-[10.5px] text-slate-500 dark:text-slate-400">{{ $dim['desc'] }}</div>
                                </div>
                                <select name="{{ $dim['field'] }}" required class="w-full text-xs font-bold rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 px-2.5 py-2 text-amber-600 dark:text-amber-300">
                                    <option value="5" {{ $oldVal === 5 ? 'selected' : '' }}>⭐⭐⭐⭐⭐ (5 - Sangat Baik)</option>
                                    <option value="4" {{ $oldVal === 4 ? 'selected' : '' }}>⭐⭐⭐⭐ (4 - Baik)</option>
                                    <option value="3" {{ $oldVal === 3 ? 'selected' : '' }}>⭐⭐⭐ (3 - Cukup)</option>
                                    <option value="2" {{ $oldVal === 2 ? 'selected' : '' }}>⭐⭐ (2 - Perlu Ditingkatkan)</option>
                                    <option value="1" {{ $oldVal === 1 ? 'selected' : '' }}>⭐ (1 - Kurang)</option>
                                </select>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Starter Prompts -->
                <div class="space-y-2">
                    <div class="text-[11px] font-bold text-slate-600 dark:text-slate-400">
                        💡 Kalimat Pemantik Cepat (Klik untuk menambahkan ke uraian Anda):
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach([
                            'Penjelasan guru sangat jelas dan mudah dipahami.',
                            'Contoh soal dan analogi yang diberikan sangat membantu.',
                            'Suasana belajar bersama guru terasa nyaman dan interaktif.',
                            'Mohon tempo penyampaian sedikit diperlambat pada materi yang padat.',
                            'Akan lebih baik jika ditambah latihan soal atau diskusi kelompok.',
                        ] as $starter)
                            <button type="button"
                                    onclick="appendStudentReflectionStarter({{ json_encode($starter) }})"
                                    class="px-2.5 py-1 rounded-xl bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/50 dark:hover:bg-indigo-900/60 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800 text-[11px] font-semibold transition">
                                + {{ $starter }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <!-- Uraian Teks Refleksi Siswa -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                            Uraian Refleksi & Penilaian Terhadap Guru * (Min. 10 karakter)
                        </label>
                        <textarea name="reflection_text"
                                  id="student-reflection-textarea"
                                  rows="4"
                                  required
                                  minlength="10"
                                  placeholder="Ceritakan pengalaman belajar Anda: apakah penjelasan guru mudah dipahami, bagian mana yang paling menarik, atau hal yang masih membingungkan..."
                                  class="w-full text-xs rounded-2xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 p-3 text-slate-900 dark:text-white">{{ old('reflection_text') }}</textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                            Saran & Harapan untuk Pembelajaran Berikutnya (Opsional)
                        </label>
                        <textarea name="constructive_suggestion"
                                  rows="4"
                                  placeholder="Tuliskan saran positif Anda agar pertemuan berikutnya lebih mudah dipahami (misal: perbanyak praktikum, ringkasan rumus, sesi tanya jawab)..."
                                  class="w-full text-xs rounded-2xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 p-3 text-slate-900 dark:text-white">{{ old('constructive_suggestion') }}</textarea>
                    </div>
                </div>

                    <!-- Anonymity Toggle & Submit -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-3 border-t border-slate-100 dark:border-slate-800">
                        <label class="inline-flex items-center gap-2 text-xs text-slate-600 dark:text-slate-300 cursor-pointer">
                            <input type="checkbox" name="is_anonymous" value="1" {{ old('is_anonymous') ? 'checked' : '' }} class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            <span><strong>Kirim secara Anonim</strong> (Nama Anda disembunyikan di tampilan guru)</span>
                        </label>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold shadow-sm transition">
                            📩 Kirim Refleksi &amp; Penilaian
                        </button>
                    </div>
                </form>
            </div>
        @elseif($activeReflectionSlot && $todayReflectionForActiveSlot)
            <div class="p-5 sm:p-6 rounded-3xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-sm sm:text-base font-extrabold text-emerald-900 dark:text-emerald-200">
                        ✅ Refleksi &amp; Penilaian Jadwal Hari Ini Sudah Terkirim
                    </h3>
                    <span class="px-3 py-1 rounded-xl bg-white/80 dark:bg-slate-900 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-700 text-xs font-extrabold">
                        ⭐ {{ number_format($todayReflectionForActiveSlot->averageRating(), 1) }} / 5.0
                    </span>
                </div>
                <p class="text-xs text-emerald-800 dark:text-emerald-300 leading-relaxed">
                    Anda telah mengisi refleksi untuk jadwal <strong>{{ $todayFormattedWib }}</strong> sesi <strong>{{ $activeReflectionSlot['day'] }} • {{ $activeReflectionSlot['label'] }}</strong>. Form refleksi akan aktif kembali secara otomatis setiap kali ada jadwal pelajaran berikutnya di kelas ini.
                </p>
            </div>
        @else
            <div class="p-5 sm:p-6 rounded-3xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 space-y-2.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-sm sm:text-base font-extrabold text-amber-900 dark:text-amber-200">
                        🔒 Form Refleksi Guru Pengampu Aktif Sesuai Jadwal Pelajaran Kelas
                    </h3>
                    <span class="px-3 py-1 rounded-xl bg-white/80 dark:bg-slate-900 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-700 text-xs font-bold">
                        📅 {{ $todayFormattedWib }} • {{ $nowWib->format('H:i') }} WIB
                    </span>
                </div>
                <p class="text-xs text-amber-800 dark:text-amber-300 leading-relaxed">
                    Siswa mengisi refleksi dan penilaian untuk guru pengampu pada setiap jadwal pelajaran kelas berlangsung ({{ $hasExplicitCourseSchedule ? $courseClass->schedule_text : 'Jadwal kelas belum ditetapkan' }}). Silakan kembali pada jam pelajaran tersebut atau lihat riwayat refleksi Anda di bawah ini.
                </p>
            </div>
        @endif
    @endif

    @php
        $canSeeAllReflections = $canManage || ($canViewTeacherReflections ?? false);
    @endphp

    @if($canSeeAllReflections && ($reflectionAnalytics['count'] ?? 0) > 0)
        <!-- ANALITIK PERSEPSI SISWA UNTUK GURU & KURIKULUM -->
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-5 sm:p-6 shadow-xs space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 dark:border-slate-800 pb-3">
                <div>
                    <h3 class="text-base font-extrabold text-slate-900 dark:text-white">📊 Analisis Persepsi & Kepuasan Siswa</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Agregat penilaian siswa terhadap keterpahaman materi dan metode pembelajaran guru</p>
                </div>
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                    {{ $reflectionAnalytics['count'] }} Masukan Siswa
                </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
                @foreach([
                    ['label' => 'Kejelasan Penjelasan', 'score' => $reflectionAnalytics['avg_clarity'], 'bar' => 'bg-indigo-600'],
                    ['label' => 'Interaktivitas & Komunikasi', 'score' => $reflectionAnalytics['avg_interaction'], 'bar' => 'bg-emerald-600'],
                    ['label' => 'Penguasaan Materi & Kelas', 'score' => $reflectionAnalytics['avg_mastery'], 'bar' => 'bg-cyan-600'],
                    ['label' => 'Umpan Balik & Motivasi', 'score' => $reflectionAnalytics['avg_feedback'], 'bar' => 'bg-amber-500'],
                ] as $metric)
                    <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 space-y-2">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-bold text-slate-700 dark:text-slate-300">{{ $metric['label'] }}</span>
                            <span class="font-black text-slate-900 dark:text-white">{{ number_format($metric['score'], 1) }}/5</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-slate-200 dark:bg-slate-700 overflow-hidden">
                            <div class="h-full rounded-full {{ $metric['bar'] }}" style="width: {{ min(100, ($metric['score'] / 5) * 100) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-xs">
                <div class="p-3 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800">
                    <div class="text-[11px] font-bold text-emerald-700 dark:text-emerald-300">Sangat Paham</div>
                    <div class="text-lg font-black text-emerald-900 dark:text-emerald-100">{{ $reflectionAnalytics['understanding_counts']['SANGAT_PAHAM'] }}</div>
                </div>
                <div class="p-3 rounded-xl bg-sky-50 dark:bg-sky-950/30 border border-sky-200 dark:border-sky-800">
                    <div class="text-[11px] font-bold text-sky-700 dark:text-sky-300">Paham</div>
                    <div class="text-lg font-black text-sky-900 dark:text-sky-100">{{ $reflectionAnalytics['understanding_counts']['PAHAM'] }}</div>
                </div>
                <div class="p-3 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800">
                    <div class="text-[11px] font-bold text-amber-700 dark:text-amber-300">Cukup Paham</div>
                    <div class="text-lg font-black text-amber-900 dark:text-amber-100">{{ $reflectionAnalytics['understanding_counts']['CUKUP_PAHAM'] }}</div>
                </div>
                <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800">
                    <div class="text-[11px] font-bold text-rose-700 dark:text-rose-300">Perlu Penjelasan Ulang</div>
                    <div class="text-lg font-black text-rose-900 dark:text-rose-100">{{ $reflectionAnalytics['understanding_counts']['PERLU_PENDALAMAN'] }}</div>
                </div>
            </div>
        </div>
    @endif

    <!-- DAFTAR REFLEKSI MASUK -->
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <h3 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">
                {{ $canSeeAllReflections ? 'Daftar Uraian Refleksi & Masukan Siswa' : 'Riwayat Refleksi Saya pada Mata Pelajaran Ini' }}
            </h3>
            <span class="text-xs font-bold text-slate-500">{{ $courseTeacherReflections->count() }} catatan</span>
        </div>

        @if($courseTeacherReflections->isEmpty())
            <div class="p-12 text-center bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800">
                <p class="text-sm font-bold text-slate-700 dark:text-slate-300">
                    {{ $isStudent ? 'Anda belum mengirimkan refleksi pembelajaran untuk mata pelajaran ini.' : 'Belum ada siswa yang mengirimkan refleksi pembelajaran untuk kelas ini.' }}
                </p>
            </div>
        @else
            <div class="space-y-4">
                @foreach($courseTeacherReflections as $item)
                    @php
                        $isPrivilegedViewer = Auth::check() && Auth::user()->hasAnyRole(['super_admin', 'admin']);
                        $displayAuthor = ($item->is_anonymous && $canSeeAllReflections && ! $isPrivilegedViewer)
                            ? 'Siswa Kelas (Anonim)'
                            : ($item->student->name ?? 'Siswa');
                        $avgScore = $item->averageRating();
                    @endphp
                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-5 shadow-xs space-y-3.5">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 dark:border-slate-800 pb-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-extrabold text-slate-900 dark:text-white">{{ $displayAuthor }}</span>
                                    @if($item->is_anonymous)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">Anonim</span>
                                    @endif
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800">
                                        {{ $item->understanding_label }}
                                    </span>
                                </div>
                                <div class="flex flex-wrap items-center gap-2 text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                                    <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 font-bold text-slate-700 dark:text-slate-200">
                                        📅 {{ $item->formatted_reflection_date }}
                                    </span>
                                    @if($item->schedule_slot)
                                        <span class="px-2 py-0.5 rounded-md bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 font-bold text-emerald-700 dark:text-emerald-300">
                                            🕒 {{ $item->schedule_slot }}
                                        </span>
                                    @endif
                                    <span>Topik: <strong>{{ $item->topic_or_meeting ?: 'Umum' }}</strong></span>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <span class="px-3 py-1 rounded-xl bg-amber-50 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800 text-xs font-black">
                                    ⭐ {{ number_format($avgScore, 1) }} / 5.0
                                </span>
                                @if(($isStudent && $student && (int) $student->id === (int) $item->student_id) || $isPrivilegedViewer)
                                    <form method="POST" action="{{ route('lms.student_reflections.destroy', ['courseClass' => $courseClass->id, 'reflection' => $item->id]) }}" onsubmit="return confirm('Hapus catatan refleksi ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-xl text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40 text-xs font-bold transition">
                                            Hapus
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-[11px]">
                            <div class="px-2.5 py-1.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 text-slate-700 dark:text-slate-300">
                                Penjelasan: <strong>{{ $item->clarity_rating }}/5</strong>
                            </div>
                            <div class="px-2.5 py-1.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 text-slate-700 dark:text-slate-300">
                                Interaksi: <strong>{{ $item->interaction_rating }}/5</strong>
                            </div>
                            <div class="px-2.5 py-1.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 text-slate-700 dark:text-slate-300">
                                Penguasaan: <strong>{{ $item->mastery_rating }}/5</strong>
                            </div>
                            <div class="px-2.5 py-1.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 text-slate-700 dark:text-slate-300">
                                Umpan Balik: <strong>{{ $item->feedback_rating }}/5</strong>
                            </div>
                        </div>

                        <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/50 border border-slate-100 dark:border-slate-800 text-xs text-slate-800 dark:text-slate-200 leading-relaxed whitespace-pre-line">
                            {{ $item->reflection_text }}
                        </div>

                        @if($item->constructive_suggestion)
                            <div class="p-3 rounded-2xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/60 text-xs text-amber-900 dark:text-amber-200">
                                <span class="font-bold">💡 Saran Siswa:</span> {{ $item->constructive_suggestion }}
                            </div>
                        @endif

                        @if($item->teacher_response)
                            <div class="p-3 rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/60 text-xs text-emerald-900 dark:text-emerald-200">
                                <div class="font-bold flex items-center justify-between">
                                    <span>👨‍🏫 Tanggapan Guru ({{ $item->responder->name ?? ($courseClass->teacher->name ?? 'Guru') }}):</span>
                                    <span class="text-[10px] text-emerald-600 dark:text-emerald-400">{{ $item->responded_at?->translatedFormat('d M Y H:i') }}</span>
                                </div>
                                <p class="mt-1">{{ $item->teacher_response }}</p>
                            </div>
                        @elseif($canSeeAllReflections)
                            <form method="POST" action="{{ route('lms.student_reflections.respond', ['courseClass' => $courseClass->id, 'reflection' => $item->id]) }}" class="flex flex-col sm:flex-row gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                                @csrf
                                <input type="text" name="teacher_response" required placeholder="Tulis tanggapan / komitmen tindak lanjut untuk siswa..." class="flex-1 text-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-slate-900 dark:text-white">
                                <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shrink-0 transition">
                                    Balas Refleksi
                                </button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
