@php
    $schoolName = $identity->name ?? ($school['school_name'] ?? 'SMA NEGERI 1 LENGKONG');
    $groupedSubjects = $subjectGroups->groupBy('group_type');
    $scoreDecimals = (int) ($setting->skl_score_decimals ?? 0);
    $avgDecimals = (int) ($setting->skl_average_decimals ?? 2);
    $showAvgRow = (bool) ($setting->skl_show_average_row ?? true);
    $showPhoto = (bool) ($setting->skl_show_photo ?? true);

    $gradDate = $transcript?->graduation_date
        ? \Carbon\Carbon::parse($transcript->graduation_date)->translatedFormat('d F Y')
        : ($setting->report_date ? \Carbon\Carbon::parse($setting->report_date)->translatedFormat('d F Y') : now()->translatedFormat('d F Y'));
    $birthDate = $student->birth_date ? \Carbon\Carbon::parse($student->birth_date)->translatedFormat('d F Y') : '-';
    $showImg = (bool) ($setting->show_signature_image ?? true);
    $ksSigUrl = $showImg && ! empty($setting->headmaster_signature) ? asset('storage/'.$setting->headmaster_signature) : null;
    $stampUrl = $showImg && ! empty($setting->school_stamp) ? asset('storage/'.$setting->school_stamp) : null;

    $finalScores = [];
    foreach ($subjectGroups as $sg) {
        $entry = $scoresBySubject[$sg->subject_id] ?? [];
        $val = $entry['final_score'] ?? $entry['report_average'] ?? $entry['exam_score'] ?? null;
        if ($val !== null) {
            $finalScores[] = (float) $val;
        }
    }
    $overallAvg = ! empty($finalScores)
        ? array_sum($finalScores) / count($finalScores)
        : ($transcript?->average_score !== null ? (float) $transcript->average_score : null);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transkrip Nilai Ijazah - {{ $student->name }}</title>
    <style>
        {!! $setting->pageCss('portrait') !!}
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 9.5pt;
            color: #000;
            background: #fff;
            margin: 0;
            padding: 0;
            line-height: 1.3;
        }
        .page {
            width: 100%;
            max-width: 185mm;
            margin: 0 auto;
        }
        @media print {
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    @include('rapor_kurnas.print.partials.print_toolbar', ['documentLabel' => 'Transkrip Nilai Ijazah'])

    <div class="page">
        @include('rapor_kurnas.print.partials.kop_sekolah', [
            'setting' => $setting,
            'identity' => $identity,
            'school' => $school,
            'kopWidthPct' => $setting->skl_kop_percentage ?? 100,
        ])

        <div style="text-align: center; margin: 8px 0 10px 0;">
            <div style="font-size: 12.5pt; font-weight: 800; text-decoration: underline; text-transform: uppercase;">
                TRANSKRIP NILAI IJAZAH SMA
            </div>
            <div style="font-size: 10pt; font-weight: 700; margin-top: 2px;">
                {{ strtoupper($schoolName) }}
            </div>
            <div style="font-size: 9.5pt; font-style: italic; margin-top: 2px;">
                Nomor: {{ $transcript?->transcript_number ?: ($transcript?->skl_number ?: '-') }}
            </div>
        </div>

        <table style="width: 100%; border-collapse: collapse; border: none; font-size: 9.5pt; margin-bottom: 10px;">
            <tr>
                <td style="width: 26%; border: none; padding: 1.5px 4px;">Nama Peserta Didik</td>
                <td style="width: 2%; border: none; padding: 1.5px 2px;">:</td>
                <td style="width: 34%; border: none; padding: 1.5px 4px; font-weight: 700;">{{ $student->name }}</td>
                <td style="width: 18%; border: none; padding: 1.5px 4px;">Nomor Ijazah</td>
                <td style="width: 2%; border: none; padding: 1.5px 2px;">:</td>
                <td style="width: 18%; border: none; padding: 1.5px 4px; font-weight: 700;">{{ $transcript?->diploma_number ?: '-' }}</td>
            </tr>
            <tr>
                <td style="border: none; padding: 1.5px 4px;">Tempat, Tanggal Lahir</td>
                <td style="border: none; padding: 1.5px 2px;">:</td>
                <td style="border: none; padding: 1.5px 4px;">{{ $student->birth_place ?? '-' }}, {{ $birthDate }}</td>
                <td style="border: none; padding: 1.5px 4px;">Status Kelulusan</td>
                <td style="border: none; padding: 1.5px 2px;">:</td>
                <td style="border: none; padding: 1.5px 4px; font-weight: 700;">{{ strtoupper($transcript?->status_graduation ?? 'LULUS') }}</td>
            </tr>
            <tr>
                <td style="border: none; padding: 1.5px 4px;">NIS / NISN</td>
                <td style="border: none; padding: 1.5px 2px;">:</td>
                <td style="border: none; padding: 1.5px 4px;">{{ $student->nis ?? '-' }} / {{ $student->nisn ?? '-' }}</td>
                <td style="border: none; padding: 1.5px 4px;">Tanggal Lulus</td>
                <td style="border: none; padding: 1.5px 2px;">:</td>
                <td style="border: none; padding: 1.5px 4px;">{{ $gradDate }}</td>
            </tr>
        </table>

        <table style="width: 100%; border-collapse: collapse; font-size: 9pt; margin-bottom: 12px;">
            <thead>
                <tr style="background-color: #f1f5f9;">
                    <th style="width: 34px; border: 1px solid #000; padding: 5px 4px; text-align: center;">No</th>
                    <th style="border: 1px solid #000; padding: 5px 8px; text-align: left;">Mata Pelajaran</th>
                    <th style="width: 82px; border: 1px solid #000; padding: 5px 4px; text-align: center;">Rata2 Rapor</th>
                    <th style="width: 82px; border: 1px solid #000; padding: 5px 4px; text-align: center;">{{ $setting->skl_score_column_title ?: 'Nilai US' }}</th>
                    <th style="width: 88px; border: 1px solid #000; padding: 5px 4px; text-align: center;">Nilai Ijazah</th>
                </tr>
            </thead>
            <tbody>
                @php $no = 1; @endphp
                @forelse($groupedSubjects as $groupType => $groups)
                    <tr>
                        <td colspan="5" style="border: 1px solid #000; padding: 4px 8px; font-weight: 700; background-color: #f8fafc;">
                            {{ $setting->subjectGroupName((string) $groupType) }}
                        </td>
                    </tr>
                    @foreach($groups as $sg)
                        @php
                            $sc = $scoresBySubject[$sg->subject_id] ?? [];
                            $rAvg = $sc['report_average'] ?? null;
                            $uScore = $sc['exam_score'] ?? null;
                            $fScore = $sc['final_score'] ?? $rAvg ?? $uScore;
                        @endphp
                        <tr>
                            <td style="border: 1px solid #000; padding: 4px; text-align: center;">{{ $no++ }}</td>
                            <td style="border: 1px solid #000; padding: 4px 8px;">{{ $sg->resolvedName() }}</td>
                            <td style="border: 1px solid #000; padding: 4px; text-align: center;">
                                {{ $rAvg !== null ? number_format((float) $rAvg, $scoreDecimals, ',', '.') : '-' }}
                            </td>
                            <td style="border: 1px solid #000; padding: 4px; text-align: center;">
                                {{ $uScore !== null ? number_format((float) $uScore, $scoreDecimals, ',', '.') : '-' }}
                            </td>
                            <td style="border: 1px solid #000; padding: 4px; text-align: center; font-weight: 700;">
                                {{ $fScore !== null ? number_format((float) $fScore, $scoreDecimals, ',', '.') : '-' }}
                            </td>
                        </tr>
                    @endforeach
                @empty
                    <tr>
                        <td colspan="5" style="border: 1px solid #000; padding: 8px; text-align: center;">
                            Belum ada data mata pelajaran transkrip.
                        </td>
                    </tr>
                @endforelse

                @if($showAvgRow)
                    <tr style="background-color: #f8fafc; font-weight: 700;">
                        <td colspan="4" style="border: 1px solid #000; padding: 5px 8px; text-align: center;">
                            Rata-Rata Nilai Keseluruhan
                        </td>
                        <td style="border: 1px solid #000; padding: 5px 4px; text-align: center;">
                            {{ $overallAvg !== null ? number_format($overallAvg, $avgDecimals, ',', '.') : '-' }}
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>

        <table style="width: 100%; border-collapse: collapse; border: none; page-break-inside: avoid;">
            <tr>
                <td style="width: 50%; border: none; vertical-align: top; padding-left: 64px;">
                    @if($showPhoto)
                        <div style="width: 3cm; height: 4cm; border: 1px solid #000; display: flex; align-items: center; justify-content: center; overflow: hidden; text-align: center;">
                            @if(!empty($student->photo))
                                <img src="{{ asset('storage/'.$student->photo) }}" alt="Pas Foto {{ $student->name }}" style="width: 100%; height: 100%; object-fit: cover;">
                            @else
                                <span style="font-size: 9pt; line-height: 1.4;">Pas Foto<br>3 × 4 cm</span>
                            @endif
                        </div>
                    @endif
                </td>
                <td style="width: 50%; border: none; vertical-align: top;">
                    <div>{{ $setting->report_place ?? 'Sukabumi' }}, {{ $gradDate }}</div>
                    <div>{{ $setting->headmaster_label ?? 'Kepala Sekolah,' }}</div>
                    <div style="position: relative; height: 64px; margin: 4px 0;">
                        @if($stampUrl)
                            <img src="{{ $stampUrl }}" alt="Stempel Sekolah" style="position: absolute; left: -12px; top: -4px; height: 62px; opacity: 0.85;">
                        @endif
                        @if($ksSigUrl)
                            <img src="{{ $ksSigUrl }}" alt="TTD Kepala Sekolah" style="position: relative; height: 58px; object-fit: contain;">
                        @endif
                    </div>
                    <div style="font-weight: 700; text-decoration: underline;">
                        {{ $setting->headmaster_name ?? ($identity->headmaster_name ?? '-') }}
                    </div>
                    <div>
                        {{ $setting->nip_label ?? 'NIP.' }} {{ $setting->headmaster_nip ?? ($identity->headmaster_nip ?? '-') }}
                    </div>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
