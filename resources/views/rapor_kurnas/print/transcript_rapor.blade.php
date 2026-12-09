@php
    $schoolName = $identity->name ?? ($school['school_name'] ?? 'SMA NEGERI 1 LENGKONG');
    $groupedSubjects = $subjectGroups->groupBy('group_type');
    $scoreDecimals = (int) ($setting->skl_score_decimals ?? 0);
    $avgDecimals = (int) ($setting->skl_average_decimals ?? 2);
    $showPhoto = (bool) ($setting->skl_show_photo ?? true);

    $birthDate = $student->birth_date ? \Carbon\Carbon::parse($student->birth_date)->translatedFormat('d F Y') : '-';
    $reportDate = $setting->report_date ? \Carbon\Carbon::parse($setting->report_date)->translatedFormat('d F Y') : now()->translatedFormat('d F Y');
    $showImg = (bool) ($setting->show_signature_image ?? true);
    $ksSigUrl = $showImg && ! empty($setting->headmaster_signature) ? asset('storage/'.$setting->headmaster_signature) : null;
    $stampUrl = $showImg && ! empty($setting->school_stamp) ? asset('storage/'.$setting->school_stamp) : null;

    $semTotals = array_fill(1, 6, []);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transkrip Nilai Rapor (Smt 1-6) - {{ $student->name }}</title>
    <style>
        {!! $setting->pageCss('portrait') !!}
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 9pt;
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
    @include('rapor_kurnas.print.partials.print_toolbar', ['documentLabel' => 'Transkrip Nilai Rapor (Smt 1–6)'])

    <div class="page">
        @include('rapor_kurnas.print.partials.kop_sekolah', [
            'setting' => $setting,
            'identity' => $identity,
            'school' => $school,
            'kopWidthPct' => $setting->skl_kop_percentage ?? 100,
        ])

        <div style="text-align: center; margin: 6px 0 10px 0;">
            <div style="font-size: 12pt; font-weight: 800; text-decoration: underline; text-transform: uppercase;">
                TRANSKRIP NILAI RAPOR PESERTA DIDIK
            </div>
            <div style="font-size: 9.5pt; font-weight: 700; margin-top: 2px;">
                {{ strtoupper($schoolName) }} — SEMESTER 1 S.D. 6
            </div>
        </div>

        <table style="width: 100%; border-collapse: collapse; border: none; font-size: 9pt; margin-bottom: 10px;">
            <tr>
                <td style="width: 24%; border: none; padding: 1.5px 4px;">Nama Peserta Didik</td>
                <td style="width: 2%; border: none; padding: 1.5px 2px;">:</td>
                <td style="width: 36%; border: none; padding: 1.5px 4px; font-weight: 700;">{{ $setting->formatStudentName($student->name) }}</td>
                <td style="width: 16%; border: none; padding: 1.5px 4px;">Kelas Terakhir</td>
                <td style="width: 2%; border: none; padding: 1.5px 2px;">:</td>
                <td style="width: 20%; border: none; padding: 1.5px 4px;">{{ $student->schoolClass->name ?? '-' }}</td>
            </tr>
            <tr>
                <td style="border: none; padding: 1.5px 4px;">NIS / NISN</td>
                <td style="border: none; padding: 1.5px 2px;">:</td>
                <td style="border: none; padding: 1.5px 4px;">{{ $student->nis ?? '-' }} / {{ $student->nisn ?? '-' }}</td>
                <td style="border: none; padding: 1.5px 4px;">Sekolah Asal</td>
                <td style="border: none; padding: 1.5px 2px;">:</td>
                <td style="border: none; padding: 1.5px 4px;">{{ $student->school_origin ?: ($student->previous_school ?? '-') }}</td>
            </tr>
            <tr>
                <td style="border: none; padding: 1.5px 4px;">Tempat, Tgl Lahir</td>
                <td style="border: none; padding: 1.5px 2px;">:</td>
                <td style="border: none; padding: 1.5px 4px;" colspan="4">{{ $student->birth_place ?? '-' }}, {{ $birthDate }}</td>
            </tr>
        </table>

        <table style="width: 100%; border-collapse: collapse; font-size: 8.5pt; margin-bottom: 12px;">
            <thead>
                <tr style="background-color: #f1f5f9;">
                    <th rowspan="2" style="width: 30px; border: 1px solid #000; padding: 4px; text-align: center;">No</th>
                    <th rowspan="2" style="border: 1px solid #000; padding: 4px 6px; text-align: left;">Mata Pelajaran</th>
                    <th colspan="6" style="border: 1px solid #000; padding: 3px; text-align: center;">Semester</th>
                    <th rowspan="2" style="width: 68px; border: 1px solid #000; padding: 4px; text-align: center;">Rata-Rata</th>
                </tr>
                <tr style="background-color: #f1f5f9;">
                    @for($s = 1; $s <= 6; $s++)
                        <th style="width: 40px; border: 1px solid #000; padding: 3px; text-align: center;">{{ $s }}</th>
                    @endfor
                </tr>
            </thead>
            <tbody>
                @php $no = 1; @endphp
                @foreach($groupedSubjects as $groupType => $groups)
                    <tr>
                        <td colspan="9" style="border: 1px solid #000; padding: 4px 6px; font-weight: 700; background-color: #f8fafc;">
                            {{ $setting->subjectGroupName((string) $groupType) }}
                        </td>
                    </tr>
                    @foreach($groups as $sg)
                        @php
                            $sid = $sg->subject_id;
                            $semRow = $scoresBySubjectSemester[$sid] ?? [];
                            $rowAvg = $scoresBySubject[$sid]['report_average'] ?? null;
                        @endphp
                        <tr>
                            <td style="border: 1px solid #000; padding: 3.5px; text-align: center;">{{ $no++ }}</td>
                            <td style="border: 1px solid #000; padding: 3.5px 6px;">{{ $sg->resolvedName() }}</td>
                            @for($s = 1; $s <= 6; $s++)
                                @php
                                    $v = $semRow[$s] ?? null;
                                    if ($v !== null) {
                                        $semTotals[$s][] = (float) $v;
                                    }
                                @endphp
                                <td style="border: 1px solid #000; padding: 3.5px; text-align: center;">
                                    {{ $v !== null ? number_format((float) $v, $scoreDecimals, ',', '.') : '-' }}
                                </td>
                            @endfor
                            <td style="border: 1px solid #000; padding: 3.5px; text-align: center; font-weight: 700;">
                                {{ $rowAvg !== null ? number_format((float) $rowAvg, $avgDecimals, ',', '.') : '-' }}
                            </td>
                        </tr>
                    @endforeach
                @endforeach

                <tr style="background-color: #f8fafc; font-weight: 700;">
                    <td colspan="2" style="border: 1px solid #000; padding: 4px 6px; text-align: center;">
                        Rata-Rata Semester
                    </td>
                    @php $allAvgValues = []; @endphp
                    @for($s = 1; $s <= 6; $s++)
                        @php
                            $semAvg = ! empty($semTotals[$s]) ? array_sum($semTotals[$s]) / count($semTotals[$s]) : null;
                            if ($semAvg !== null) {
                                $allAvgValues[] = $semAvg;
                            }
                        @endphp
                        <td style="border: 1px solid #000; padding: 4px; text-align: center;">
                            {{ $semAvg !== null ? number_format($semAvg, $avgDecimals, ',', '.') : '-' }}
                        </td>
                    @endfor
                    <td style="border: 1px solid #000; padding: 4px; text-align: center;">
                        {{ ! empty($allAvgValues) ? number_format(array_sum($allAvgValues) / count($allAvgValues), $avgDecimals, ',', '.') : '-' }}
                    </td>
                </tr>
            </tbody>
        </table>

        <table style="width: 100%; border-collapse: collapse; border: none; page-break-inside: avoid;">
            <tr>
                <td style="width: 52%; border: none; vertical-align: top; padding-left: 56px;">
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
                <td style="width: 48%; border: none; vertical-align: top;">
                    <div>{{ $setting->report_place ?? 'Sukabumi' }}, {{ $reportDate }}</div>
                    <div>{{ $setting->headmaster_label ?? 'Kepala Sekolah,' }}</div>
                    <div style="position: relative; height: 62px; margin: 4px 0;">
                        @if($stampUrl)
                            <img src="{{ $stampUrl }}" alt="Stempel Sekolah" style="position: absolute; left: -12px; top: -4px; height: 60px; opacity: 0.85;">
                        @endif
                        @if($ksSigUrl)
                            <img src="{{ $ksSigUrl }}" alt="TTD Kepala Sekolah" style="position: relative; height: 56px; object-fit: contain;">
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
