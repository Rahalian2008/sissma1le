@php
    $schoolName = $identity->name ?? ($school['school_name'] ?? 'SMA NEGERI 1 LENGKONG');
    $yearLabel = $timetable->academicYear?->name ?? '2025/2026';
    $days = $periodsByDay->keys();
    $maxJp = $periods->where('is_kbm_slot', true)->max('period_number') ?: 10;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Jadwal Pembelajaran (Jadwal KBM) - {{ $schoolName }}</title>
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        body { font-family: 'Times New Roman', Times, serif; font-size: 9pt; color: #000; background: #fff; margin: 0; padding: 14px; }
        .no-print { margin-bottom: 12px; display: flex; gap: 8px; align-items: center; }
        .btn { padding: 6px 12px; background: #312e81; color: #fff; text-decoration: none; border-radius: 6px; font-family: sans-serif; font-size: 12px; font-weight: 700; border: none; cursor: pointer; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #000; padding: 4px 6px; vertical-align: top; }
        th { background: #eef2ff; text-align: center; font-weight: 700; }
        @media print { .no-print { display: none !important; } body { padding: 0; } }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()" class="btn">🖨️ Cetak / Simpan PDF</button>
        <a href="{{ route('curriculum_schedules.index', ['timetable_id' => $timetable->id]) }}" class="btn" style="background:#475569;">← Kembali ke Aplikasi Jadwal</a>
    </div>

    <div style="text-align: center; border-bottom: 2px solid #000; padding-bottom: 6px; margin-bottom: 10px;">
        <div style="font-size: 13pt; font-weight: 800; text-transform: uppercase;">{{ $schoolName }}</div>
        <div style="font-size: 11pt; font-weight: 700; margin-top: 2px;">JADWAL PEMBELAJARAN (JADWAL KBM) — {{ strtoupper($timetable->name) }}</div>
        <div style="font-size: 9.5pt;">Tahun Pelajaran {{ $yearLabel }} • Semester {{ $timetable->semester }}</div>
        @if($mode === 'teacher' && $selectedTeacher)
            <div style="font-size: 10pt; font-weight: 700; margin-top: 3px;">GURU PENGAMPU: {{ strtoupper($selectedTeacher->name) }} (NIP: {{ $selectedTeacher->nip ?: '-' }})</div>
        @elseif($selectedClass)
            <div style="font-size: 10pt; font-weight: 700; margin-top: 3px;">KELAS / ROMBEL: {{ strtoupper($selectedClass->name) }}</div>
        @endif
    </div>

    @php
        $grid = [];
        $filtered = $mode === 'teacher' && $selectedTeacher
            ? $entries->where('teacher_id', $selectedTeacher->id)
            : ($selectedClass ? $entries->where('school_class_id', $selectedClass->id) : $entries);
        foreach ($filtered as $e) {
            $grid[$e->day][(int) $e->period_number] = $e;
        }
    @endphp

    <table>
        <thead>
            <tr>
                <th style="width: 72px;">Jam Ke</th>
                @foreach($days as $day)
                    <th>{{ $day }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @for($jp = 1; $jp <= $maxJp; $jp++)
                <tr>
                    <td style="text-align: center; font-weight: 700;">Jam Ke-{{ $jp }}</td>
                    @foreach($days as $day)
                        @php
                            $pObj = $periodsByDay->get($day, collect())->firstWhere('period_number', $jp);
                            $item = $grid[$day][$jp] ?? null;
                        @endphp
                        <td>
                            @if($pObj)
                                <div style="font-size: 7.5pt; color: #475569;">{{ $pObj->start_time }} - {{ $pObj->end_time }}</div>
                            @endif
                            @if($item)
                                <div style="font-weight: 700;">{{ $item->subject?->name }}</div>
                                <div style="font-size: 8pt;">
                                    {{ $mode === 'teacher' ? ($item->schoolClass?->name ?? '-') : ($item->teacher?->name ?? '-') }}
                                </div>
                            @else
                                <div style="color: #94a3b8; text-align: center;">-</div>
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endfor
        </tbody>
    </table>

    <table style="border: none; margin-top: 22px; page-break-inside: avoid;">
        <tr>
            <td style="border: none; width: 50%; text-align: center;">
                Mengetahui,<br>Kepala Sekolah
                <div style="height: 55px;"></div>
                <strong>{{ $identity->headmaster_name ?: ($school['headmaster_name'] ?? 'Kepala Sekolah') }}</strong><br>
                NIP. {{ $identity->headmaster_nip ?: ($school['headmaster_nip'] ?? '-') }}
            </td>
            <td style="border: none; width: 50%; text-align: center;">
                {{ $identity->district ? str_replace('Kecamatan ', '', $identity->district) : 'Lengkong' }}, {{ date('d F Y') }}<br>
                Wakil Kepala Sekolah Bidang Kurikulum
                <div style="height: 55px;"></div>
                <strong>______________________________</strong><br>
                NIP. -
            </td>
        </tr>
    </table>
</body>
</html>
