@extends('layouts.app')

@section('title', 'Menu Ruang Ujian CBT - SIS-SMA1LE')

@section('content')
@php
    $studentsPayload = $allActiveStudents->map(function ($student) use ($assignmentsByStudent) {
        $assignment = $assignmentsByStudent->get($student->id);
        $rawGrade = strtoupper(trim((string) ($student->schoolClass?->grade ?? '')));
        $normalizedGrade = match ($rawGrade) {
            '10', 'X' => 'X',
            '11', 'XI' => 'XI',
            '12', 'XII' => 'XII',
            default => $rawGrade !== '' ? $rawGrade : 'LAINNYA',
        };

        return [
            'id' => $student->id,
            'name' => $student->name,
            'nis' => $student->nis ?? '-',
            'class_id' => $student->class_id,
            'class_name' => $student->schoolClass?->name ?? 'Tanpa Kelas',
            'grade' => $normalizedGrade,
            'current_room_id' => $assignment?->cbt_room_id,
            'current_room_name' => $assignment?->room?->name,
        ];
    })->values();
@endphp

<div class="max-w-7xl mx-auto space-y-6">

    <!-- CBT HUB NAVIGATION TABS -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2 p-1.5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
            <a href="{{ route('cbt.index') }}"
               class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition flex items-center gap-2">
                <span>📝</span>
                <span>Daftar Paket Ujian</span>
            </a>
            <a href="{{ route('cbt.rooms.index') }}"
               class="px-4 py-2 rounded-xl text-xs font-extrabold bg-indigo-600 text-white shadow-sm flex items-center gap-2">
                <span>🏛️</span>
                <span>Menu Ruang Ujian &amp; Siswa</span>
            </a>
            <a href="{{ route('cbt.rooms.monitor') }}"
               class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition flex items-center gap-2">
                <span>📹</span>
                <span>Monitoring Kamera per Ruang</span>
            </a>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" onclick="openRoomPrintModal('daftar_hadir', '', '')"
               class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5 cursor-pointer">
                <span>📋</span>
                <span>Daftar Hadir Per Ruang</span>
            </button>
            <button type="button" onclick="openRoomPrintModal('berita_acara', '', '')"
               class="px-3.5 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-extrabold text-xs shadow-xs transition flex items-center gap-1.5 cursor-pointer">
                <span>📜</span>
                <span>Berita Acara Per Ruang</span>
            </button>
            <form action="{{ route('cbt.rooms.sync_exams') }}" method="POST" class="inline">
                @csrf
                <button type="submit"
                        class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 dark:bg-slate-800 dark:hover:bg-slate-700 text-white font-bold text-xs shadow-sm transition flex items-center gap-2">
                    <span>🔄</span>
                    <span>Sinkronkan Ruang ke Semua Ujian Aktif</span>
                </button>
            </form>
        </div>
    </div>

    <!-- HERO HEADER -->
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 text-white shadow-xl border border-indigo-500/20">
        <div class="relative p-6 sm:p-8 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
            <div class="space-y-2 max-w-2xl">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-indigo-500/20 border border-indigo-400/30 text-indigo-200 text-xs font-bold tracking-wide uppercase">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    Manajemen Ruang Ujian CBT Lintas Kelas &amp; Tingkat
                </div>
                <h1 class="text-2xl sm:text-3xl font-black tracking-tight">
                    Pembagian Ruang Ujian &amp; Peserta Lintas Tingkat
                </h1>
                <p class="text-sm text-slate-300 leading-relaxed">
                    Kelompokkan siswa ke dalam <strong>Ruang 01, Ruang 02, Ruang 03, dst.</strong> Satu ruang dapat berisi gabungan
                    <strong>Kelas X + XI</strong> maupun <strong>Kelas XI + XII</strong>. Siswa yang terdaftar di ruang akan otomatis
                    terbaca pada <strong>Monitoring Kamera per Ruang</strong> saat mengerjakan mata pelajaran apa pun.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3 shrink-0">
                <button type="button" onclick="openRoomImportModal()"
                        class="px-4 py-3 rounded-2xl bg-amber-400 hover:bg-amber-300 text-slate-950 font-extrabold text-sm shadow-lg shadow-amber-500/20 transition flex items-center gap-2 cursor-pointer">
                    <span>📥</span>
                    <span>Import Excel (22+ Ruang)</span>
                </button>
                <button type="button" onclick="openAutoDistributeModal()"
                        class="px-4 py-3 rounded-2xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-extrabold text-sm shadow-lg shadow-emerald-500/20 transition flex items-center gap-2 cursor-pointer">
                    <span>⚡</span>
                    <span>Bagi Lintas Kelas (Zig-Zag)</span>
                </button>
                <button type="button" onclick="openCreateRoomModal()"
                        class="px-5 py-3 rounded-2xl bg-indigo-500 hover:bg-indigo-400 text-white font-extrabold text-sm shadow-lg shadow-indigo-500/25 transition flex items-center gap-2 cursor-pointer">
                    <span>+</span>
                    <span>Tambah Ruang Baru</span>
                </button>
            </div>
        </div>
    </div>

    <!-- FLASH MESSAGES -->
    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-sm font-semibold flex items-center gap-2">
            <span>✅</span>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-sm font-semibold flex items-center gap-2">
            <span>⚠️</span>
            <span>{{ session('error') }}</span>
        </div>
    @endif
    @if($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-sm">
            <div class="font-extrabold mb-1">Periksa input form:</div>
            <ul class="list-disc pl-5 space-y-0.5 text-xs">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- KPI CARDS -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
            <div class="text-xs font-bold text-slate-500 dark:text-slate-400">Total Ruang Ujian</div>
            <div class="mt-2 text-2xl font-black text-slate-900 dark:text-white">{{ $rooms->count() }}</div>
            <div class="mt-1 text-[11px] font-semibold text-indigo-600 dark:text-indigo-400">Aktif siap monitoring</div>
        </div>
        <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
            <div class="text-xs font-bold text-slate-500 dark:text-slate-400">Siswa Terpetakan</div>
            <div class="mt-2 text-2xl font-black text-emerald-600 dark:text-emerald-400">{{ $assignmentsByStudent->count() }}</div>
            <div class="mt-1 text-[11px] font-semibold text-slate-500">Sudah memiliki nomor kursi</div>
        </div>
        <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
            <div class="text-xs font-bold text-slate-500 dark:text-slate-400">Belum Masuk Ruang</div>
            <div class="mt-2 text-2xl font-black {{ $unassignedStudents->count() > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-slate-400' }}">
                {{ $unassignedStudents->count() }}
            </div>
            <div class="mt-1 text-[11px] font-semibold text-slate-500">Siswa aktif belum dipetakan</div>
        </div>
        <div class="p-5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs">
            <div class="text-xs font-bold text-slate-500 dark:text-slate-400">Total Siswa Aktif</div>
            <div class="mt-2 text-2xl font-black text-slate-900 dark:text-white">{{ $allActiveStudents->count() }}</div>
            <div class="mt-1 text-[11px] font-semibold text-slate-500">Dari {{ $allClasses->count() }} rombel aktif</div>
        </div>
    </div>

    <!-- UNASSIGNED NOTICE -->
    @if($unassignedStudents->count() > 0)
        <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/70 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="flex items-start sm:items-center gap-3">
                <span class="text-xl shrink-0">🧭</span>
                <div>
                    <div class="text-sm font-extrabold text-amber-900 dark:text-amber-200">
                        Masih ada {{ $unassignedStudents->count() }} siswa aktif yang belum ditempatkan ke ruang ujian
                    </div>
                    <div class="text-xs text-amber-700 dark:text-amber-300">
                        Gunakan tombol <strong>Bagi Lintas Kelas (Zig-Zag)</strong> untuk membagi otomatis campuran kelas X/XI/XII, atau pilih manual di tiap kartu ruang.
                    </div>
                </div>
            </div>
            <button type="button" onclick="openAutoDistributeModal()"
                    class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-extrabold transition shrink-0">
                ⚡ Bagi Otomatis Sekarang
            </button>
        </div>
    @endif

    <!-- ROOMS LIST GRID -->
    @if($rooms->isEmpty())
        <div class="p-12 rounded-3xl bg-white dark:bg-slate-900 border border-dashed border-slate-300 dark:border-slate-700 text-center space-y-4">
            <div class="text-5xl">🏛️</div>
            <h2 class="text-xl font-black text-slate-900 dark:text-white">Belum Ada Ruang Ujian CBT</h2>
            <p class="text-sm text-slate-500 dark:text-slate-400 max-w-md mx-auto">
                Buat ruang terlebih dahulu (misalnya Ruang 01, Ruang 02, Ruang 03) atau langsung gunakan Pembagian Lintas Kelas Zig-Zag untuk membuat ruang otomatis.
            </p>
            <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
                <button type="button" onclick="openCreateRoomModal()"
                        class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-extrabold transition">
                    + Buat Ruang Manual
                </button>
                <button type="button" onclick="openAutoDistributeModal()"
                        class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-extrabold transition">
                    ⚡ Buat &amp; Bagi Lintas Kelas (Zig-Zag)
                </button>
            </div>
        </div>
    @else
        <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
            @foreach($rooms as $room)
                @php
                    $roomStudents = $room->students;
                    $studentCount = $roomStudents->count();
                    $capacity = max(1, (int) $room->capacity);
                    $fillPercent = min(100, (int) round(($studentCount / $capacity) * 100));
                    $gradeBreakdown = $roomStudents->groupBy(function ($s) {
                        $raw = strtoupper(trim((string) ($s->schoolClass?->grade ?? '')));
                        return match ($raw) {
                            '10', 'X' => 'Kelas X',
                            '11', 'XI' => 'Kelas XI',
                            '12', 'XII' => 'Kelas XII',
                            default => $raw !== '' ? 'Kelas ' . $raw : 'Lainnya',
                        };
                    })->map->count();
                    $classBreakdown = $roomStudents->groupBy(fn ($s) => $s->schoolClass?->name ?? 'Tanpa Kelas')->map->count();
                    $roomStudentIds = $roomStudents->pluck('id')->values()->all();
                    $roomEditPayload = [
                        'id' => $room->id,
                        'name' => $room->name,
                        'code' => $room->code,
                        'location' => $room->location,
                        'capacity' => $room->capacity,
                        'proctor_name' => $room->proctor_name,
                        'notes' => $room->notes,
                        'is_active' => (bool) $room->is_active,
                    ];
                    $roomAssignPayload = [
                        'id' => $room->id,
                        'name' => $room->name,
                        'capacity' => $room->capacity,
                        'student_ids' => $roomStudentIds,
                    ];
                @endphp

                <div class="rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden flex flex-col">
                    <!-- Room Header -->
                    <div class="p-5 sm:p-6 border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/60 space-y-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-lg font-black text-slate-900 dark:text-white">{{ $room->name }}</h2>
                                    @if($room->code)
                                        <span class="px-2 py-0.5 rounded-lg bg-indigo-100 dark:bg-indigo-950 text-indigo-700 dark:text-indigo-300 text-[11px] font-extrabold border border-indigo-200 dark:border-indigo-800">
                                            {{ $room->code }}
                                        </span>
                                    @endif
                                    @if(! $room->is_active)
                                        <span class="px-2 py-0.5 rounded-lg bg-slate-200 dark:bg-slate-800 text-slate-600 dark:text-slate-400 text-[10px] font-bold">
                                            NONAKTIF
                                        </span>
                                    @endif
                                </div>
                                <div class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500 dark:text-slate-400">
                                    <span>📍 {{ $room->location ?: 'Lokasi belum diisi' }}</span>
                                    <span>👮 Pengawas: {{ $room->proctor_name ?: 'Belum ditentukan' }}</span>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5">
                                <button type="button"
                                        data-room-id="{{ $room->id }}"
                                        data-proctor="{{ $room->proctor_name ?? '' }}"
                                        onclick="openRoomPrintModal('daftar_hadir', this.dataset.roomId, this.dataset.proctor)"
                                        class="px-2.5 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-950/60 dark:hover:bg-emerald-900 text-emerald-700 dark:text-emerald-300 text-xs font-bold transition cursor-pointer"
                                        title="Cetak Daftar Hadir Ruang {{ $room->name }}">
                                    📋
                                </button>
                                <button type="button"
                                        data-room-id="{{ $room->id }}"
                                        data-proctor="{{ $room->proctor_name ?? '' }}"
                                        onclick="openRoomPrintModal('berita_acara', this.dataset.roomId, this.dataset.proctor)"
                                        class="px-2.5 py-1.5 rounded-xl bg-amber-50 hover:bg-amber-100 dark:bg-amber-950/60 dark:hover:bg-amber-900 text-amber-700 dark:text-amber-300 text-xs font-bold transition cursor-pointer"
                                        title="Cetak Berita Acara Ruang {{ $room->name }}">
                                    📜
                                </button>
                                <a href="{{ route('cbt.rooms.monitor', ['room_id' => $room->id]) }}"
                                   class="px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-extrabold transition flex items-center gap-1.5"
                                   title="Monitor Kamera Ruang Ini">
                                    <span>📹</span>
                                    <span>Monitor</span>
                                </a>
                                <button type="button"
                                        data-room="{{ json_encode($roomEditPayload) }}"
                                        onclick="openEditRoomModal(JSON.parse(this.dataset.room))"
                                        class="px-2.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold transition"
                                        title="Edit Pengaturan Ruang">
                                    ✏️
                                </button>
                                <form action="{{ route('cbt.rooms.destroy', $room->id) }}" method="POST"
                                      onsubmit="return confirm('Hapus ruang {{ addslashes($room->name) }}? Semua pemetaan siswa di ruang ini akan dilepas.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="px-2.5 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/60 dark:hover:bg-rose-900 text-rose-600 dark:text-rose-300 text-xs font-bold transition"
                                            title="Hapus Ruang">
                                        🗑️
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- Capacity Meter -->
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between text-xs font-bold">
                                <span class="text-slate-600 dark:text-slate-300">Keterisian Kursi</span>
                                <span class="{{ $studentCount > $room->capacity ? 'text-amber-600 dark:text-amber-400' : 'text-slate-900 dark:text-white' }}">
                                    {{ $studentCount }} / {{ $room->capacity }} Siswa ({{ $fillPercent }}%)
                                </span>
                            </div>
                            <div class="h-2 rounded-full bg-slate-200 dark:bg-slate-800 overflow-hidden">
                                <div class="h-full rounded-full transition-all {{ $studentCount > $room->capacity ? 'bg-amber-500' : 'bg-emerald-500' }}"
                                     style="width: {{ $fillPercent }}%"></div>
                            </div>
                        </div>

                        <!-- Cross-Class Breakdown Badges -->
                        <div class="flex flex-wrap items-center gap-1.5">
                            @forelse($gradeBreakdown as $gradeLabel => $qty)
                                <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-950/70 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 text-[11px] font-extrabold">
                                    {{ $gradeLabel }}: {{ $qty }}
                                </span>
                            @empty
                                <span class="text-[11px] font-semibold text-slate-400 italic">Belum ada siswa di ruang ini</span>
                            @endforelse

                            @foreach($classBreakdown as $className => $qty)
                                <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-[10px] font-bold">
                                    {{ $className }} ({{ $qty }})
                                </span>
                            @endforeach
                        </div>
                    </div>

                    <!-- Student List Inside Room -->
                    <div class="p-4 sm:p-5 flex-1 flex flex-col justify-between space-y-4">
                        @if($roomStudents->isEmpty())
                            <div class="py-8 text-center text-xs text-slate-500 dark:text-slate-400">
                                Ruang kosong. Klik tombol <strong>Pilih / Kelola Siswa Ruang</strong> di bawah untuk memasukkan peserta dari berbagai kelas.
                            </div>
                        @else
                            <div class="max-h-72 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800 pr-1">
                                @foreach($roomStudents as $student)
                                    <div class="py-2 flex items-center justify-between gap-3 text-xs">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-mono text-[11px] font-bold shrink-0">
                                                {{ $student->pivot->seat_number ?: '-' }}
                                            </span>
                                            <div class="min-w-0">
                                                <div class="font-bold text-slate-900 dark:text-white truncate">{{ $student->name }}</div>
                                                <div class="text-[11px] text-slate-500 dark:text-slate-400">
                                                    NIS: {{ $student->nis ?? '-' }} •
                                                    <span class="font-bold text-indigo-600 dark:text-indigo-400">
                                                        {{ $student->schoolClass?->name ?? 'Tanpa Kelas' }}
                                                    </span>
                                                </div>
                                            </div>
                                        </div>

                                        <form action="{{ route('cbt.rooms.remove_student', [$room->id, $student->id]) }}" method="POST"
                                              onsubmit="return confirm('Keluarkan {{ addslashes($student->name) }} dari {{ addslashes($room->name) }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="px-2 py-1 rounded-lg text-[11px] font-bold text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-950/60 transition">
                                                Keluarkan
                                            </button>
                                        </form>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2">
                            <span class="text-[11px] text-slate-400 font-semibold">
                                {{ $room->notes ? \Illuminate\Support\Str::limit($room->notes, 45) : 'Siap lintas mata pelajaran' }}
                            </span>
                            <button type="button"
                                    data-assign="{{ json_encode($roomAssignPayload) }}"
                                    onclick="openAssignStudentsModal(JSON.parse(this.dataset.assign))"
                                    class="px-4 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/60 dark:hover:bg-indigo-900 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800 text-xs font-extrabold transition flex items-center gap-1.5">
                                <span>🧑‍🎓</span>
                                <span>Pilih / Kelola Siswa Ruang</span>
                            </button>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

</div>

@push('modals')
<!-- MODAL 1: TAMBAH / EDIT RUANG UJIAN -->
<div id="roomFormModal" class="hidden fixed inset-0 overflow-y-auto bg-slate-950/75 backdrop-blur-xs" style="z-index: 120;" onclick="if (event.target === this) closeRoomFormModal()">
    <div class="flex min-h-full items-end sm:items-center justify-center p-2 sm:p-6">
        <div class="w-full max-w-lg rounded-t-3xl sm:rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden flex flex-col my-auto" style="max-height: calc(100dvh - 1.5rem);" onclick="event.stopPropagation()">
            <div class="px-5 py-4 sm:px-6 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between shrink-0 gap-3">
                <h3 id="roomFormTitle" class="text-base font-black text-slate-900 dark:text-white truncate">Tambah Ruang Ujian Baru</h3>
                <button type="button" onclick="closeRoomFormModal()" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-white text-lg font-bold cursor-pointer">✕</button>
            </div>

            <form id="roomFormElement" action="{{ route('cbt.rooms.store') }}" method="POST" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                @csrf
                <input type="hidden" name="_method" id="roomFormMethod" value="POST">

                <div class="flex-1 min-h-0 overflow-y-auto p-5 sm:p-6 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Nama Ruang Ujian *</label>
                            <input type="text" name="name" id="roomInputName" required placeholder="Misal: Ruang 01"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm text-slate-900 dark:text-white focus:ring-2 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Kode Ruang</label>
                            <input type="text" name="code" id="roomInputCode" placeholder="R01"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm text-slate-900 dark:text-white focus:ring-2 focus:ring-indigo-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Lokasi / Gedung</label>
                            <input type="text" name="location" id="roomInputLocation" placeholder="Gedung A Lantai 1"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm text-slate-900 dark:text-white focus:ring-2 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Kapasitas Maksimal *</label>
                            <input type="number" name="capacity" id="roomInputCapacity" required min="1" max="200" value="36"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm text-slate-900 dark:text-white focus:ring-2 focus:ring-indigo-500">
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300">Pilihan Nama Pengawas / Proktor Ruang</label>
                        <select id="roomInputProctorSelect" onchange="syncRoomProctorSelect(this.value)"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs font-bold text-slate-900 dark:text-white focus:ring-2 focus:ring-indigo-500">
                            <option value="">-- Pilih dari Daftar Guru / Ketik Manual di Bawah --</option>
                            @foreach($proctors ?? [] as $p)
                                <option value="{{ $p->name }}">{{ $p->name }} {{ $p->nip ? '(NIP. '.$p->nip.')' : '' }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="proctor_name" id="roomInputProctor" placeholder="Atau ketik nama pengawas ruang secara manual..."
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm text-slate-900 dark:text-white focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Catatan Ruang</label>
                        <textarea name="notes" id="roomInputNotes" rows="2" placeholder="Misal: Campuran Kelas X & XI sesi pagi"
                                  class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm text-slate-900 dark:text-white focus:ring-2 focus:ring-indigo-500"></textarea>
                    </div>

                    <div id="roomActiveWrapper" class="hidden flex items-center gap-2">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" id="roomInputActive" value="1" checked
                               class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        <label for="roomInputActive" class="text-xs font-bold text-slate-700 dark:text-slate-300">Ruang aktif digunakan</label>
                    </div>
                </div>

                <div class="px-5 py-3.5 sm:px-6 border-t border-slate-100 dark:border-slate-800 flex items-center justify-end gap-2 shrink-0 bg-slate-50/80 dark:bg-slate-900/95">
                    <button type="button" onclick="closeRoomFormModal()"
                            class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 text-xs font-bold cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-extrabold shadow-sm cursor-pointer">
                        Simpan Ruang
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL 2: PILIH / KELOLA SISWA LINTAS KELAS KE RUANG -->
<div id="assignStudentsModal" class="hidden fixed inset-0 overflow-y-auto bg-slate-950/75 backdrop-blur-xs" style="z-index: 120;" onclick="if (event.target === this) closeAssignStudentsModal()">
    <div class="flex min-h-full items-end sm:items-center justify-center p-2 sm:p-6">
        <div class="w-full max-w-4xl rounded-t-3xl sm:rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden flex flex-col my-auto" style="max-height: calc(100dvh - 1.5rem);" onclick="event.stopPropagation()">
            <div class="px-5 py-4 sm:px-6 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3 shrink-0">
                <div>
                    <h3 class="text-base font-black text-slate-900 dark:text-white">
                        Kelola Peserta Ruang: <span id="assignModalRoomName" class="text-indigo-600 dark:text-indigo-400"></span>
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Centang siswa dari kelas manapun (bisa gabung Kelas X, XI, dan XII).
                        <span id="assignSelectedCounter" class="font-extrabold text-emerald-600 dark:text-emerald-400"></span>
                    </p>
                </div>
                <button type="button" onclick="closeAssignStudentsModal()" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-white text-lg font-bold cursor-pointer">✕</button>
            </div>

            <!-- Filters -->
            <div class="p-4 border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/50 space-y-3 shrink-0">
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" data-grade-btn="ALL" onclick="setAssignGradeFilter('ALL')"
                            class="assign-grade-pill px-3 py-1.5 rounded-xl text-xs font-extrabold bg-indigo-600 text-white">Semua Tingkat</button>
                    <button type="button" data-grade-btn="X" onclick="setAssignGradeFilter('X')"
                            class="assign-grade-pill px-3 py-1.5 rounded-xl text-xs font-bold bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">Kelas X</button>
                    <button type="button" data-grade-btn="XI" onclick="setAssignGradeFilter('XI')"
                            class="assign-grade-pill px-3 py-1.5 rounded-xl text-xs font-bold bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">Kelas XI</button>
                    <button type="button" data-grade-btn="XII" onclick="setAssignGradeFilter('XII')"
                            class="assign-grade-pill px-3 py-1.5 rounded-xl text-xs font-bold bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">Kelas XII</button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                    <select id="assignClassFilter" onchange="renderAssignStudentList()"
                            class="px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-semibold text-slate-900 dark:text-white">
                        <option value="">Semua Rombel / Kelas</option>
                        @foreach($allClasses as $cls)
                            <option value="{{ $cls->id }}">{{ $cls->name }} (Tingkat {{ $cls->grade }})</option>
                        @endforeach
                    </select>
                    <input type="text" id="assignSearchInput" oninput="renderAssignStudentList()" placeholder="Cari nama siswa atau NIS..."
                           class="px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs text-slate-900 dark:text-white">
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="toggleVisibleAssignStudents(true)"
                                class="flex-1 px-3 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 text-xs font-bold cursor-pointer">
                            ✓ Pilih Tampil
                        </button>
                        <button type="button" onclick="toggleVisibleAssignStudents(false)"
                                class="flex-1 px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-bold cursor-pointer">
                            ✕ Kosongkan Tampil
                        </button>
                    </div>
                </div>
            </div>

            <form id="assignStudentsForm" method="POST" class="flex-1 flex flex-col min-h-0 overflow-hidden">
                @csrf
                <input type="hidden" name="sync_room" value="1">
                <div id="assignHiddenSelectedInputs"></div>

                <div id="assignStudentListContainer" class="flex-1 min-h-0 overflow-y-auto p-4 grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <!-- Rendered via JS -->
                </div>

                <div class="px-5 py-3.5 sm:px-6 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3 bg-slate-50 dark:bg-slate-900/90 shrink-0">
                    <div class="text-xs text-slate-500 dark:text-slate-400">
                        Jika siswa sudah di ruang lain, mencentang siswa ini akan memindahkannya ke ruang ini dan memperbarui sesi CBT-nya.
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button" onclick="closeAssignStudentsModal()"
                                class="px-4 py-2.5 rounded-xl bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-bold cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                                class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-extrabold shadow-sm cursor-pointer">
                            💾 Simpan Daftar Peserta Ruang
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL 3: BAGI SISWA LINTAS KELAS OTOMATIS (ZIG-ZAG / SEKUENSIAL) -->
<div id="autoDistributeModal" class="hidden fixed inset-0 overflow-y-auto bg-slate-950/75 backdrop-blur-xs" style="z-index: 120;" onclick="if (event.target === this) closeAutoDistributeModal()">
    <div class="flex min-h-full items-end sm:items-center justify-center p-2 sm:p-6">
        <div class="w-full max-w-3xl rounded-t-3xl sm:rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden flex flex-col my-auto" style="max-height: calc(100dvh - 1.5rem);" onclick="event.stopPropagation()">
            <div class="px-5 py-4 sm:px-6 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between shrink-0 gap-3">
                <div class="min-w-0">
                    <h3 class="text-base font-black text-slate-900 dark:text-white truncate">⚡ Bagi Siswa Lintas Kelas ke Ruang Ujian</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Gabungkan beberapa tingkat/kelas (misal Kelas X + Kelas XI, atau Kelas XI + Kelas XII) lalu distribusikan secara merata ke ruang ujian.
                    </p>
                </div>
                <button type="button" onclick="closeAutoDistributeModal()" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-white text-lg font-bold cursor-pointer shrink-0">✕</button>
            </div>

            <form action="{{ route('cbt.rooms.auto_distribute') }}" method="POST" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                @csrf
                <div class="flex-1 min-h-0 overflow-y-auto p-5 sm:p-6 space-y-5">

            <!-- Step 1: Select Classes -->
            <div class="space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="text-xs font-black uppercase tracking-wider text-indigo-600 dark:text-indigo-400">
                        1. Pilih Kelas yang Akan Digabung *
                    </label>
                    <div class="flex flex-wrap gap-1.5">
                        <button type="button" onclick="selectDistributeGrades(['ALL'])" class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-[11px] font-bold text-slate-700 dark:text-slate-300">Semua</button>
                        <button type="button" onclick="selectDistributeGrades(['X', 'XI'])" class="px-2.5 py-1 rounded-lg bg-emerald-100 dark:bg-emerald-950 text-[11px] font-bold text-emerald-700 dark:text-emerald-300">Campur X + XI</button>
                        <button type="button" onclick="selectDistributeGrades(['XI', 'XII'])" class="px-2.5 py-1 rounded-lg bg-indigo-100 dark:bg-indigo-950 text-[11px] font-bold text-indigo-700 dark:text-indigo-300">Campur XI + XII</button>
                        <button type="button" onclick="selectDistributeGrades([])" class="px-2.5 py-1 rounded-lg bg-rose-50 dark:bg-rose-950/60 text-[11px] font-bold text-rose-600 dark:text-rose-300">Bersihkan</button>
                    </div>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2 max-h-48 overflow-y-auto p-3 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-950/40">
                    @foreach($allClasses as $cls)
                        @php
                            $clsGrade = match (strtoupper(trim((string) $cls->grade))) {
                                '10', 'X' => 'X',
                                '11', 'XI' => 'XI',
                                '12', 'XII' => 'XII',
                                default => strtoupper(trim((string) $cls->grade)),
                            };
                        @endphp
                        <label class="flex items-center gap-2 p-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 cursor-pointer hover:border-indigo-400">
                            <input type="checkbox" name="class_ids[]" value="{{ $cls->id }}" data-cls-grade="{{ $clsGrade }}"
                                   class="distribute-class-checkbox rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            <span class="text-xs font-bold text-slate-800 dark:text-slate-200 truncate">{{ $cls->name }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <!-- Step 2: Target Rooms or Auto-Create -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-2">
                    <label class="text-xs font-black uppercase tracking-wider text-indigo-600 dark:text-indigo-400">
                        2. Pilih Ruang Tujuan (Opsional)
                    </label>
                    <div class="max-h-40 overflow-y-auto p-3 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-950/40 space-y-1.5">
                        @forelse($rooms as $room)
                            <label class="flex items-center justify-between gap-2 p-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 cursor-pointer">
                                <span class="flex items-center gap-2">
                                    <input type="checkbox" name="room_ids[]" value="{{ $room->id }}" checked
                                           class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                    <span class="text-xs font-bold text-slate-800 dark:text-slate-200">{{ $room->name }}</span>
                                </span>
                                <span class="text-[11px] font-semibold text-slate-400">Kap {{ $room->capacity }}</span>
                            </label>
                        @empty
                            <div class="text-xs text-slate-400 py-2">Belum ada ruang. Isi jumlah ruang baru di sebelah kanan.</div>
                        @endforelse
                    </div>
                </div>

                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                            Atau Buat Ruang Baru Otomatis (Jumlah Ruang)
                        </label>
                        <input type="number" name="create_room_count" min="0" max="30" value="{{ $rooms->isEmpty() ? 3 : 0 }}"
                               class="w-full px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm text-slate-900 dark:text-white">
                        <p class="mt-1 text-[11px] text-slate-400">Isi 0 jika hanya menggunakan ruang yang dicentang.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Kapasitas Per Ruang Baru</label>
                        <input type="number" name="capacity" min="1" max="200" value="36"
                               class="w-full px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm text-slate-900 dark:text-white">
                    </div>
                </div>
            </div>

            <!-- Step 3: Distribution Mode -->
            <div class="space-y-2">
                <label class="text-xs font-black uppercase tracking-wider text-indigo-600 dark:text-indigo-400">
                    3. Pola Pembagian Kursi
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="p-3.5 rounded-2xl border-2 border-indigo-500 bg-indigo-50/50 dark:bg-indigo-950/30 cursor-pointer flex items-start gap-2.5">
                        <input type="radio" name="mode" value="zigzag" checked class="mt-0.5 text-indigo-600 focus:ring-indigo-500">
                        <div>
                            <div class="text-xs font-black text-slate-900 dark:text-white">⚡ Zig-Zag Lintas Kelas (Disarankan)</div>
                            <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                                Mengacak &amp; menyelang-nyeling peserta lintas tingkat/kelas di setiap ruangan (mencegah nyontek).
                            </div>
                        </div>
                    </label>
                    <label class="p-3.5 rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 cursor-pointer flex items-start gap-2.5">
                        <input type="radio" name="mode" value="sequential" class="mt-0.5 text-indigo-600 focus:ring-indigo-500">
                        <div>
                            <div class="text-xs font-black text-slate-900 dark:text-white">📋 Sekuensial (Urut Rombel)</div>
                            <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                                Mengisi ruang satu per satu secara berurutan sesuai kapasitas ruang.
                            </div>
                        </div>
                    </label>
                </div>
            </div>

                </div>

                <div class="px-5 py-3.5 sm:px-6 border-t border-slate-100 dark:border-slate-800 flex items-center justify-end gap-2 shrink-0 bg-slate-50/80 dark:bg-slate-900/95">
                    <button type="button" onclick="closeAutoDistributeModal()"
                            class="px-4 py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-bold cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-extrabold shadow-sm cursor-pointer">
                        ⚡ Jalankan Pembagian Ruang
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL 4: CETAK DAFTAR HADIR & BERITA ACARA PER RUANG + PILIH PENGAWAS -->
<div id="roomPrintModal" class="hidden fixed inset-0 overflow-y-auto bg-slate-950/75 backdrop-blur-xs" style="z-index: 120;" onclick="if (event.target === this) closeRoomPrintModal()">
    <div class="flex min-h-full items-end sm:items-center justify-center p-2 sm:p-6">
        <div class="w-full max-w-lg rounded-t-3xl sm:rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden flex flex-col my-auto" style="max-height: calc(100dvh - 1.5rem);" onclick="event.stopPropagation()">
            <div class="px-5 py-4 sm:px-6 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3 shrink-0">
                <div class="min-w-0">
                    <h3 id="roomPrintModalTitle" class="text-base font-black text-slate-900 dark:text-white truncate">🖨️ Cetak Dokumen Per Ruang</h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Pilih ruangan, nama pengawas, tanggal, serta sifat format dokumen</p>
                </div>
                <button type="button" onclick="closeRoomPrintModal()" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-white text-lg font-bold cursor-pointer shrink-0">✕</button>
            </div>

            <form id="roomPrintForm" method="GET" action="{{ route('cbt.rooms.daftar_hadir') }}" target="_blank" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                <div class="flex-1 min-h-0 overflow-y-auto p-5 sm:p-6 space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Pilih Jenis Dokumen</label>
                        <select id="roomPrintDocType" onchange="updateRoomPrintFormAction(this.value)"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs font-bold text-slate-900 dark:text-white">
                            <option value="daftar_hadir">📋 Daftar Hadir Peserta Per Ruang</option>
                            <option value="berita_acara">📜 Berita Acara Pelaksanaan (BAP) Per Ruang</option>
                        </select>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Pilih Ruang Ujian *</label>
                            <select name="room_id" id="roomPrintRoomId" onchange="syncDefaultProctorForRoom(this)"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs font-bold text-slate-900 dark:text-white">
                                @foreach($rooms as $r)
                                    <option value="{{ $r->id }}" data-proctor="{{ $r->proctor_name ?? '' }}">{{ $r->name }} {{ $r->code ? "({$r->code})" : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Tanggal Pelaksanaan</label>
                            <input type="date" name="date" value="{{ now()->toDateString() }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs font-bold text-slate-900 dark:text-white">
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300">Pilihan Nama Pengawas Ruang</label>
                        <select name="proctor_id" id="roomPrintProctorId" onchange="if (this.value) document.getElementById('roomPrintProctorName').value = ''"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs font-bold text-slate-900 dark:text-white">
                            <option value="">-- Sesuai Pengawas Ruang Default / Ketik Manual --</option>
                            @foreach($proctors ?? [] as $p)
                                <option value="{{ $p->id }}">{{ $p->name }} {{ $p->nip ? '(NIP. '.$p->nip.')' : '' }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="proctor_name" id="roomPrintProctorName"
                               oninput="if (this.value.trim() !== '') document.getElementById('roomPrintProctorId').value = ''"
                               placeholder="Atau ketik manual nama pengawas..."
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs text-slate-900 dark:text-white">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Format Dokumen</label>
                        <select name="is_manual"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs font-bold text-slate-900 dark:text-white">
                            <option value="0">Otomatis (TTD &amp; Data Kehadiran Tervalidasi)</option>
                            <option value="1">Format Manual (Blanko Kosong Tulis Tangan)</option>
                        </select>
                    </div>
                </div>

                <div class="px-5 py-3.5 sm:px-6 border-t border-slate-100 dark:border-slate-800 flex items-center justify-end gap-2 shrink-0 bg-slate-50/80 dark:bg-slate-900/95">
                    <button type="button" onclick="closeRoomPrintModal()" class="px-4 py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-bold cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-extrabold shadow-sm cursor-pointer">
                        🖨️ Buka &amp; Cetak Dokumen
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL 5: IMPORT MASSAL MASTER RUANG DARI MICROSOFT EXCEL (.XLSX) -->
<div id="roomImportModal" class="hidden fixed inset-0 overflow-y-auto bg-slate-950/75 backdrop-blur-xs" style="z-index: 120;" onclick="if (event.target === this) closeRoomImportModal()">
    <div class="flex min-h-full items-end sm:items-center justify-center p-2 sm:p-6">
        <div class="w-full max-w-xl rounded-t-3xl sm:rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden flex flex-col my-auto" style="max-height: calc(100dvh - 1.5rem);" onclick="event.stopPropagation()">
            <div class="px-5 py-4 sm:px-6 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3 shrink-0">
                <div class="min-w-0">
                    <h3 class="text-base font-black text-slate-900 dark:text-white truncate">📥 Import Massal Ruang Ujian (Microsoft Excel)</h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Buat atau perbarui 22+ ruang ujian CBT sekaligus langsung dari Excel (.xlsx)</p>
                </div>
                <button type="button" onclick="closeRoomImportModal()" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-white text-lg font-bold cursor-pointer shrink-0">✕</button>
            </div>

            <form action="{{ route('cbt.rooms.import') }}" method="POST" enctype="multipart/form-data" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                @csrf
                <div class="flex-1 min-h-0 overflow-y-auto p-5 sm:p-6 space-y-4">
                    <div class="p-4 rounded-2xl bg-indigo-50 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-800 space-y-3 text-xs">
                        <div>
                            <span class="font-bold text-indigo-950 dark:text-indigo-200 block">Langkah 1: Unduh Format Template Microsoft Office Excel (.xlsx)</span>
                            <span class="text-[11px] text-indigo-700 dark:text-indigo-400">Template otomatis memuat contoh <strong>22 ruang ujian (Ruang 01 s.d. Ruang 22)</strong> serta Sheet daftar Nama &amp; NIP Pengawas untuk memudahkan pengisian massal.</span>
                        </div>
                        <a href="{{ route('cbt.rooms.import_template') }}"
                           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-extrabold text-xs shadow-xs transition">
                            <span>📘 Unduh Template Excel (.xlsx) — 22+ Ruang</span>
                        </a>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 space-y-1.5 text-[11px] text-slate-600 dark:text-slate-300">
                        <div class="font-extrabold text-slate-800 dark:text-slate-100">Susunan Kolom Format Excel:</div>
                        <p><code class="font-mono text-indigo-600 dark:text-indigo-300">No | Nama Ruang * | Kode Ruang | Lokasi / Gedung | Kapasitas | Nama Pengawas Ruang | Catatan Ruang | Status</code></p>
                        <p class="text-slate-500 dark:text-slate-400">Jika <strong>Kode Ruang</strong> atau <strong>Nama Ruang</strong> sudah ada sebelumnya, sistem otomatis memperbarui datanya tanpa membuat duplikat.</p>
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300">Langkah 2: Upload File Excel (.xlsx / .xls / .csv) *</label>
                        <input type="file" name="import_file" required
                               accept=".xlsx,.xls,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel,text/csv"
                               class="w-full text-xs text-slate-600 dark:text-slate-300 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-amber-100 dark:file:bg-amber-950/60 file:text-amber-800 dark:file:text-amber-300 hover:file:bg-amber-200">
                    </div>

                    <label class="flex items-start gap-2.5 p-3 rounded-xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-900/50 cursor-pointer text-xs">
                        <input type="checkbox" name="replace_existing" value="1" class="mt-0.5 rounded text-rose-600 focus:ring-rose-500">
                        <span class="text-rose-900 dark:text-rose-200 font-semibold leading-snug">
                            Hapus semua ruang lama terlebih dahulu sebelum impor
                            <span class="block text-[10px] font-normal text-rose-700 dark:text-rose-300 mt-0.5">Centang opsi ini bila ingin mengganti bersih seluruh daftar ruang ujian sebelumnya dengan isi file Excel ini.</span>
                        </span>
                    </label>
                </div>

                <div class="px-5 py-3.5 sm:px-6 border-t border-slate-100 dark:border-slate-800 flex items-center justify-end gap-2 shrink-0 bg-slate-50/80 dark:bg-slate-900/95">
                    <button type="button" onclick="closeRoomImportModal()" class="px-4 py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-bold cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-black shadow-sm cursor-pointer">
                        📥 Upload &amp; Import Ruang Sekarang
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endpush

<script>
    const ALL_CBT_STUDENTS = @json($studentsPayload);
    const ROOM_STORE_URL = @json(route('cbt.rooms.store'));
    const ROOM_UPDATE_BASE_URL = @json(url('/cbt/rooms'));
    const ROOM_DAFTAR_HADIR_URL = @json(route('cbt.rooms.daftar_hadir'));
    const ROOM_BERITA_ACARA_URL = @json(route('cbt.rooms.berita_acara'));

    let currentAssignRoomId = null;
    let currentAssignCapacity = 36;
    let currentAssignGradeFilter = 'ALL';
    let selectedAssignStudentIds = new Set();

    function syncRoomProctorSelect(value) {
        if (value) {
            document.getElementById('roomInputProctor').value = value;
        }
    }

    function updateRoomPrintFormAction(docType) {
        const form = document.getElementById('roomPrintForm');
        const title = document.getElementById('roomPrintModalTitle');
        if (docType === 'berita_acara') {
            form.action = ROOM_BERITA_ACARA_URL;
            title.textContent = '📜 Cetak Berita Acara (BAP) Per Ruang';
        } else {
            form.action = ROOM_DAFTAR_HADIR_URL;
            title.textContent = '📋 Cetak Daftar Hadir Per Ruang';
        }
    }

    function syncDefaultProctorForRoom(selectEl) {
        const opt = selectEl?.options[selectEl.selectedIndex];
        const proctorName = opt?.dataset?.proctor || '';
        const proctorSelect = document.getElementById('roomPrintProctorId');
        const proctorInput = document.getElementById('roomPrintProctorName');
        let matched = false;
        if (proctorName) {
            for (const option of proctorSelect.options) {
                if (option.value && option.text.toLowerCase().includes(proctorName.toLowerCase())) {
                    proctorSelect.value = option.value;
                    proctorInput.value = '';
                    matched = true;
                    break;
                }
            }
        }
        if (!matched) {
            proctorSelect.value = '';
            proctorInput.value = proctorName;
        }
    }

    function openRoomPrintModal(docType, roomId, defaultProctor) {
        const typeSelect = document.getElementById('roomPrintDocType');
        typeSelect.value = docType === 'berita_acara' ? 'berita_acara' : 'daftar_hadir';
        updateRoomPrintFormAction(typeSelect.value);

        const roomSelect = document.getElementById('roomPrintRoomId');
        if (roomId) {
            roomSelect.value = String(roomId);
        }
        if (defaultProctor !== undefined && defaultProctor !== '') {
            const proctorInput = document.getElementById('roomPrintProctorName');
            const proctorSelect = document.getElementById('roomPrintProctorId');
            proctorSelect.value = '';
            proctorInput.value = defaultProctor;
        } else {
            syncDefaultProctorForRoom(roomSelect);
        }

        document.getElementById('roomPrintModal').classList.remove('hidden');
    }

    function closeRoomPrintModal() {
        document.getElementById('roomPrintModal').classList.add('hidden');
    }

    function openRoomImportModal() {
        document.getElementById('roomImportModal').classList.remove('hidden');
    }

    function closeRoomImportModal() {
        document.getElementById('roomImportModal').classList.add('hidden');
    }

    function openCreateRoomModal() {
        document.getElementById('roomFormTitle').textContent = 'Tambah Ruang Ujian Baru';
        document.getElementById('roomFormElement').action = ROOM_STORE_URL;
        document.getElementById('roomFormMethod').value = 'POST';
        document.getElementById('roomInputName').value = '';
        document.getElementById('roomInputCode').value = '';
        document.getElementById('roomInputLocation').value = '';
        document.getElementById('roomInputCapacity').value = 36;
        document.getElementById('roomInputProctorSelect').value = '';
        document.getElementById('roomInputProctor').value = '';
        document.getElementById('roomInputNotes').value = '';
        document.getElementById('roomActiveWrapper').classList.add('hidden');
        document.getElementById('roomFormModal').classList.remove('hidden');
    }

    function openEditRoomModal(room) {
        document.getElementById('roomFormTitle').textContent = 'Edit ' + room.name;
        document.getElementById('roomFormElement').action = ROOM_UPDATE_BASE_URL + '/' + room.id;
        document.getElementById('roomFormMethod').value = 'PUT';
        document.getElementById('roomInputName').value = room.name || '';
        document.getElementById('roomInputCode').value = room.code || '';
        document.getElementById('roomInputLocation').value = room.location || '';
        document.getElementById('roomInputCapacity').value = room.capacity || 36;
        document.getElementById('roomInputProctorSelect').value = room.proctor_name || '';
        document.getElementById('roomInputProctor').value = room.proctor_name || '';
        document.getElementById('roomInputNotes').value = room.notes || '';
        document.getElementById('roomInputActive').checked = Boolean(room.is_active);
        document.getElementById('roomActiveWrapper').classList.remove('hidden');
        document.getElementById('roomFormModal').classList.remove('hidden');
    }

    function closeRoomFormModal() {
        document.getElementById('roomFormModal').classList.add('hidden');
    }

    function openAssignStudentsModal(roomData) {
        currentAssignRoomId = roomData.id;
        currentAssignCapacity = roomData.capacity || 36;
        selectedAssignStudentIds = new Set((roomData.student_ids || []).map(Number));
        currentAssignGradeFilter = 'ALL';

        document.getElementById('assignModalRoomName').textContent = roomData.name;
        document.getElementById('assignStudentsForm').action = ROOM_UPDATE_BASE_URL + '/' + roomData.id + '/assign-students';
        document.getElementById('assignClassFilter').value = '';
        document.getElementById('assignSearchInput').value = '';

        setAssignGradeFilter('ALL');
        document.getElementById('assignStudentsModal').classList.remove('hidden');
    }

    function closeAssignStudentsModal() {
        document.getElementById('assignStudentsModal').classList.add('hidden');
    }

    function setAssignGradeFilter(grade) {
        currentAssignGradeFilter = grade;
        document.querySelectorAll('.assign-grade-pill').forEach((btn) => {
            const isActive = btn.getAttribute('data-grade-btn') === grade;
            btn.className = isActive
                ? 'assign-grade-pill px-3 py-1.5 rounded-xl text-xs font-extrabold bg-indigo-600 text-white'
                : 'assign-grade-pill px-3 py-1.5 rounded-xl text-xs font-bold bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700';
        });
        renderAssignStudentList();
    }

    function getFilteredAssignStudents() {
        const classIdFilter = document.getElementById('assignClassFilter').value;
        const searchTerm = document.getElementById('assignSearchInput').value.trim().toLowerCase();

        return ALL_CBT_STUDENTS.filter((student) => {
            if (currentAssignGradeFilter !== 'ALL' && student.grade !== currentAssignGradeFilter) {
                return false;
            }
            if (classIdFilter !== '' && String(student.class_id) !== String(classIdFilter)) {
                return false;
            }
            if (searchTerm !== '') {
                const haystack = (student.name + ' ' + student.nis + ' ' + student.class_name).toLowerCase();
                if (!haystack.includes(searchTerm)) {
                    return false;
                }
            }
            return true;
        });
    }

    function syncAssignHiddenInputs() {
        const container = document.getElementById('assignHiddenSelectedInputs');
        container.innerHTML = '';
        selectedAssignStudentIds.forEach((id) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'student_ids[]';
            input.value = String(id);
            container.appendChild(input);
        });
        document.getElementById('assignSelectedCounter').textContent =
            'Terpilih: ' + selectedAssignStudentIds.size + ' / Kapasitas ' + currentAssignCapacity;
    }

    function toggleAssignStudent(studentId, checked) {
        const numericId = Number(studentId);
        if (checked) {
            selectedAssignStudentIds.add(numericId);
        } else {
            selectedAssignStudentIds.delete(numericId);
        }
        syncAssignHiddenInputs();
    }

    function toggleVisibleAssignStudents(selectAll) {
        const filtered = getFilteredAssignStudents();
        filtered.forEach((student) => {
            if (selectAll) {
                selectedAssignStudentIds.add(Number(student.id));
            } else {
                selectedAssignStudentIds.delete(Number(student.id));
            }
        });
        renderAssignStudentList();
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text == null ? '' : String(text);
        return div.innerHTML;
    }

    function renderAssignStudentList() {
        const filtered = getFilteredAssignStudents();
        const container = document.getElementById('assignStudentListContainer');

        if (filtered.length === 0) {
            container.innerHTML = '<div class="col-span-full py-10 text-center text-xs text-slate-400">Tidak ada siswa yang sesuai dengan filter.</div>';
            syncAssignHiddenInputs();
            return;
        }

        container.innerHTML = filtered.map((student) => {
            const isChecked = selectedAssignStudentIds.has(Number(student.id));
            const inOtherRoom = student.current_room_id && Number(student.current_room_id) !== Number(currentAssignRoomId);
            const otherRoomBadge = inOtherRoom
                ? `<span class="px-1.5 py-0.5 rounded bg-amber-100 dark:bg-amber-950/70 text-amber-700 dark:text-amber-300 text-[10px] font-bold">Saat ini: ${escapeHtml(student.current_room_name)}</span>`
                : '';

            return `
                <label class="flex items-start gap-2.5 p-3 rounded-2xl border cursor-pointer transition ${isChecked ? 'border-indigo-500 bg-indigo-50/70 dark:bg-indigo-950/30' : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 hover:border-slate-300'}">
                    <input type="checkbox" ${isChecked ? 'checked' : ''}
                           onchange="toggleAssignStudent(${Number(student.id)}, this.checked)"
                           class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    <div class="min-w-0 flex-1">
                        <div class="text-xs font-extrabold text-slate-900 dark:text-white truncate">${escapeHtml(student.name)}</div>
                        <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-[11px] text-slate-500 dark:text-slate-400">
                            <span>${escapeHtml(student.nis)}</span>
                            <span>•</span>
                            <span class="font-bold text-indigo-600 dark:text-indigo-400">${escapeHtml(student.class_name)}</span>
                            ${otherRoomBadge}
                        </div>
                    </div>
                </label>
            `;
        }).join('');

        syncAssignHiddenInputs();
    }

    function openAutoDistributeModal() {
        document.getElementById('autoDistributeModal').classList.remove('hidden');
    }

    function closeAutoDistributeModal() {
        document.getElementById('autoDistributeModal').classList.add('hidden');
    }

    function selectDistributeGrades(targetGrades) {
        document.querySelectorAll('.distribute-class-checkbox').forEach((cb) => {
            if (targetGrades.includes('ALL')) {
                cb.checked = true;
            } else {
                const grade = cb.getAttribute('data-cls-grade');
                cb.checked = targetGrades.includes(grade);
            }
        });
    }
</script>
@endsection
