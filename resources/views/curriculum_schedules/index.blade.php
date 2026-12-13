@extends('layouts.app')

@section('title', 'Jadwal Pembelajaran (Jadwal KBM) - Kurikulum')

@section('content')
<div class="space-y-6 pb-12" x-data="timetableApp()">
    <!-- Flash Banners -->
    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-xs font-bold flex items-center gap-3">
            <span>✅</span>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-xs font-bold space-y-2">
            <div class="flex items-center gap-2">
                <span>⚠️</span>
                <span>{{ session('error') }}</span>
            </div>
            @if(session('unplaced_blocks'))
                <ul class="list-disc pl-5 text-[11px] font-normal space-y-0.5 max-h-40 overflow-y-auto">
                    @foreach(session('unplaced_blocks') as $ub)
                        <li><strong>{{ $ub['class_name'] }}</strong> — {{ $ub['subject_name'] }} ({{ $ub['teacher_name'] }}, {{ $ub['jp'] }} JP): {{ $ub['reason'] }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    <!-- Hero Header -->
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-slate-950 via-indigo-950 to-slate-900 border border-indigo-800/40 p-6 sm:p-8 shadow-xl text-white">
        <div class="relative z-10 flex flex-col xl:flex-row xl:items-center justify-between gap-6">
            <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-3 py-1 rounded-full text-[11px] font-black uppercase tracking-wider bg-indigo-500/20 text-indigo-300 border border-indigo-400/30">
                        Kurikulum Nasional • Permendikdasmen 13/2025
                    </span>
                    <span class="px-3 py-1 rounded-full text-[11px] font-bold bg-sky-500/20 text-sky-200 border border-sky-400/30">
                        {{ $roleCapacityLabel }}
                    </span>
                    @if($timetable)
                        <span class="px-3 py-1 rounded-full text-[11px] font-black uppercase tracking-wider {{ $timetable->is_active ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-400/30' : 'bg-amber-500/20 text-amber-300 border border-amber-400/30' }}">
                            {{ $timetable->is_active ? 'AKTIF RESMI (SUMBER LMS & BEL)' : 'DRAF PENYUSUNAN' }}
                        </span>
                        @if(! $isScopedLearnerView)
                            <span class="px-3 py-1 rounded-full text-[11px] font-black uppercase tracking-wider {{ $conflictAudit['total_conflicts'] === 0 ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-400/30' : 'bg-rose-500/20 text-rose-300 border border-rose-400/30' }}">
                                {{ $conflictAudit['total_conflicts'] === 0 ? '🛡️ 0 Bentrok Terverifikasi' : '🚨 '.$conflictAudit['total_conflicts'].' Bentrok' }}
                            </span>
                        @endif
                    @endif
                </div>
                <h1 class="text-2xl sm:text-3xl font-black tracking-tight text-white">Jadwal Pembelajaran (Jadwal KBM)</h1>
                @if($canManage)
                    <p class="text-xs sm:text-sm text-indigo-200 max-w-2xl leading-relaxed">
                        Susun <strong>Master Jadwal Pembelajaran</strong> mulai dari <strong>1) Beban Jam Pelajaran Guru</strong> &rarr; <strong>2) Master Jam KBM</strong> &rarr; <strong>3) Generate Jadwal Jadi</strong> &rarr; lalu datanya diambil oleh <strong>LMS</strong> &amp; <strong>Bel Sekolah</strong>.
                    </p>
                @elseif($roleCapacity === 'student')
                    <p class="text-xs sm:text-sm text-indigo-200 max-w-2xl leading-relaxed">
                        Jadwal KBM resmi kelas <strong>{{ $classes->first()?->name ?? '-' }}</strong> yang telah dipublikasikan oleh Kurikulum (jam masuk, mata pelajaran, dan guru pengampu).
                    </p>
                @elseif($roleCapacity === 'parent')
                    <p class="text-xs sm:text-sm text-indigo-200 max-w-2xl leading-relaxed">
                        Pemantauan Jadwal KBM resmi kelas putra/putri Anda
                        @if($scopedStudents->isNotEmpty())
                            (<strong>{{ $scopedStudents->pluck('name')->implode(', ') }}</strong>)
                        @endif
                        sebagai acuan jam belajar anak di sekolah.
                    </p>
                @else
                    <p class="text-xs sm:text-sm text-indigo-200 max-w-2xl leading-relaxed">
                        Referensi dan monitoring resmi <strong>Jadwal KBM</strong> yang menjadi sumber waktu terintegrasi untuk <strong>LMS Pembelajaran</strong> dan <strong>Bel Sekolah</strong>.
                    </p>
                @endif
            </div>

            @if($canManage)
                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <button type="button" onclick="document.getElementById('modalCreateTimetable').classList.remove('hidden')"
                            class="px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 text-white text-xs font-bold transition cursor-pointer">
                        + Buat Draf Jadwal Baru
                    </button>

                    @if($timetable)
                        <form action="{{ route('curriculum_schedules.generate', $timetable->id) }}" method="POST"
                              onsubmit="return confirm('Jalankan mesin auto-generate jadwal anti-bentrok sekarang? Slot yang Anda kunci tetap dipertahankan.')">
                            @csrf
                            <input type="hidden" name="preserve_locked" value="1">
                            <button type="submit" class="px-4 py-2.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 text-xs font-black shadow-lg transition cursor-pointer">
                                ⚡ Generate Anti-Bentrok
                            </button>
                        </form>

                        <button type="button" onclick="document.getElementById('modalPublishSync').classList.remove('hidden')"
                                class="px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-black shadow-lg transition cursor-pointer">
                            🚀 Aktifkan &amp; Sinkron LMS + Bel
                        </button>
                    @endif
                </div>
            @endif
        </div>
    </div>

    <!-- Pemilih Jadwal + Statistik Ringkas -->
    @if($timetable)
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <form method="GET" action="{{ route('curriculum_schedules.index') }}" class="flex flex-wrap items-center gap-2 text-xs">
                <input type="hidden" name="tab" value="{{ $activeTab }}">
                <label class="font-bold text-slate-600 dark:text-slate-300">Pilih Versi Jadwal:</label>
                <select name="timetable_id" onchange="this.form.submit()" class="rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-white px-3 py-2 text-xs font-bold">
                    @foreach($timetables as $tt)
                        <option value="{{ $tt->id }}" {{ $tt->id === $timetable->id ? 'selected' : '' }}>
                            {{ $tt->name }} — {{ $tt->academicYear?->name ?? 'TA' }} Sem {{ $tt->semester }} {{ $tt->is_active ? '[AKTIF]' : '' }}
                        </option>
                    @endforeach
                </select>
            </form>

            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="px-3 py-1.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-bold">
                    ⏱️ Kapasitas: {{ $totalWeeklyKbmSlots }} JP/Minggu
                </span>
                @if($isScopedLearnerView)
                    <span class="px-3 py-1.5 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 font-bold">
                        🏫 Kelas: {{ $classes->firstWhere('id', $selectedClassId)?->name ?? '-' }} ({{ $entries->where('school_class_id', $selectedClassId)->count() }} JP)
                    </span>
                @else
                    <span class="px-3 py-1.5 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 font-bold">
                        🧩 Terjadwal: {{ $entries->count() }} / {{ $allocations->sum('weekly_jp') }} JP
                    </span>
                @endif
                <a href="{{ route('curriculum_schedules.print', ['timetable' => $timetable->id, 'mode' => $matrixMode, 'class_id' => $selectedClassId, 'teacher_id' => $selectedTeacherId]) }}" target="_blank"
                   class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-white font-bold transition">
                    🖨️ {{ $isScopedLearnerView ? 'Cetak Jadwal Kelas' : 'Cetak Resmi' }}
                </a>
                @if($canExportCsv)
                    <a href="{{ route('curriculum_schedules.export_csv', $timetable->id) }}"
                       class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold transition">
                        📥 Export CSV/Excel
                    </a>
                @endif
            </div>
        </div>

        <!-- Stepper + Tab Navigation (Urutan Resmi: 1. Beban JP Guru -> 2. Master Jam KBM -> 3. Generate Jadwal -> 4. Master LMS & Bel) -->
        <div class="flex flex-wrap items-center gap-1.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-2 shadow-xs">
            @if($canManage)
                <a href="{{ route('curriculum_schedules.index', ['timetable_id' => $timetable->id, 'tab' => 'allocations']) }}"
                   class="px-3.5 py-2 rounded-xl text-xs font-bold transition {{ $activeTab === 'allocations' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                    1️⃣ Beban Jam Pelajaran Guru ({{ $allocations->count() }})
                </a>
                <a href="{{ route('curriculum_schedules.index', ['timetable_id' => $timetable->id, 'tab' => 'periods']) }}"
                   class="px-3.5 py-2 rounded-xl text-xs font-bold transition {{ $activeTab === 'periods' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                    2️⃣ Master Jam KBM ({{ $periods->count() }})
                </a>
            @endif
            <a href="{{ route('curriculum_schedules.index', ['timetable_id' => $timetable->id, 'tab' => 'matrix', 'matrix_mode' => $matrixMode, 'class_id' => $selectedClassId, 'teacher_id' => $selectedTeacherId]) }}"
               class="px-3.5 py-2 rounded-xl text-xs font-bold transition {{ $activeTab === 'matrix' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                @if($canManage)
                    3️⃣ Generate &amp; Matriks Jadwal ({{ $entries->count() }} JP)
                @elseif($isScopedLearnerView)
                    🗓️ Jadwal KBM Kelas
                @else
                    🗓️ Matriks Jadwal Pelajaran
                @endif
            </a>
            @if($canManage)
                <a href="{{ route('curriculum_schedules.index', ['timetable_id' => $timetable->id, 'tab' => 'integration']) }}"
                   class="px-3.5 py-2 rounded-xl text-xs font-bold transition {{ $activeTab === 'integration' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                    4️⃣ Master untuk LMS &amp; Bel Sekolah
                </a>
            @endif
            @if($showMyScheduleTab)
                <a href="{{ route('curriculum_schedules.index', ['timetable_id' => $timetable->id, 'tab' => 'my_schedule']) }}"
                   class="px-3.5 py-2 rounded-xl text-xs font-bold transition {{ $activeTab === 'my_schedule' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                    👨‍🏫 Jadwal Mengajar Saya
                </a>
            @endif
        </div>

        <!-- ======================= TAB: MATRIX ======================= -->
        @if($activeTab === 'matrix')
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-5 shadow-xs space-y-4">
                @if($canManage && $entries->isEmpty())
                    <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                        <div>
                            <div class="font-black text-amber-900 dark:text-amber-200">Langkah 3 — Belum Ada Jadwal Jadi yang Di-Generate</div>
                            <div class="text-amber-800/80 dark:text-amber-300/80 mt-0.5">
                                Pastikan <strong>1) Beban Jam Pelajaran Guru ({{ $allocations->count() }} alokasi)</strong> dan <strong>2) Master Jam KBM ({{ $totalWeeklyKbmSlots }} JP)</strong> sudah sesuai, lalu klik Generate Anti-Bentrok.
                            </div>
                        </div>
                        <form action="{{ route('curriculum_schedules.generate', $timetable->id) }}" method="POST" class="shrink-0">
                            @csrf
                            <input type="hidden" name="preserve_locked" value="1">
                            <button type="submit" class="px-4 py-2 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 font-black cursor-pointer">
                                ⚡ Generate Jadwal Jadi Sekarang
                            </button>
                        </form>
                    </div>
                @endif
                <form method="GET" action="{{ route('curriculum_schedules.index') }}" class="flex flex-wrap items-center justify-between gap-3 text-xs pb-3 border-b border-slate-100 dark:border-slate-800">
                    <input type="hidden" name="timetable_id" value="{{ $timetable->id }}">
                    <input type="hidden" name="tab" value="matrix">

                    <div class="flex flex-wrap items-center gap-2">
                        @if($isScopedLearnerView)
                            <span class="font-bold text-slate-600 dark:text-slate-300">Rombel / Kelas:</span>
                            @if($classes->count() > 1)
                                <select name="class_id" onchange="this.form.submit()" class="rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-1.5 text-xs font-bold">
                                    @foreach($classes as $cls)
                                        <option value="{{ $cls->id }}" {{ $selectedClassId === $cls->id ? 'selected' : '' }}>
                                            {{ $cls->name }}
                                        </option>
                                    @endforeach
                                </select>
                            @else
                                <span class="px-3 py-1.5 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 font-black">
                                    {{ $classes->first()?->name ?? 'Belum Terdaftar di Kelas' }}
                                </span>
                            @endif
                        @else
                            <label class="font-bold text-slate-600 dark:text-slate-300">Tampilan:</label>
                            <select name="matrix_mode" onchange="this.form.submit()" class="rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-1.5 text-xs font-bold">
                                <option value="class" {{ $matrixMode === 'class' ? 'selected' : '' }}>Per Rombel / Kelas</option>
                                <option value="teacher" {{ $matrixMode === 'teacher' ? 'selected' : '' }}>Per Guru Pengampu</option>
                                <option value="master" {{ $matrixMode === 'master' ? 'selected' : '' }}>Master Semua Kelas (Audit)</option>
                            </select>

                            @if($matrixMode === 'class')
                                <select name="class_id" onchange="this.form.submit()" class="rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-1.5 text-xs font-bold">
                                    @foreach($classes as $cls)
                                        <option value="{{ $cls->id }}" {{ $selectedClassId === $cls->id ? 'selected' : '' }}>
                                            {{ $cls->name }} ({{ $classLoads[$cls->id]['scheduled_jp'] ?? 0 }}/{{ $classLoads[$cls->id]['target_jp'] ?? 0 }} JP)
                                        </option>
                                    @endforeach
                                </select>
                            @elseif($matrixMode === 'teacher')
                                <select name="teacher_id" onchange="this.form.submit()" class="rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-1.5 text-xs font-bold">
                                    @foreach($teachers as $tch)
                                        <option value="{{ $tch->id }}" {{ $selectedTeacherId === $tch->id ? 'selected' : '' }}>
                                            {{ $tch->name }} ({{ $teacherLoads[$tch->id]['scheduled_jp'] ?? 0 }}/{{ $teacherLoads[$tch->id]['target_jp'] ?? 0 }} JP)
                                        </option>
                                    @endforeach
                                </select>
                            @endif
                        @endif
                    </div>

                    @if($canManage && $matrixMode === 'class')
                        <div class="flex items-center gap-2">
                            <span x-show="moveSourceId" class="px-3 py-1 rounded-xl bg-amber-100 dark:bg-amber-950 text-amber-800 dark:text-amber-200 font-bold text-[11px]">
                                🔄 Mode Pindah/Tukar Aktif: Klik slot tujuan pada kelas ini — <button type="button" @click="cancelMove()" class="underline">Batal</button>
                            </span>
                        </div>
                    @endif
                </form>

                @if($matrixMode === 'master')
                    <!-- Master Overview Semua Kelas Per Hari -->
                    <div class="space-y-6">
                        @foreach($periodsByDay as $dayName => $dayPeriods)
                            <div class="space-y-2">
                                <h3 class="text-sm font-black text-indigo-700 dark:text-indigo-300 uppercase tracking-wide">{{ $dayName }}</h3>
                                <div class="overflow-x-auto border border-slate-200 dark:border-slate-700 rounded-2xl">
                                    <table class="w-full text-left border-collapse text-[11px]">
                                        <thead>
                                            <tr class="bg-slate-50 dark:bg-slate-800 text-slate-500 font-bold border-b border-slate-200 dark:border-slate-700">
                                                <th class="p-2 sticky left-0 bg-slate-50 dark:bg-slate-800">Kelas</th>
                                                @foreach($dayPeriods->where('is_kbm_slot', true) as $kp)
                                                    <th class="p-2 text-center border-l border-slate-200 dark:border-slate-700">
                                                        <div>{{ $kp->period_number }}</div>
                                                        <div class="text-[9px] font-mono">{{ $kp->start_time }}</div>
                                                    </th>
                                                @endforeach
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                            @foreach($classes as $cls)
                                                @php
                                                    $clsDay = $entries->where('school_class_id', $cls->id)->where('day', $dayName)->keyBy('period_number');
                                                @endphp
                                                <tr>
                                                    <td class="p-2 font-bold text-slate-800 dark:text-white whitespace-nowrap sticky left-0 bg-white dark:bg-slate-900">{{ $cls->name }}</td>
                                                    @foreach($dayPeriods->where('is_kbm_slot', true) as $kp)
                                                        @php $en = $clsDay->get($kp->period_number); @endphp
                                                        <td class="p-1.5 border-l border-slate-100 dark:border-slate-800 align-top">
                                                            @if($en)
                                                                <div class="font-bold text-indigo-700 dark:text-indigo-300 truncate max-w-[110px]" title="{{ $en->subject?->name }} — {{ $en->teacher?->name }}">
                                                                    {{ $en->subject?->code ?: $en->subject?->name }}
                                                                </div>
                                                                <div class="text-[9px] text-slate-500 truncate max-w-[110px]">{{ $en->teacher?->name }}</div>
                                                            @else
                                                                <span class="text-slate-300">-</span>
                                                            @endif
                                                        </td>
                                                    @endforeach
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <!-- Grid Matriks Per Kelas atau Per Guru -->
                    @php
                        $activeGrid = $matrixMode === 'teacher' ? $teacherEntriesGrid : $classEntriesGrid;
                        $allDays = $periodsByDay->keys();
                        $maxPeriodCount = $periods->where('is_kbm_slot', true)->max('period_number') ?: 10;
                    @endphp
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-slate-50 dark:bg-slate-800/80 border-b border-slate-200 dark:border-slate-700 text-[11px] font-black uppercase text-slate-500">
                                    <th class="p-3 w-28">Jam Ke / Slot</th>
                                    @foreach($allDays as $dayName)
                                        <th class="p-3 text-center border-l border-slate-200 dark:border-slate-700">{{ $dayName }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @for($jp = 1; $jp <= $maxPeriodCount; $jp++)
                                    <tr class="hover:bg-slate-50/40 dark:hover:bg-slate-800/20">
                                        <td class="p-3 font-black text-slate-700 dark:text-slate-200 bg-slate-50/60 dark:bg-slate-800/30">
                                            Jam Ke-{{ $jp }}
                                        </td>
                                        @foreach($allDays as $dayName)
                                            @php
                                                $periodObj = $periodsByDay->get($dayName, collect())->firstWhere('period_number', $jp);
                                                $entry = $activeGrid[$dayName][$jp] ?? null;
                                            @endphp
                                            <td class="p-2 border-l border-slate-200 dark:border-slate-800 align-top">
                                                @if(! $periodObj)
                                                    <div class="p-2 rounded-xl bg-slate-100/60 dark:bg-slate-800/40 text-center text-[10px] text-slate-400">
                                                        Tidak Ada KBM
                                                    </div>
                                                @elseif($entry)
                                                    <div class="p-2.5 rounded-xl border {{ $entry->is_locked ? 'border-amber-300 bg-amber-50/60 dark:bg-amber-950/30' : 'border-indigo-200 dark:border-indigo-800 bg-indigo-50/60 dark:bg-indigo-950/30' }} space-y-1.5">
                                                        <div class="flex items-start justify-between gap-1">
                                                            <span class="font-mono text-[10px] font-bold text-slate-500">{{ $periodObj->start_time }}–{{ $periodObj->end_time }}</span>
                                                            @if($canManage && $matrixMode === 'class')
                                                                <div class="flex items-center gap-1">
                                                                    <form action="{{ route('curriculum_schedules.entries.toggle_lock', [$timetable->id, $entry->id]) }}" method="POST" class="inline">
                                                                        @csrf
                                                                        <button type="submit" class="text-[11px] cursor-pointer" title="{{ $entry->is_locked ? 'Buka Kunci' : 'Kunci Slot' }}">
                                                                            {{ $entry->is_locked ? '🔒' : '🔓' }}
                                                                        </button>
                                                                    </form>
                                                                    <button type="button" @click="selectForMove({{ $entry->id }})" class="text-[11px] cursor-pointer text-indigo-600 font-bold" title="Pindah / Tukar Aman">⇄</button>
                                                                    <form action="{{ route('curriculum_schedules.entries.destroy', [$timetable->id, $entry->id]) }}" method="POST" class="inline">
                                                                        @csrf
                                                                        @method('DELETE')
                                                                        <button type="submit" class="text-[11px] text-rose-500 cursor-pointer" title="Kosongkan Slot">✕</button>
                                                                    </form>
                                                                </div>
                                                            @endif
                                                        </div>
                                                        <div class="font-black text-slate-900 dark:text-white leading-snug">{{ $entry->subject?->name }}</div>
                                                        <div class="text-[11px] text-slate-600 dark:text-slate-300">
                                                            {{ $matrixMode === 'teacher' ? ($entry->schoolClass?->name ?? '-') : ($entry->teacher?->name ?? '-') }}
                                                        </div>
                                                        @if($entry->room)
                                                            <div class="text-[10px] font-semibold text-emerald-700 dark:text-emerald-300">🏫 {{ $entry->room->name }}</div>
                                                        @endif

                                                        @if($canManage && $matrixMode === 'class')
                                                            <form x-show="moveSourceId && moveSourceId !== {{ $entry->id }}"
                                                                  :action="`/curriculum-schedules/{{ $timetable->id }}/entries/${moveSourceId}/move`" method="POST">
                                                                @csrf
                                                                <input type="hidden" name="target_period_id" value="{{ $periodObj->id }}">
                                                                <input type="hidden" name="allow_swap" value="1">
                                                                <button type="submit" class="w-full py-1 rounded-lg bg-amber-500 hover:bg-amber-600 text-slate-950 font-black text-[10px] cursor-pointer">
                                                                    ⇄ Tukar ke Sini
                                                                </button>
                                                            </form>
                                                        @endif
                                                    </div>
                                                @else
                                                    <div class="p-2.5 rounded-xl border border-dashed border-slate-200 dark:border-slate-700 text-center space-y-1.5">
                                                        <div class="text-[10px] font-mono text-slate-400">{{ $periodObj->start_time }}–{{ $periodObj->end_time }}</div>
                                                        <div class="text-[11px] text-slate-400">Kosong</div>
                                                        @if($canManage && $matrixMode === 'class')
                                                            <button type="button" x-show="!moveSourceId"
                                                                    @click="openPlaceManual({{ $periodObj->id }}, '{{ $periodObj->day }} Jam {{ $jp }} ({{ $periodObj->start_time }})', {{ $selectedClassId }})"
                                                                    class="px-2 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-indigo-600 hover:text-white text-slate-600 dark:text-slate-300 text-[10px] font-bold transition cursor-pointer">
                                                                + Isi
                                                            </button>
                                                            <form x-show="moveSourceId"
                                                                  :action="`/curriculum-schedules/{{ $timetable->id }}/entries/${moveSourceId}/move`" method="POST">
                                                                @csrf
                                                                <input type="hidden" name="target_period_id" value="{{ $periodObj->id }}">
                                                                <input type="hidden" name="allow_swap" value="0">
                                                                <button type="submit" class="w-full py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[10px] cursor-pointer">
                                                                    ⬇️ Pindah ke Sini
                                                                </button>
                                                            </form>
                                                        @endif
                                                    </div>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endfor
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endif

        <!-- ======================= TAB: PERIODS (JAM KBM & BEL) ======================= -->
        @if($activeTab === 'periods' && $canManage)
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 shadow-xs space-y-5">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-3 border-b border-slate-100 dark:border-slate-800">
                    <div>
                        <span class="px-2 py-0.5 rounded-md bg-indigo-100 dark:bg-indigo-950 text-indigo-700 dark:text-indigo-300 text-[10px] font-black uppercase tracking-wider">Langkah 2 dari 4</span>
                        <h2 class="text-base font-black text-slate-900 dark:text-white mt-1">Master Jam KBM &amp; Pengaturan Waktu Sekolah</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Setelah Beban JP Guru selesai, atur jam mulai/selesai KBM, istirahat, pembiasaan, hingga jam pulang. Setelah ini siap di-generate menjadi Jadwal Jadi (serta menjadi sumber Bel Sekolah).</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <form action="{{ route('curriculum_schedules.periods.preset', $timetable->id) }}" method="POST" onsubmit="return confirm('Muat ulang struktur jam menggunakan Preset SMAN 1 Lengkong (47 JP + Pembiasaan + Bel)?')">
                            @csrf
                            <input type="hidden" name="preset_key" value="sman1_47jp">
                            <button type="submit" class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold cursor-pointer">
                                🏫 Muat Preset 47 JP (SMAN 1)
                            </button>
                        </form>
                        <form action="{{ route('curriculum_schedules.periods.preset', $timetable->id) }}" method="POST" onsubmit="return confirm('Muat ulang struktur jam menggunakan Preset Standar Nasional 45 JP?')">
                            @csrf
                            <input type="hidden" name="preset_key" value="permendikdasmen_45jp">
                            <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold cursor-pointer">
                                📘 Muat Preset 45 JP (Nasional)
                            </button>
                        </form>
                        <button type="button" onclick="document.getElementById('modalAddPeriod').classList.remove('hidden')"
                                class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer">
                            + Tambah Slot Waktu
                        </button>
                        <form action="{{ route('curriculum_schedules.generate', $timetable->id) }}" method="POST" onsubmit="return confirm('Lanjutkan ke Langkah 3: Generate Jadwal Pembelajaran anti-bentrok sekarang?')">
                            @csrf
                            <input type="hidden" name="preserve_locked" value="1">
                            <button type="submit" class="px-4 py-2 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 text-xs font-black cursor-pointer">
                                Langkah 3: Generate Jadwal Jadi &rarr;
                            </button>
                        </form>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    @foreach($periodsByDay as $dayName => $daySlots)
                        <div class="border border-slate-200 dark:border-slate-700 rounded-2xl overflow-hidden">
                            <div class="px-4 py-2.5 bg-slate-50 dark:bg-slate-800 font-black text-xs text-slate-800 dark:text-white flex items-center justify-between">
                                <span>{{ $dayName }}</span>
                                <span class="text-[11px] font-bold text-indigo-600 dark:text-indigo-400">{{ $daySlots->where('is_kbm_slot', true)->count() }} JP KBM</span>
                            </div>
                            <div class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                                @foreach($daySlots as $slot)
                                    <div class="p-2.5 flex items-center justify-between gap-2 {{ $slot->is_kbm_slot ? '' : 'bg-amber-50/60 dark:bg-amber-950/20' }}">
                                        <form action="{{ route('curriculum_schedules.periods.update', [$timetable->id, $slot->id]) }}" method="POST" class="flex-1 grid grid-cols-12 gap-1.5 items-center">
                                            @csrf
                                            @method('PUT')
                                            <div class="col-span-4">
                                                <input type="text" name="label" value="{{ $slot->label }}" class="w-full rounded-lg border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-2 py-1 text-[11px] font-bold">
                                            </div>
                                            <div class="col-span-3">
                                                <select name="slot_type" class="w-full rounded-lg border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-1.5 py-1 text-[10px]">
                                                    @foreach(\App\Models\CurriculumTimetablePeriod::SLOT_TYPE_LABELS as $tKey => $tLabel)
                                                        <option value="{{ $tKey }}" {{ $slot->slot_type === $tKey ? 'selected' : '' }}>{{ $tLabel }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-span-2">
                                                <input type="text" name="start_time" value="{{ $slot->start_time }}" class="w-full rounded-lg border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-1.5 py-1 text-[11px] font-mono text-center">
                                            </div>
                                            <div class="col-span-2">
                                                <input type="text" name="end_time" value="{{ $slot->end_time }}" class="w-full rounded-lg border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-1.5 py-1 text-[11px] font-mono text-center">
                                            </div>
                                            <div class="col-span-1 text-right">
                                                <button type="submit" class="px-2 py-1 rounded bg-indigo-600 text-white text-[10px] font-bold cursor-pointer" title="Simpan Jam">💾</button>
                                            </div>
                                        </form>
                                        <form action="{{ route('curriculum_schedules.periods.destroy', [$timetable->id, $slot->id]) }}" method="POST" onsubmit="return confirm('Hapus slot waktu ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2 py-1 rounded bg-rose-50 text-rose-600 text-[10px] font-bold cursor-pointer">✕</button>
                                        </form>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- ======================= TAB: ALLOCATIONS (LANGKAH 1: BEBAN JAM PELAJARAN GURU) ======================= -->
        @if($activeTab === 'allocations' && $canManage)
            <div class="space-y-4">
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-5 sm:p-6 shadow-xs space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-slate-100 dark:border-slate-800">
                        <div>
                            <span class="px-2 py-0.5 rounded-md bg-indigo-100 dark:bg-indigo-950 text-indigo-700 dark:text-indigo-300 text-[10px] font-black uppercase tracking-wider">Langkah 1 dari 4 (Master Kurikulum)</span>
                            <h2 class="text-base font-black text-slate-900 dark:text-white mt-1">Beban Jam Pelajaran Guru (Guru &rarr; Mapel &rarr; Kelas)</h2>
                            <p class="text-xs text-slate-500">Susun master pembagian tugas mengajar: pilih <strong>Nama Guru</strong>, <strong>Mapel yang diampu</strong>, dan <strong>Kelas berapa</strong> saja (bisa pilih beberapa kelas sekaligus). Data ini nanti dipakai untuk Generate Jadwal dan diambil oleh LMS.</p>
                        </div>
                        <a href="{{ route('curriculum_schedules.index', ['timetable_id' => $timetable->id, 'tab' => 'periods']) }}"
                           class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs shrink-0">
                            Langkah 2: Atur Master Jam KBM &rarr;
                        </a>
                    </div>

                    <!-- Form Input Master Beban JP Guru: Nama Guru -> Mapel -> Multi-Kelas -->
                    <form action="{{ route('curriculum_schedules.allocations.store', $timetable->id) }}" method="POST"
                          onsubmit="return validateAllocationClassSelection(event)"
                          class="p-4 sm:p-5 rounded-2xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 space-y-4 text-xs">
                        @csrf
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                            <div>
                                <label class="block font-bold mb-1 text-slate-700 dark:text-slate-200">1. Nama Guru Pengampu *</label>
                                <select name="teacher_id" required class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-semibold">
                                    @foreach($teachers as $tch)
                                        <option value="{{ $tch->id }}">{{ $tch->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block font-bold mb-1 text-slate-700 dark:text-slate-200">2. Mata Pelajaran yang Diampu *</label>
                                <select id="allocSubjectSelect" name="subject_id" required onchange="applyRecommendedJpForSubject()" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-semibold">
                                    @foreach($subjects as $sub)
                                        <option value="{{ $sub->id }}">{{ $sub->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block font-bold mb-1 text-slate-700 dark:text-slate-200">Ruangan Khusus (Opsional)</label>
                                <select name="room_id" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs">
                                    <option value="">Ruang Kelas Reguler</option>
                                    @foreach($rooms as $rm)
                                        <option value="{{ $rm->id }}">{{ $rm->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                                <label class="font-bold text-slate-700 dark:text-slate-200">3. Kelas Berapa (Bisa Centang Banyak Kelas Sekaligus) *</label>
                                <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                                    <span id="alloc-selected-class-count" class="px-2 py-0.5 rounded-full bg-indigo-100 dark:bg-indigo-950 text-indigo-700 dark:text-indigo-300 font-bold">0 kelas dipilih</span>
                                    <button type="button" onclick="selectAllocClassesByGrade('all')" class="px-2 py-0.5 rounded bg-slate-200 dark:bg-slate-700 font-bold cursor-pointer">Semua</button>
                                    <button type="button" onclick="selectAllocClassesByGrade('X')" class="px-2 py-0.5 rounded bg-slate-200 dark:bg-slate-700 font-bold cursor-pointer">Kelas X</button>
                                    <button type="button" onclick="selectAllocClassesByGrade('XI')" class="px-2 py-0.5 rounded bg-slate-200 dark:bg-slate-700 font-bold cursor-pointer">Kelas XI</button>
                                    <button type="button" onclick="selectAllocClassesByGrade('XII')" class="px-2 py-0.5 rounded bg-slate-200 dark:bg-slate-700 font-bold cursor-pointer">Kelas XII</button>
                                    <button type="button" onclick="selectAllocClassesByGrade('none')" class="px-2 py-0.5 rounded bg-rose-50 dark:bg-rose-950/60 text-rose-600 font-bold cursor-pointer">Reset</button>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-6 gap-2 max-h-40 overflow-y-auto p-2.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                                @foreach($classes as $cls)
                                    <label class="flex items-center gap-2 p-2 rounded-lg border border-slate-200 dark:border-slate-700 hover:border-indigo-400 cursor-pointer">
                                        <input type="checkbox" name="school_class_ids[]" value="{{ $cls->id }}"
                                               data-grade="{{ strtoupper(trim((string) $cls->grade)) }}"
                                               onchange="updateAllocClassCount(); applyRecommendedJpForSubject();"
                                               class="alloc-class-checkbox rounded text-indigo-600 shrink-0">
                                        <span class="font-bold text-slate-800 dark:text-slate-200 truncate">{{ $cls->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <p id="alloc-class-error" class="hidden text-[11px] text-rose-600 font-bold mt-1">Pilih minimal 1 kelas yang diajar guru ini.</p>
                        </div>

                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-end">
                            <div class="lg:col-span-3">
                                <label class="block font-bold mb-1">JP / Minggu *</label>
                                <input id="allocWeeklyJp" type="number" name="weekly_jp" value="2" min="1" max="12" required class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-2.5 py-2 text-xs text-center font-bold">
                            </div>
                            <div class="lg:col-span-3">
                                <label class="block font-bold mb-1">Maks JP / Hari</label>
                                <input id="allocMaxPerDay" type="number" name="max_jp_per_day" value="2" min="1" max="6" required class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-2.5 py-2 text-xs text-center">
                            </div>
                            <div class="lg:col-span-4">
                                <label class="block font-bold mb-1">Pola Blok (Opsional)</label>
                                <input id="allocBlockPattern" type="text" name="block_pattern_text" value="2" placeholder="Mis. 2,2" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-2.5 py-2 text-xs text-center font-mono">
                            </div>
                            <div class="lg:col-span-2">
                                <button type="submit" class="w-full py-2.5 px-3 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold cursor-pointer">
                                    + Simpan Beban JP
                                </button>
                            </div>
                        </div>

                        <!-- 4. Hari & Jam Guru Berhalangan (Hari Penuh, Nomor Jam Ke-, atau Rentang Jam HH:MM) -->
                        <div class="p-3.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <div class="font-bold text-slate-700 dark:text-slate-200">4. Hari &amp; Jam Guru Berhalangan (Opsional)</div>
                                    <div class="text-[11px] text-slate-500">Centang <strong>Penuh</strong> jika berhalangan seharian, pilih <strong>Jam Ke-</strong> spesifik, atau tentukan <strong>Rentang Jam (HH:MM)</strong>.</div>
                                </div>
                                <button type="button" onclick="addBlockedTimeRangeRow('alloc-blocked-time-rows')" class="px-2.5 py-1 rounded-lg bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-[11px] font-bold cursor-pointer">
                                    + Tambah Rentang Jam
                                </button>
                            </div>

                            <div class="space-y-1.5">
                                @foreach(['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'] as $bDay)
                                    <div class="flex flex-col sm:flex-row sm:items-center gap-2 p-2 rounded-lg bg-slate-50 dark:bg-slate-800/50 border border-slate-200/70 dark:border-slate-700/70">
                                        <label class="inline-flex items-center gap-1.5 min-w-[120px] font-bold text-slate-700 dark:text-slate-200 cursor-pointer shrink-0">
                                            <input type="checkbox" name="blocked_days[]" value="{{ $bDay }}"
                                                   onchange="toggleBlockedDayRow(this, 'add-day-{{ $bDay }}')"
                                                   class="rounded text-rose-600">
                                            <span>{{ $bDay }} (Penuh)</span>
                                        </label>
                                        <div id="add-day-{{ $bDay }}" class="flex flex-wrap items-center gap-1">
                                            @foreach(($kbmSlotsGrid[$bDay] ?? []) as $slot)
                                                @php $pNum = $slot['period_number']; @endphp
                                                <label class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-[11px] cursor-pointer hover:border-rose-400"
                                                       title="Jam Ke-{{ $pNum }} {{ $slot['start_time'] ? '(' . $slot['start_time'] . '-' . $slot['end_time'] . ')' : '' }}">
                                                    <input type="checkbox" name="blocked_slots[]" value="{{ $bDay }}:{{ $pNum }}" class="rounded text-rose-600 w-3 h-3">
                                                    <span class="font-bold">J{{ $pNum }}</span>
                                                    @if(!empty($slot['start_time']))
                                                        <span class="text-[9px] text-slate-400 font-mono hidden xl:inline">{{ $slot['start_time'] }}</span>
                                                    @endif
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div id="alloc-blocked-time-rows" class="space-y-2"></div>
                        </div>
                    </form>

                    <!-- Ringkasan Beban Jam Per Guru -->
                    @if(!empty($teacherLoads))
                        <div class="space-y-2">
                            <h3 class="text-xs font-black uppercase tracking-wide text-slate-500">Rekap Total Beban Mengajar Per Guru</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2.5">
                                @foreach($teacherLoads as $tl)
                                    <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700 text-xs space-y-1">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-black text-slate-900 dark:text-white truncate">{{ $tl['teacher']?->name ?? '-' }}</span>
                                            <span class="px-2 py-0.5 rounded-full bg-indigo-100 dark:bg-indigo-950 text-indigo-700 dark:text-indigo-300 font-black shrink-0">{{ $tl['target_jp'] }} JP</span>
                                        </div>
                                        <div class="text-[11px] text-slate-500 dark:text-slate-400">
                                            {{ implode(' • ', $tl['subjects_summary'] ?? []) }}
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- Tabel Rincian Alokasi Beban Guru - Mapel - Kelas -->
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="bg-slate-50 dark:bg-slate-800 border-b border-slate-200 dark:border-slate-700 text-[11px] font-black uppercase text-slate-500">
                                    <th class="p-3">Kelas</th>
                                    <th class="p-3">Mata Pelajaran</th>
                                    <th class="p-3">Nama Guru &amp; Ruang</th>
                                    <th class="p-3 w-20 text-center">JP/Mg</th>
                                    <th class="p-3 w-20 text-center">Maks/Hr</th>
                                    <th class="p-3 w-28 text-center">Pola Blok</th>
                                    <th class="p-3">Berhalangan (Hari &amp; Jam)</th>
                                    <th class="p-3 text-center w-28">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @forelse($allocations as $alloc)
                                    @php $blockedSummary = $alloc->blockedSummaryLabels(); @endphp
                                    <tr>
                                        <td class="p-2.5 font-bold text-slate-800 dark:text-white">{{ $alloc->schoolClass?->name }}</td>
                                        <td class="p-2.5 font-semibold text-indigo-700 dark:text-indigo-300">{{ $alloc->subject?->name }}</td>
                                        <td class="p-2.5" colspan="4">
                                            <form action="{{ route('curriculum_schedules.allocations.update', [$timetable->id, $alloc->id]) }}" method="POST" class="grid grid-cols-12 gap-2 items-center">
                                                @csrf
                                                @method('PUT')
                                                <div class="col-span-5">
                                                    <select name="teacher_id" class="w-full rounded-lg border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-2 py-1 text-xs">
                                                        @foreach($teachers as $tch)
                                                            <option value="{{ $tch->id }}" {{ $alloc->teacher_id === $tch->id ? 'selected' : '' }}>{{ $tch->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-span-2">
                                                    <select name="room_id" class="w-full rounded-lg border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-2 py-1 text-xs">
                                                        <option value="">Reguler</option>
                                                        @foreach($rooms as $rm)
                                                            <option value="{{ $rm->id }}" {{ $alloc->room_id === $rm->id ? 'selected' : '' }}>{{ $rm->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-span-1">
                                                    <input type="number" name="weekly_jp" value="{{ $alloc->weekly_jp }}" min="1" max="12" class="w-full rounded-lg border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-1.5 py-1 text-xs text-center font-bold">
                                                </div>
                                                <div class="col-span-1">
                                                    <input type="number" name="max_jp_per_day" value="{{ $alloc->max_jp_per_day }}" min="1" max="6" class="w-full rounded-lg border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-1.5 py-1 text-xs text-center">
                                                </div>
                                                <div class="col-span-2">
                                                    <input type="text" name="block_pattern_text" value="{{ implode(',', $alloc->resolvedBlockPattern()) }}" placeholder="2,2" class="w-full rounded-lg border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-2 py-1 text-xs font-mono text-center">
                                                </div>
                                                <div class="col-span-1 text-right">
                                                    <button type="submit" class="px-2 py-1 rounded bg-indigo-600 text-white font-bold text-[10px] cursor-pointer">💾</button>
                                                </div>
                                            </form>
                                        </td>
                                        <td class="p-2.5">
                                            <div class="flex flex-wrap items-center gap-1">
                                                @forelse($blockedSummary as $lbl)
                                                    <span class="px-2 py-0.5 rounded-md bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-[10px] font-bold">🚫 {{ $lbl }}</span>
                                                @empty
                                                    <span class="text-[10px] text-slate-400">Bebas</span>
                                                @endforelse
                                                <button type="button"
                                                        onclick='openBlockedSlotsModal({{ $alloc->id }}, @json(($alloc->teacher?->name ?? "-") . " • " . ($alloc->subject?->name ?? "-") . " (" . ($alloc->schoolClass?->name ?? "-") . ")"), @json($alloc->blocked_slots ?? []))'
                                                        class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 hover:bg-rose-600 hover:text-white text-slate-600 dark:text-slate-300 text-[10px] font-bold transition cursor-pointer">
                                                    🕒 Atur Hari/Jam
                                                </button>
                                            </div>
                                        </td>
                                        <td class="p-2.5 text-center">
                                            <form action="{{ route('curriculum_schedules.allocations.destroy', [$timetable->id, $alloc->id]) }}" method="POST" onsubmit="return confirm('Hapus alokasi mapel ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-600 font-bold text-[11px] cursor-pointer">Hapus</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="p-8 text-center text-slate-400">
                                            Belum ada Beban Jam Pelajaran Guru. Gunakan formulir <strong>1. Nama Guru &rarr; 2. Mapel yang Diampu &rarr; 3. Kelas Berapa</strong> di atas untuk memulai penyusunan jadwal.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif

        <!-- ======================= TAB: INTEGRATION (LANGKAH 4: JADWAL MASTER UNTUK LMS & BEL) ======================= -->
        @if($activeTab === 'integration' && $canManage)
            <div class="space-y-4">
                <div class="p-4 rounded-2xl bg-indigo-50 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-800 text-xs text-indigo-900 dark:text-indigo-200">
                    <span class="px-2 py-0.5 rounded-md bg-indigo-600 text-white text-[10px] font-black uppercase tracking-wider mr-2">Langkah 4 dari 4</span>
                    <strong>Jadwal Pelajaran Jadi ini menjadi Master Sumber Resmi:</strong> Setelah di-generate dan dipublikasikan, aplikasi <strong>LMS</strong> dan <strong>Bel Sekolah Digital</strong> akan otomatis mengambil data guru, mapel, kelas, serta jam pelajaran/bel langsung dari jadwal ini.
                </div>
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div class="bg-white dark:bg-slate-900 border border-cyan-200 dark:border-cyan-800 rounded-3xl p-6 shadow-xs space-y-4">
                        <h3 class="text-base font-black text-slate-900 dark:text-white flex items-center gap-2">
                            <span>💻</span>
                            <span>Kirim / Terapkan Jadwal Master ke LMS</span>
                        </h3>
                        <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                            Membuat &amp; memperbarui seluruh kelas mata pelajaran di LMS (<code>CourseClass</code>: guru pengampu, kelas, jam mulai/selesai hasil generate) serta sesi presensi rutin otomatis. Saat ini ada <strong>{{ $entries->count() }} JP</strong> siap diterapkan.
                        </p>
                        <form action="{{ route('curriculum_schedules.publish_sync', $timetable->id) }}" method="POST">
                            @csrf
                            <input type="hidden" name="sync_lms" value="1">
                            <input type="hidden" name="sync_bells" value="0">
                            <button type="submit" class="px-4 py-2.5 rounded-xl bg-cyan-600 hover:bg-cyan-700 text-white font-bold text-xs cursor-pointer">
                                💻 Jadikan Sumber &amp; Terapkan ke LMS
                            </button>
                        </form>
                    </div>

                    <div class="bg-white dark:bg-slate-900 border border-amber-200 dark:border-amber-800 rounded-3xl p-6 shadow-xs space-y-4">
                        <h3 class="text-base font-black text-slate-900 dark:text-white flex items-center gap-2">
                            <span>🔔</span>
                            <span>Kirim Master Jam KBM ke Bel Sekolah Digital</span>
                        </h3>
                        <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                            Menyelaraskan seluruh jam masuk, pergantian JP, istirahat, pembiasaan, shalat Jumat, hingga pulang pada <strong>Master Jam KBM ({{ $periods->count() }} slot)</strong> menjadi jadwal resmi <strong>Bel Sekolah &amp; Kios Bel</strong>.
                        </p>
                        <form action="{{ route('curriculum_schedules.publish_sync', $timetable->id) }}" method="POST">
                            @csrf
                            <input type="hidden" name="sync_lms" value="0">
                            <input type="hidden" name="sync_bells" value="1">
                            <button type="submit" class="px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-black text-xs cursor-pointer">
                                🔔 Jadikan Sumber &amp; Terapkan ke Bel Sekolah
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @endif

        <!-- ======================= TAB: JADWAL MENGAJAR SAYA ======================= -->
        @if($activeTab === 'my_schedule' && $showMyScheduleTab)
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 shadow-xs space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-slate-100 dark:border-slate-800">
                    <div>
                        <h2 class="text-base font-black text-slate-900 dark:text-white">
                            Jadwal Mengajar: {{ $myTeacher?->name ?? auth()->user()->name }}
                        </h2>
                        <p class="text-xs text-slate-500">Total Jam Terjadwal Minggu Ini: <strong>{{ $myEntries->count() }} JP</strong></p>
                    </div>
                    @if($myTeacher)
                        <a href="{{ route('curriculum_schedules.print', ['timetable' => $timetable->id, 'mode' => 'teacher', 'teacher_id' => $myTeacher->id]) }}" target="_blank"
                           class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold">
                            🖨️ Cetak Jadwal Mengajar Saya
                        </a>
                    @endif
                </div>

                @if($myEntries->isEmpty())
                    <p class="text-xs text-slate-400 py-8 text-center">Belum ada jadwal mengajar terpasang pada versi jadwal ini.</p>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
                        @foreach($periodsByDay->keys() as $dayName)
                            @php $dayItems = $myEntries->where('day', $dayName)->sortBy('period_number'); @endphp
                            <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 space-y-2.5">
                                <div class="font-black text-xs text-indigo-700 dark:text-indigo-300 uppercase border-b border-slate-200 dark:border-slate-700 pb-1.5">
                                    {{ $dayName }} ({{ $dayItems->count() }} JP)
                                </div>
                                @forelse($dayItems as $item)
                                    <div class="p-2.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-700 text-xs space-y-0.5">
                                        <div class="font-mono text-[10px] text-slate-500">Jam Ke-{{ $item->period_number }} • {{ $item->start_time }}–{{ $item->end_time }}</div>
                                        <div class="font-bold text-slate-900 dark:text-white">{{ $item->subject?->name }}</div>
                                        <div class="text-[11px] font-semibold text-indigo-600 dark:text-indigo-400">Kelas {{ $item->schoolClass?->name }}</div>
                                    </div>
                                @empty
                                    <p class="text-[11px] text-slate-400">Tidak ada jam mengajar.</p>
                                @endforelse
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif
    @else
        <div class="bg-white dark:bg-slate-900 border border-dashed border-slate-300 dark:border-slate-700 rounded-3xl p-8 text-center space-y-2">
            <div class="text-3xl">🗓️</div>
            <h3 class="text-base font-black text-slate-900 dark:text-white">Belum Ada Jadwal KBM Terpublikasi</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto">
                Jadwal Pembelajaran (Jadwal KBM) resmi sedang disiapkan oleh Wakasek Kurikulum. Silakan periksa kembali setelah jadwal diaktifkan.
            </p>
        </div>
    @endif

    <!-- MODAL BUAT DRAF JADWAL BARU -->
    @if($canManage)
        <div id="modalCreateTimetable" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl max-w-lg w-full p-6 space-y-4 shadow-2xl">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="text-base font-black text-slate-900 dark:text-white">Buat Versi Jadwal Pembelajaran Baru</h3>
                    <button type="button" onclick="document.getElementById('modalCreateTimetable').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 cursor-pointer">✕</button>
                </div>
                <form action="{{ route('curriculum_schedules.store') }}" method="POST" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-bold mb-1">Nama Jadwal *</label>
                        <input type="text" name="name" required placeholder="Misal: Jadwal KBM Semester Genap 2025/2026" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold mb-1">Tahun Pelajaran</label>
                            <select name="academic_year_id" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2">
                                @foreach($academicYears as $ay)
                                    <option value="{{ $ay->id }}" {{ $ay->is_active ? 'selected' : '' }}>{{ $ay->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold mb-1">Semester</label>
                            <select name="semester" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2">
                                <option value="1">1 (Ganjil)</option>
                                <option value="2">2 (Genap)</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Preset Awal Master Jam KBM &amp; Bel</label>
                        <select name="preset_key" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2">
                            <option value="sman1_47jp">Preset Resmi SMAN 1 Lengkong (47 JP + Pembiasaan + Bel)</option>
                            <option value="permendikdasmen_45jp">Preset Permendikdasmen No. 13/2025 (45 JP Standar)</option>
                            <option value="custom">Kosong (Susun Jam KBM Sendiri)</option>
                        </select>
                    </div>
                    @if($timetables->isNotEmpty())
                        <div>
                            <label class="block font-bold mb-1">Salin Beban JP Guru dari Versi Sebelumnya (Opsional)</label>
                            <select name="copy_from_timetable_id" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2">
                                <option value="">Mulai Bersih (Input Beban JP Guru di Langkah 1)</option>
                                @foreach($timetables as $tt)
                                    <option value="{{ $tt->id }}">Salin dari: {{ $tt->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div class="p-3 rounded-xl bg-indigo-50/70 dark:bg-indigo-950/40 border border-indigo-200/70 dark:border-indigo-800 text-[11px] text-indigo-800 dark:text-indigo-200 leading-relaxed">
                        <strong>Alur Resmi:</strong> Setelah dibuat, Anda diarahkan ke <strong>1. Beban JP Guru</strong> (Guru &bull; Mapel &bull; Kelas) &rarr; <strong>2. Master Jam KBM</strong> &rarr; <strong>3. Generate Jadwal</strong> &rarr; lalu diambil oleh <strong>LMS &amp; Bel Sekolah</strong>.
                    </div>
                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                        <button type="button" onclick="document.getElementById('modalCreateTimetable').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 font-bold">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 text-white font-bold">Buat &amp; Isi Beban Guru &rarr;</button>
                    </div>
                </form>
            </div>
        </div>

        @if($timetable)
            <!-- MODAL TAMBAH SLOT WAKTU -->
            <div id="modalAddPeriod" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                        <h3 class="text-base font-black text-slate-900 dark:text-white">Tambah Slot Jam Pelajaran / Bel</h3>
                        <button type="button" onclick="document.getElementById('modalAddPeriod').classList.add('hidden')" class="text-slate-400 cursor-pointer">✕</button>
                    </div>
                    <form action="{{ route('curriculum_schedules.periods.store', $timetable->id) }}" method="POST" class="space-y-3 text-xs">
                        @csrf
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block font-bold mb-1">Hari</label>
                                <select name="day" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2">
                                    @foreach(\App\Models\CurriculumTimetablePeriod::DAYS_ORDER as $d)
                                        <option value="{{ $d }}">{{ $d }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block font-bold mb-1">Jenis Slot</label>
                                <select name="slot_type" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2">
                                    @foreach(\App\Models\CurriculumTimetablePeriod::SLOT_TYPE_LABELS as $k => $lbl)
                                        <option value="{{ $k }}">{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block font-bold mb-1">Label Slot</label>
                            <input type="text" name="label" required placeholder="Misal: Jam Ke-10 / Istirahat Sore" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block font-bold mb-1">Mulai (HH:MM)</label>
                                <input type="text" name="start_time" required placeholder="07:15" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 font-mono">
                            </div>
                            <div>
                                <label class="block font-bold mb-1">Selesai (HH:MM)</label>
                                <input type="text" name="end_time" required placeholder="08:00" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 font-mono">
                            </div>
                        </div>
                        <div class="flex justify-end gap-2 pt-3">
                            <button type="button" onclick="document.getElementById('modalAddPeriod').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 font-bold">Batal</button>
                            <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 text-white font-bold">Simpan Slot</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- MODAL PENEMPATAN MANUAL -->
            <div id="modalPlaceManual" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                        <div>
                            <h3 class="text-base font-black text-slate-900 dark:text-white">Isi Slot Jadwal Manual</h3>
                            <p id="manualSlotSubtitle" class="text-[11px] text-indigo-600 font-bold"></p>
                        </div>
                        <button type="button" onclick="document.getElementById('modalPlaceManual').classList.add('hidden')" class="text-slate-400 cursor-pointer">✕</button>
                    </div>
                    <form action="{{ route('curriculum_schedules.entries.store', $timetable->id) }}" method="POST" class="space-y-3 text-xs">
                        @csrf
                        <input type="hidden" id="manualPeriodId" name="period_id">
                        <input type="hidden" id="manualClassId" name="school_class_id" value="{{ $selectedClassId }}">
                        <div>
                            <label class="block font-bold mb-1">Mata Pelajaran</label>
                            <select name="subject_id" required class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2">
                                @foreach($subjects as $sub)
                                    <option value="{{ $sub->id }}">{{ $sub->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold mb-1">Guru Pengampu</label>
                            <select name="teacher_id" required class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2">
                                @foreach($teachers as $tch)
                                    <option value="{{ $tch->id }}">{{ $tch->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold mb-1">Ruangan (Opsional)</label>
                            <select name="room_id" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2">
                                <option value="">Ruang Kelas Reguler</option>
                                @foreach($rooms as $rm)
                                    <option value="{{ $rm->id }}">{{ $rm->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <label class="flex items-center gap-2 font-semibold">
                            <input type="checkbox" name="is_locked" value="1" checked class="rounded text-indigo-600">
                            <span>Kunci slot ini (tidak tergeser saat generate otomatis)</span>
                        </label>
                        <div class="flex justify-end gap-2 pt-3">
                            <button type="button" onclick="document.getElementById('modalPlaceManual').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 font-bold">Batal</button>
                            <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 text-white font-bold">Tempatkan (Cek Anti-Bentrok)</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- MODAL ATUR HARI & JAM BERHALANGAN GURU -->
            <div id="modalBlockedSlots" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto hidden">
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl max-w-2xl w-full p-6 space-y-4 shadow-2xl my-auto">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                        <div>
                            <h3 class="text-base font-black text-slate-900 dark:text-white">Atur Hari &amp; Jam Guru Berhalangan</h3>
                            <p id="modalBlockedSubtitle" class="text-[11px] font-bold text-indigo-600 dark:text-indigo-400"></p>
                        </div>
                        <button type="button" onclick="document.getElementById('modalBlockedSlots').classList.add('hidden')" class="text-slate-400 cursor-pointer">✕</button>
                    </div>
                    <form id="formBlockedSlots" method="POST" class="space-y-4 text-xs">
                        @csrf
                        @method('PUT')
                        <div class="space-y-1.5">
                            @foreach(['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'] as $bDay)
                                <div class="flex flex-col sm:flex-row sm:items-center gap-2 p-2 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200/70 dark:border-slate-700/70">
                                    <label class="inline-flex items-center gap-1.5 min-w-[120px] font-bold text-slate-700 dark:text-slate-200 cursor-pointer shrink-0">
                                        <input type="checkbox" name="blocked_days[]" value="{{ $bDay }}"
                                               onchange="toggleBlockedDayRow(this, 'modal-day-{{ $bDay }}')"
                                               class="modal-blocked-day rounded text-rose-600">
                                        <span>{{ $bDay }} (Penuh)</span>
                                    </label>
                                    <div id="modal-day-{{ $bDay }}" class="flex flex-wrap items-center gap-1">
                                        @foreach(($kbmSlotsGrid[$bDay] ?? []) as $slot)
                                            @php $pNum = $slot['period_number']; @endphp
                                            <label class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-[11px] cursor-pointer"
                                                   title="Jam Ke-{{ $pNum }} {{ $slot['start_time'] ? '(' . $slot['start_time'] . '-' . $slot['end_time'] . ')' : '' }}">
                                                <input type="checkbox" name="blocked_slots[]" value="{{ $bDay }}:{{ $pNum }}" class="modal-blocked-period rounded text-rose-600 w-3 h-3">
                                                <span class="font-bold">J{{ $pNum }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="space-y-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-700 dark:text-slate-200">Rentang Jam Berhalangan Spesifik (HH:MM)</span>
                                <button type="button" onclick="addBlockedTimeRangeRow('modal-blocked-time-rows')" class="px-2.5 py-1 rounded-lg bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 font-bold text-[11px] cursor-pointer">
                                    + Tambah Rentang Jam
                                </button>
                            </div>
                            <div id="modal-blocked-time-rows" class="space-y-2"></div>
                        </div>

                        <label class="flex items-center gap-2.5 p-3 rounded-xl bg-indigo-50/70 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-800 cursor-pointer font-bold text-indigo-900 dark:text-indigo-200">
                            <input type="checkbox" name="apply_to_teacher" value="1" checked class="rounded text-indigo-600">
                            <span>Terapkan hari &amp; jam berhalangan ini sekaligus ke SEMUA kelas yang diampu guru ini</span>
                        </label>

                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" onclick="document.getElementById('modalBlockedSlots').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 font-bold">Batal</button>
                            <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold cursor-pointer">Simpan Jadwal Berhalangan</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- MODAL PUBLIKASI & SINKRONISASI LMS + BEL -->
            <div id="modalPublishSync" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                        <h3 class="text-base font-black text-slate-900 dark:text-white">Aktifkan Jadwal &amp; Sinkronkan Modul</h3>
                        <button type="button" onclick="document.getElementById('modalPublishSync').classList.add('hidden')" class="text-slate-400 cursor-pointer">✕</button>
                    </div>
                    <form action="{{ route('curriculum_schedules.publish_sync', $timetable->id) }}" method="POST" class="space-y-3 text-xs">
                        @csrf
                        <p class="text-slate-600 dark:text-slate-300">Jadwal <strong>{{ $timetable->name }}</strong> akan dijadikan sumber resmi utama sekolah:</p>
                        <label class="flex items-center gap-2.5 p-3 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 cursor-pointer">
                            <input type="checkbox" name="sync_lms" value="1" checked class="rounded text-cyan-600">
                            <span class="font-bold">Sinkronkan seluruh jadwal kelas &amp; presensi LMS</span>
                        </label>
                        <label class="flex items-center gap-2.5 p-3 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 cursor-pointer">
                            <input type="checkbox" name="sync_bells" value="1" checked class="rounded text-amber-600">
                            <span class="font-bold">Sinkronkan master jam KBM &amp; istirahat ke Bel Sekolah</span>
                        </label>
                        <div class="flex justify-end gap-2 pt-3">
                            <button type="button" onclick="document.getElementById('modalPublishSync').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 font-bold">Batal</button>
                            <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 text-white font-black">🚀 Publikasikan Sekarang</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endif
</div>

<script>
const subjectRecommendedJpMap = @json($subjectDefaultJp ?? []);

function updateAllocClassCount() {
    const count = document.querySelectorAll('.alloc-class-checkbox:checked').length;
    const badge = document.getElementById('alloc-selected-class-count');
    const err = document.getElementById('alloc-class-error');
    if (badge) {
        badge.textContent = count + ' kelas dipilih';
    }
    if (err && count > 0) {
        err.classList.add('hidden');
    }
}

function selectAllocClassesByGrade(grade) {
    document.querySelectorAll('.alloc-class-checkbox').forEach((cb) => {
        if (grade === 'none') {
            cb.checked = false;
        } else if (grade === 'all') {
            cb.checked = true;
        } else {
            cb.checked = (cb.getAttribute('data-grade') || '') === grade;
        }
    });
    updateAllocClassCount();
    applyRecommendedJpForSubject();
}

function applyRecommendedJpForSubject() {
    const subId = document.getElementById('allocSubjectSelect')?.value;
    const firstChecked = document.querySelector('.alloc-class-checkbox:checked');
    const grade = (firstChecked?.getAttribute('data-grade') || 'X').toUpperCase();
    const rec = subjectRecommendedJpMap[subId];
    if (!rec) {
        return;
    }

    const jp = (grade === 'X' || grade === '10') ? rec.x : rec.xi;
    const jpInput = document.getElementById('allocWeeklyJp');
    const maxInput = document.getElementById('allocMaxPerDay');
    const patInput = document.getElementById('allocBlockPattern');

    if (jpInput) {
        jpInput.value = jp;
    }
    if (maxInput) {
        maxInput.value = jp === 4 ? 2 : (jp === 5 ? 3 : Math.min(3, jp));
    }
    if (patInput) {
        if (jp === 4) {
            patInput.value = '2,2';
        } else if (jp === 5) {
            patInput.value = '3,2';
        } else {
            patInput.value = String(jp);
        }
    }
}

function validateAllocationClassSelection(event) {
    const count = document.querySelectorAll('.alloc-class-checkbox:checked').length;
    if (count === 0) {
        event.preventDefault();
        const err = document.getElementById('alloc-class-error');
        if (err) {
            err.classList.remove('hidden');
            err.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
        return false;
    }
    return true;
}

function toggleBlockedDayRow(dayCheckbox, containerId) {
    const box = document.getElementById(containerId);
    if (!box) {
        return;
    }
    const disabled = dayCheckbox.checked;
    box.classList.toggle('opacity-40', disabled);
    box.classList.toggle('pointer-events-none', disabled);
    box.querySelectorAll('input[type="checkbox"]').forEach((cb) => {
        cb.disabled = disabled;
    });
}

function addBlockedTimeRangeRow(containerId, day = 'Senin', start = '07:15', end = '09:30') {
    const container = document.getElementById(containerId);
    if (!container) {
        return;
    }
    const row = document.createElement('div');
    row.className = 'blocked-time-range-row grid grid-cols-12 gap-2 items-center bg-slate-50 dark:bg-slate-800/60 p-2 rounded-xl border border-slate-200 dark:border-slate-700';
    row.innerHTML = `
        <div class="col-span-5">
            <select name="blocked_time_days[]" class="w-full rounded-lg border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-2 py-1.5 text-xs font-semibold">
                <option value="Senin" ${day === 'Senin' ? 'selected' : ''}>Senin</option>
                <option value="Selasa" ${day === 'Selasa' ? 'selected' : ''}>Selasa</option>
                <option value="Rabu" ${day === 'Rabu' ? 'selected' : ''}>Rabu</option>
                <option value="Kamis" ${day === 'Kamis' ? 'selected' : ''}>Kamis</option>
                <option value="Jumat" ${day === 'Jumat' ? 'selected' : ''}>Jumat</option>
            </select>
        </div>
        <div class="col-span-3">
            <input type="time" name="blocked_time_starts[]" value="${start}" class="w-full rounded-lg border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-2 py-1.5 text-xs font-mono">
        </div>
        <div class="col-span-3">
            <input type="time" name="blocked_time_ends[]" value="${end}" class="w-full rounded-lg border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-2 py-1.5 text-xs font-mono">
        </div>
        <div class="col-span-1 text-right">
            <button type="button" onclick="this.closest('.blocked-time-range-row').remove()" class="px-2 py-1 rounded bg-rose-50 text-rose-600 font-bold text-xs cursor-pointer" title="Hapus rentang jam">✕</button>
        </div>
    `;
    container.appendChild(row);
}

function openBlockedSlotsModal(allocationId, subtitle, rules) {
    const form = document.getElementById('formBlockedSlots');
    form.action = `/curriculum-schedules/{{ $timetable?->id ?? 0 }}/allocations/${allocationId}/blocked-slots`;
    document.getElementById('modalBlockedSubtitle').textContent = subtitle;

    const list = Array.isArray(rules) ? rules : [];
    const daySet = new Set();
    const periodSet = new Set();
    const ranges = [];

    list.forEach((rule) => {
        if (typeof rule !== 'string') return;
        const fullMatch = rule.match(/^([^:]+):\*$/);
        const periodMatch = rule.match(/^([^:]+):(\d+)$/);
        const timeMatch = rule.match(/^([^@]+)@(\d{2}:\d{2})-(\d{2}:\d{2})$/);
        if (fullMatch) {
            daySet.add(fullMatch[1]);
        } else if (periodMatch) {
            periodSet.add(rule);
        } else if (timeMatch) {
            ranges.push({ day: timeMatch[1], start: timeMatch[2], end: timeMatch[3] });
        }
    });

    document.querySelectorAll('.modal-blocked-day').forEach((cb) => {
        cb.checked = daySet.has(cb.value);
        toggleBlockedDayRow(cb, 'modal-day-' + cb.value);
    });

    document.querySelectorAll('.modal-blocked-period').forEach((cb) => {
        cb.checked = periodSet.has(cb.value);
    });

    const timeContainer = document.getElementById('modal-blocked-time-rows');
    timeContainer.innerHTML = '';
    ranges.forEach((r) => addBlockedTimeRangeRow('modal-blocked-time-rows', r.day, r.start, r.end));

    document.getElementById('modalBlockedSlots').classList.remove('hidden');
}

function timetableApp() {
    return {
        moveSourceId: null,
        selectForMove(entryId) {
            this.moveSourceId = (this.moveSourceId === entryId) ? null : entryId;
        },
        cancelMove() {
            this.moveSourceId = null;
        },
        openPlaceManual(periodId, subtitle, classId) {
            document.getElementById('manualPeriodId').value = periodId;
            document.getElementById('manualClassId').value = classId;
            document.getElementById('manualSlotSubtitle').textContent = subtitle;
            document.getElementById('modalPlaceManual').classList.remove('hidden');
        }
    };
}
</script>
@endsection
