@php
    $schoolName = $identity->name ?? ($school['school_name'] ?? 'SMA NEGERI 1 LENGKONG');
    $semesterNum = (int) $setting->semester;
    $semesterLabel = ($setting->semester_ordinal ?: $semesterNum).' ('.($semesterNum % 2 === 1 ? 'Ganjil' : 'Genap').')';
    $yearLabel = $setting->academicYear->name ?? '2025/2026';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leger Nilai Kelas {{ $schoolClass->name }} - {{ $identity->name ?: 'SMAN 1 Lengkong' }}</title>
    <style>
        {!! $setting->pageCss('landscape') !!}
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 8.5pt;
            color: #000;
            background: #fff;
            margin: 0;
            padding: 0;
            line-height: 1.25;
        }
        .page {
            width: 100%;
            margin: 0 auto;
        }
        @media print {
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    @include('rapor_kurnas.print.partials.print_toolbar', ['documentLabel' => 'Leger Nilai Rapor Kelas'])

    <div class="page">
        @include('rapor_kurnas.print.partials.kop_sekolah', [
            'setting' => $setting,
            'identity' => $identity,
            'school' => $school,
        ])

        <div style="text-align: center; margin: 6px 0 8px 0;">
            <div style="font-size: 11.5pt; font-weight: 800; text-decoration: underline; text-transform: uppercase;">
                LEGER NILAI HASIL BELAJAR PESERTA DIDIK
            </div>
            <div style="font-size: 9pt; font-weight: 700; margin-top: 2px;">
                KELAS: {{ strtoupper($schoolClass->name) }} • SEMESTER {{ strtoupper($semesterLabel) }} • TAHUN PELAJARAN {{ $yearLabel }}
            </div>
            <div class="no-print" style="margin-top: 6px; display: inline-flex; gap: 8px;">
                <a href="{{ route('rapor_kurnas.print_leger.export', $schoolClass->id) }}" style="font-size: 8.5pt; padding: 4px 10px; background: #059669; color: #fff; text-decoration: none; border-radius: 4px; font-weight: 700;">Download Leger Semester (.xlsx)</a>
                <a href="{{ route('rapor_kurnas.print_leger.export_all', $schoolClass->id) }}" style="font-size: 8.5pt; padding: 4px 10px; background: #0f766e; color: #fff; text-decoration: none; border-radius: 4px; font-weight: 700;">Download Leger Semua Semester (.xlsx)</a>
            </div>
        </div>

        <table style="width: 100%; border-collapse: collapse; font-size: 8pt; margin-bottom: 10px;">
            <thead>
                <tr style="background-color: #f1f5f9;">
                    <th rowspan="2" style="width: 26px; border: 1px solid #000; padding: 4px 2px; text-align: center;">No</th>
                    <th rowspan="2" style="width: 72px; border: 1px solid #000; padding: 4px 4px; text-align: center;">NIS / NISN</th>
                    <th rowspan="2" style="min-width: 140px; border: 1px solid #000; padding: 4px 6px; text-align: left;">Nama Peserta Didik</th>
                    <th rowspan="2" style="width: 24px; border: 1px solid #000; padding: 4px 2px; text-align: center;">L/P</th>
                    <th colspan="{{ max(1, $courseClasses->count()) }}" style="border: 1px solid #000; padding: 3px; text-align: center;">
                        Nilai Mata Pelajaran
                    </th>
                    <th rowspan="2" style="width: 42px; border: 1px solid #000; padding: 4px 2px; text-align: center;">Jml</th>
                    <th rowspan="2" style="width: 42px; border: 1px solid #000; padding: 4px 2px; text-align: center;">Rata2</th>
                    <th colspan="3" style="border: 1px solid #000; padding: 3px; text-align: center;">Absensi</th>
                </tr>
                <tr style="background-color: #f1f5f9;">
                    @forelse($courseClasses as $cc)
                        @php
                            $shortLabel = ($shortNames[$cc->subject_id] ?? null)
                                ?: \Illuminate\Support\Str::limit($cc->subject->short_name ?? ($cc->subject->name ?? 'MP'), 12, '');
                        @endphp
                        <th style="border: 1px solid #000; padding: 3px 2px; text-align: center; font-size: 7.5pt;" title="{{ $cc->subject->name ?? '' }}">
                            {{ $shortLabel }}
                        </th>
                    @empty
                        <th style="border: 1px solid #000; padding: 3px; text-align: center;">-</th>
                    @endforelse
                    <th style="width: 24px; border: 1px solid #000; padding: 3px 2px; text-align: center;">S</th>
                    <th style="width: 24px; border: 1px solid #000; padding: 3px 2px; text-align: center;">I</th>
                    <th style="width: 24px; border: 1px solid #000; padding: 3px 2px; text-align: center;">A</th>
                </tr>
            </thead>
            <tbody>
                @foreach($students as $idx => $st)
                    @php
                        $stScores = ($scores->get($st->id) ?? collect())->keyBy('course_class_id');
                        $hr = $homerooms->get($st->id);
                        $sum = 0.0;
                        $cnt = 0;
                    @endphp
                    <tr>
                        <td style="border: 1px solid #000; padding: 3px 2px; text-align: center;">{{ $idx + 1 }}</td>
                        <td style="border: 1px solid #000; padding: 3px 4px; text-align: center;">{{ $st->nis ?? $st->nisn ?? '-' }}</td>
                        <td style="border: 1px solid #000; padding: 3px 6px; font-weight: 600;">{{ $st->name }}</td>
                        <td style="border: 1px solid #000; padding: 3px 2px; text-align: center;">
                            {{ in_array(strtoupper((string) $st->gender), ['L', 'LAKI-LAKI'], true) ? 'L' : 'P' }}
                        </td>
                        @forelse($courseClasses as $cc)
                            @php
                                $sc = $stScores->get($cc->id);
                                $val = $sc?->score;
                                if ($val !== null) {
                                    $sum += (float) $val;
                                    $cnt++;
                                }
                            @endphp
                            <td style="border: 1px solid #000; padding: 3px 2px; text-align: center;">
                                {{ $val !== null ? number_format((float) $val, 0) : '-' }}
                            </td>
                        @empty
                            <td style="border: 1px solid #000; padding: 3px; text-align: center;">-</td>
                        @endforelse
                        <td style="border: 1px solid #000; padding: 3px 2px; text-align: center; font-weight: 700;">
                            {{ $cnt > 0 ? number_format($sum, 0) : '-' }}
                        </td>
                        <td style="border: 1px solid #000; padding: 3px 2px; text-align: center; font-weight: 700;">
                            {{ $cnt > 0 ? number_format($sum / $cnt, 1) : '-' }}
                        </td>
                        <td style="border: 1px solid #000; padding: 3px 2px; text-align: center;">{{ $hr->sick ?? 0 }}</td>
                        <td style="border: 1px solid #000; padding: 3px 2px; text-align: center;">{{ $hr->permission ?? 0 }}</td>
                        <td style="border: 1px solid #000; padding: 3px 2px; text-align: center;">{{ $hr->absent ?? 0 }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @include('rapor_kurnas.print.partials.signature_block', [
            'setting' => $setting,
            'identity' => $identity,
            'schoolClass' => $schoolClass,
            'showParent' => false,
        ])
    </div>
</body>
</html>
