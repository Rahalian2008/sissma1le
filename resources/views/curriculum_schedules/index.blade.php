@extends('layouts.app')

@section('title', 'Pembuatan Jadwal Pembelajaran - Kurikulum')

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
                    @if($timetable)
                        <span class="px-3 py-1 rounded-full text-[11px] font-black uppercase tracking-wider {{ $timetable->is_active ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-400/30' : 'bg-amber-500/20 text-amber-300 border border-amber-400/30' }}">
                            {{ $timetable->is_active ? 'AKTIF RESMI (SUMBER LMS & BEL)' : 'DRAF PENYUSUNAN' }}
                        </span>
                        <span class="px-3 py-1 rounded-full text-[11px] font-black uppercase tracking-wider {{ $conflictAudit['total_conflicts'] === 0 ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-400/30' : 'bg-rose-500/20 text-rose-300 border border-rose-400/30' }}">
                            {{ $conflictAudit['total_conflicts'] === 0 ? '🛡️ 0 Bentrok Terverifikasi' : '🚨 '.$conflictAudit['total_conflicts'].' Bentrok' }}
                        </span>
                    @endif
                </div>
                <h1 class="text-2xl sm:text-3xl font-black tracking-tight text-white">Pembuatan Jadwal Pembelajaran Anti-Bentrok</h1>
                <p class="text-xs sm:text-sm text-indigo-200 max-w-2xl leading-relaxed">
                    Susun jadwal pelajaran otomatis bebas bentrok guru, kelas, &amp; ruangan, lalu publikasikan langsung ke pembuatan pembelajaran <strong>LMS</strong> dan jadwal <strong>Bel Sekolah Digital</strong>.
                </p>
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
                <span class="px-3 py-1.5 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 font-bold">
                    🧩 Terjadwal: {{ $entries->count() }} / {{ $allocations->sum('weekly_jp') }} JP
                </span>
                <a href="{{ route('curriculum_schedules.print', ['timetable' => $timetable->id, 'mode' => $matrixMode, 'class_id' => $selectedClassId, 'teacher_id' => $selectedTeacherId]) }}" target="_blank"
                   class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-white font-bold transition">
                    🖨️ Cetak Resmi
                </a>
                <a href="{{ route('curriculum_schedules.export_csv', $timetable->id) }}"
                   class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold transition">
                    📥 Export CSV/Excel
                </a>
            </div>
        </div>

        <!-- Tab Navigation -->
        <div class="flex flex-wrap items-center gap-1.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-2 shadow-xs">
            <a href="{{ route('curriculum_schedules.index', ['timetable_id' => $timetable->id, 'tab' => 'matrix', 'matrix_mode' => $matrixMode, 'class_id' => $selectedClassId, 'teacher_id' => $selectedTeacherId]) }}"
               class="px-3.5 py-2 rounded-xl text-xs font-bold transition {{ $activeTab === 'matrix' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                🗓️ Matriks Jadwal &amp; Tukar Slot
            </a>
            @if($canManage)
                <a href="{{ route('curriculum_schedules.index', ['timetable_id' => $timetable->id, 'tab' => 'periods']) }}"
                   class="px-3.5 py-2 rounded-xl text-xs font-bold transition {{ $activeTab === 'periods' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                    ⏱️ Master Jam KBM &amp; Bel ({{ $periods->count() }})
                </a>
                <a href="{{ route('curriculum_schedules.index', ['timetable_id' => $timetable->id, 'tab' => 'allocations']) }}"
                   class="px-3.5 py-2 rounded-xl text-xs font-bold transition {{ $activeTab === 'allocations' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                    📚 Beban JP, Guru &amp; Ruang ({{ $allocations->count() }})
                </a>
                <a href="{{ route('curriculum_schedules.index', ['timetable_id' => $timetable->id, 'tab' => 'integration']) }}"
                   class="px-3.5 py-2 rounded-xl text-xs font-bold transition {{ $activeTab === 'integration' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                    🔗 Integrasi LMS &amp; Bel Sekolah
                </a>
            @endif
            <a href="{{ route('curriculum_schedules.index', ['timetable_id' => $timetable->id, 'tab' => 'my_schedule']) }}"
               class="px-3.5 py-2 rounded-xl text-xs font-bold transition {{ $activeTab === 'my_schedule' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                👨‍🏫 Jadwal Mengajar Saya
            </a>
        </div>

        <!-- ======================= TAB: MATRIX ======================= -->
        @if($activeTab === 'matrix')
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-5 shadow-xs space-y-4">
                <form method="GET" action="{{ route('curriculum_schedules.index') }}" class="flex flex-wrap items-center justify-between gap-3 text-xs pb-3 border-b border-slate-100 dark:border-slate-800">
                    <input type="hidden" name="timetable_id" value="{{ $timetable->id }}">
                    <input type="hidden" name="tab" value="matrix">

                    <div class="flex flex-wrap items-center gap-2">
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
                        <h2 class="text-base font-black text-slate-900 dark:text-white">Struktur Waktu Pelajaran &amp; Master Jam Bel Sekolah</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Ubah jam mulai/selesai, durasi, istirahat, atau pembiasaan. Data ini langsung menjadi acuan jadwal KBM dan Bel Sekolah.</p>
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

        <!-- ======================= TAB: ALLOCATIONS (BEBAN JP & GURU) ======================= -->
        @if($activeTab === 'allocations' && $canManage)
            <div class="space-y-4">
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-5 shadow-xs space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-slate-100 dark:border-slate-800">
                        <div>
                            <h2 class="text-base font-black text-slate-900 dark:text-white">Alokasi Beban Mengajar, Ruang &amp; Aturan Blok JP</h2>
                            <p class="text-xs text-slate-500">Tarik otomatis pembagian mapel-rombel dari Master LMS, atur jumlah JP/minggu, pola blok (mis. 2,2), ruangan khusus, dan hari berhalangan.</p>
                        </div>
                        <form action="{{ route('curriculum_schedules.allocations.sync_master', $timetable->id) }}" method="POST">
                            @csrf
                            <input type="hidden" name="use_standard_jp" value="1">
                            <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs cursor-pointer">
                                🔄 Tarik Beban Guru dari Master LMS
                            </button>
                        </form>
                    </div>

                    <!-- Form Tambah Alokasi Manual -->
                    <form action="{{ route('curriculum_schedules.allocations.store', $timetable->id) }}" method="POST" class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 grid grid-cols-1 md:grid-cols-6 gap-3 text-xs items-end">
                        @csrf
                        <div>
                            <label class="block font-bold mb-1">Kelas</label>
                            <select name="school_class_id" required class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-2.5 py-2 text-xs">
                                @foreach($classes as $cls)
                                    <option value="{{ $cls->id }}">{{ $cls->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold mb-1">Mata Pelajaran</label>
                            <select name="subject_id" required class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-2.5 py-2 text-xs">
                                @foreach($subjects as $sub)
                                    <option value="{{ $sub->id }}">{{ $sub->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold mb-1">Guru Pengampu</label>
                            <select name="teacher_id" required class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-2.5 py-2 text-xs">
                                @foreach($teachers as $tch)
                                    <option value="{{ $tch->id }}">{{ $tch->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold mb-1">Ruangan (Opsional)</label>
                            <select name="room_id" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-2.5 py-2 text-xs">
                                <option value="">Ruang Kelas</option>
                                @foreach($rooms as $rm)
                                    <option value="{{ $rm->id }}">{{ $rm->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="grid grid-cols-2 gap-1.5">
                            <div>
                                <label class="block font-bold mb-1">JP/Mg</label>
                                <input type="number" name="weekly_jp" value="2" min="1" max="12" required class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-2.5 py-2 text-xs text-center">
                            </div>
                            <div>
                                <label class="block font-bold mb-1">Maks/Hr</label>
                                <input type="number" name="max_jp_per_day" value="2" min="1" max="6" required class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-2.5 py-2 text-xs text-center">
                            </div>
                        </div>
                        <div>
                            <button type="submit" class="w-full py-2.5 px-3 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold cursor-pointer">
                                + Tambah Alokasi
                            </button>
                        </div>
                    </form>

                    <!-- Tabel Alokasi -->
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="bg-slate-50 dark:bg-slate-800 border-b border-slate-200 dark:border-slate-700 text-[11px] font-black uppercase text-slate-500">
                                    <th class="p-3">Kelas</th>
                                    <th class="p-3">Mata Pelajaran</th>
                                    <th class="p-3">Guru Pengampu &amp; Ruang</th>
                                    <th class="p-3 w-20 text-center">JP/Mg</th>
                                    <th class="p-3 w-20 text-center">Maks/Hr</th>
                                    <th class="p-3 w-28 text-center">Pola Blok</th>
                                    <th class="p-3 text-center w-28">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @forelse($allocations as $alloc)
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
                                        <td colspan="7" class="p-8 text-center text-slate-400">
                                            Belum ada alokasi beban ajar. Klik tombol <strong>Tarik Beban Guru dari Master LMS</strong> atau tambah secara manual di atas.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif

        <!-- ======================= TAB: INTEGRATION (LMS & BEL) ======================= -->
        @if($activeTab === 'integration' && $canManage)
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-white dark:bg-slate-900 border border-cyan-200 dark:border-cyan-800 rounded-3xl p-6 shadow-xs space-y-4">
                    <h3 class="text-base font-black text-slate-900 dark:text-white flex items-center gap-2">
                        <span>💻</span>
                        <span>Sinkronisasi ke Pembuatan Pembelajaran LMS</span>
                    </h3>
                    <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                        Saat jadwal dipublikasikan ke LMS, seluruh kelas mata pelajaran (<code>CourseClass</code>) beserta jam mulai/selesai dan sesi presensi berulang akan otomatis mengikuti hasil jadwal anti-bentrok ini. Saat guru membuat kelas baru di LMS, jadwalnya juga langsung menarik jam resmi ini.
                    </p>
                    <form action="{{ route('curriculum_schedules.publish_sync', $timetable->id) }}" method="POST">
                        @csrf
                        <input type="hidden" name="sync_lms" value="1">
                        <input type="hidden" name="sync_bells" value="0">
                        <button type="submit" class="px-4 py-2.5 rounded-xl bg-cyan-600 hover:bg-cyan-700 text-white font-bold text-xs cursor-pointer">
                            💻 Terapkan Jadwal Ini ke LMS Sekarang
                        </button>
                    </form>
                </div>

                <div class="bg-white dark:bg-slate-900 border border-amber-200 dark:border-amber-800 rounded-3xl p-6 shadow-xs space-y-4">
                    <h3 class="text-base font-black text-slate-900 dark:text-white flex items-center gap-2">
                        <span>🔔</span>
                        <span>Sinkronisasi ke Aplikasi Bel Sekolah Digital</span>
                    </h3>
                    <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                        Seluruh jam masuk, pergantian jam pelajaran, istirahat, pembiasaan pagi, shalat Jumat, hingga jam pulang pada <strong>Master Jam KBM</strong> akan menyelaraskan jadwal otomatis <strong>Bel Sekolah &amp; Kios Bel</strong> secara akurat.
                    </p>
                    <form action="{{ route('curriculum_schedules.publish_sync', $timetable->id) }}" method="POST">
                        @csrf
                        <input type="hidden" name="sync_lms" value="0">
                        <input type="hidden" name="sync_bells" value="1">
                        <button type="submit" class="px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-black text-xs cursor-pointer">
                            🔔 Terapkan Master Jam ke Bel Sekolah
                        </button>
                    </form>
                </div>
            </div>
        @endif

        <!-- ======================= TAB: JADWAL MENGAJAR SAYA ======================= -->
        @if($activeTab === 'my_schedule')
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
                        <label class="block font-bold mb-1">Preset Struktur Jam &amp; Bel</label>
                        <select name="preset_key" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2">
                            <option value="sman1_47jp">Preset Resmi SMAN 1 Lengkong (47 JP + Pembiasaan + Bel)</option>
                            <option value="permendikdasmen_45jp">Preset Permendikdasmen No. 13/2025 (45 JP Standar)</option>
                            <option value="custom">Kosong (Atur Jam Sendiri)</option>
                        </select>
                    </div>
                    <label class="flex items-center gap-2 font-semibold">
                        <input type="checkbox" name="auto_sync_master" value="1" checked class="rounded text-indigo-600">
                        <span>Tarik otomatis pembagian guru &amp; rombel dari Master LMS</span>
                    </label>
                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                        <button type="button" onclick="document.getElementById('modalCreateTimetable').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 font-bold">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 text-white font-bold">Buat Jadwal</button>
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
