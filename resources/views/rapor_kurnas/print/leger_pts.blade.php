<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leger Asesmen Tengah Semester (PTS) - Kelas {{ $schoolClass->name }} - SMAN 1 Lengkong</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm 12mm 10mm 12mm;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 8pt;
            color: #000;
            background: #fff;
            margin: 0;
            padding: 0;
        }
        .header {
            text-align: center;
            margin-bottom: 10px;
        }
        .header h1 {
            font-size: 13pt;
            margin: 0;
            text-transform: uppercase;
        }
        .header p {
            font-size: 9pt;
            margin: 2px 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8pt;
        }
        th, td {
            border: 1px solid #000;
            padding: 3px 4px;
        }
        th {
            background-color: #e2e8f0;
            text-align: center;
            font-weight: bold;
        }
        .text-center {
            text-align: center;
        }
        .no-print {
            background: #1e293b;
            color: #fff;
            padding: 10px;
            text-align: center;
            margin-bottom: 10px;
            font-family: sans-serif;
            font-size: 12px;
        }
        @media print {
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()" style="background: #10b981; color: white; border: none; padding: 6px 14px; border-radius: 6px; font-weight: bold; cursor: pointer;">
            🖨️ Cetak Leger PTS
        </button>
        <span style="margin: 0 10px;">|</span>
        <span>Leger Nilai Asesmen Tengah Semester (PTS/STS) - Kelas {{ $schoolClass->name }}</span>
    </div>

    <div class="header">
        <h1>Leger Nilai Asesmen Tengah Semester (PTS/STS)</h1>
        <p><strong>{{ $identity->name ?: 'SMAN 1 LENGKONG' }}</strong> | Tahun Ajaran: {{ $setting->academicYear?->name ?: '2025/2026' }} - Semester {{ $setting->semester == '2' ? 'Genap' : 'Ganjil' }}</p>
        <p>Kelas: <strong>{{ $schoolClass->name }}</strong> | Wali Kelas: <strong>{{ $schoolClass->teacher?->name ?: '-' }}</strong></p>
    </div>

    <table>
        <thead>
            <tr>
                <th rowspan="2" style="width: 3%;">No</th>
                <th rowspan="2" style="width: 8%;">NISN</th>
                <th rowspan="2" style="width: 20%;">Nama Siswa</th>
                <th rowspan="2" style="width: 3%;">L/P</th>
                <th colspan="{{ max(1, $courseClasses->count()) }}">Mata Pelajaran (Nilai PTS)</th>
                <th rowspan="2" style="width: 5%;">Total</th>
                <th rowspan="2" style="width: 5%;">Rata2</th>
                <th colspan="3">Absensi</th>
            </tr>
            <tr>
                @forelse($courseClasses as $cc)
                    <th style="font-size: 7pt; width: {{ 50 / max(1, $courseClasses->count()) }}%;">
                        {{ $cc->subject?->code ?: substr($cc->subject?->name ?? 'Mapel', 0, 6) }}
                    </th>
                @empty
                    <th>-</th>
                @endforelse
                <th style="width: 2.5%;">S</th>
                <th style="width: 2.5%;">I</th>
                <th style="width: 2.5%;">A</th>
            </tr>
        </thead>
        <tbody>
            @forelse($students as $idx => $s)
                @php
                    $studentScores = $scores->get($s->id, collect());
                    $total = 0;
                    $count = 0;
                    $homeroom = $homerooms->get($s->id);
                @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="text-center font-mono">{{ $s->nisn ?: '-' }}</td>
                    <td><strong>{{ $s->name }}</strong></td>
                    <td class="text-center">{{ $s->gender }}</td>
                    @forelse($courseClasses as $cc)
                        @php
                            $sc = $studentScores->firstWhere('course_class_id', $cc->id);
                            $pts = $sc ? ($sc->mid_term_score !== null ? $sc->mid_term_score : $sc->score) : null;
                            if ($pts !== null && $pts > 0) {
                                $total += $pts;
                                $count++;
                            }
                        @endphp
                        <td class="text-center">
                            {{ $pts !== null && $pts > 0 ? number_format($pts, 0) : '-' }}
                        </td>
                    @empty
                        <td class="text-center">-</td>
                    @endforelse
                    <td class="text-center font-bold">{{ $count > 0 ? number_format($total, 0) : '-' }}</td>
                    <td class="text-center font-bold">{{ $count > 0 ? number_format($total / $count, 1) : '-' }}</td>
                    <td class="text-center">{{ $homeroom ? $homeroom->sick : 0 }}</td>
                    <td class="text-center">{{ $homeroom ? $homeroom->permission : 0 }}</td>
                    <td class="text-center">{{ $homeroom ? $homeroom->absent : 0 }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 7 + max(1, $courseClasses->count()) }}" class="text-center" style="padding: 10px;">
                        Belum ada data siswa di kelas ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table style="margin-top: 15px; border: none;">
        <tr style="border: none;">
            <td style="border: none; width: 60%;"></td>
            <td style="border: none; width: 40%; text-align: center; font-size: 8.5pt;">
                {{ $setting->report_place ?: 'Lengkong' }}, {{ $setting->mid_term_report_date ? $setting->mid_term_report_date->translatedFormat('d F Y') : date('d F Y') }}<br>
                Wali Kelas {{ $schoolClass->name }},
                <br><br><br><br>
                <strong><u>{{ $schoolClass->teacher?->name ?: '...................................................' }}</u></strong><br>
                NIP. {{ $schoolClass->teacher?->nip ?: '-' }}
            </td>
        </tr>
    </table>
</body>
</html>
