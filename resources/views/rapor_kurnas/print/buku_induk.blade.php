@php
    $schoolName = $identity->name ?? ($school['school_name'] ?? 'SMA NEGERI 1 LENGKONG');
    $groupedSubjects = $subjectGroups->groupBy('group_type');
    $father = $student->parents->first(fn ($p) => strtolower((string) $p->relation_type) === 'ayah' || strtolower((string) $p->relation_type) === 'father');
    $mother = $student->parents->first(fn ($p) => strtolower((string) $p->relation_type) === 'ibu' || strtolower((string) $p->relation_type) === 'mother');
    $parentName = $father?->name ?? ($student->father_name ?? ($mother?->name ?? ($student->mother_name ?? '-')));

    $showImg = (bool) ($setting->show_signature_image ?? true);
    $ksSigUrl = $showImg && ! empty($setting->headmaster_signature) ? asset('storage/'.$setting->headmaster_signature) : null;
    $stampUrl = $showImg && ! empty($setting->school_stamp) ? asset('storage/'.$setting->school_stamp) : null;
    $reportDate = $setting->report_date ? \Carbon\Carbon::parse($setting->report_date)->translatedFormat('d F Y') : now()->translatedFormat('d F Y');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buku Induk Peserta Didik - {{ $student->name }}</title>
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
    @include('rapor_kurnas.print.partials.print_toolbar', ['documentLabel' => 'Lembar Buku Induk Siswa'])

    <div class="page">
        @include('rapor_kurnas.print.partials.kop_sekolah', [
            'setting' => $setting,
            'identity' => $identity,
            'school' => $school,
        ])

        <div style="text-align: center; margin: 6px 0 10px 0;">
            <div style="font-size: 12pt; font-weight: 800; text-decoration: underline; text-transform: uppercase;">
                LEMBAR BUKU INDUK PESERTA DIDIK
            </div>
            <div style="font-size: 9.5pt; font-weight: 700; margin-top: 2px;">
                {{ strtoupper($schoolName) }} — TAHUN PELAJARAN {{ $setting->academicYear->name ?? '2025/2026' }}
            </div>
        </div>

        <!-- Ringkasan Identitas & Foto Siswa -->
        <table style="width: 100%; border-collapse: collapse; border: none; font-size: 9pt; margin-bottom: 10px;">
            <tr>
                <td style="border: none; vertical-align: top; padding-right: 10px;">
                    <table style="width: 100%; border-collapse: collapse; border: none;">
                        <tr>
                            <td style="width: 34%; border: none; padding: 1.5px 3px;">1. Nama Peserta Didik</td>
                            <td style="width: 2%; border: none; padding: 1.5px 2px;">:</td>
                            <td style="border: none; padding: 1.5px 3px; font-weight: 700;">{{ strtoupper($student->name) }}</td>
                        </tr>
                        <tr>
                            <td style="border: none; padding: 1.5px 3px;">2. NIS / NISN</td>
                            <td style="border: none; padding: 1.5px 2px;">:</td>
                            <td style="border: none; padding: 1.5px 3px;">{{ $student->nis ?? '-' }} / {{ $student->nisn ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td style="border: none; padding: 1.5px 3px;">3. Tempat, Tgl Lahir</td>
                            <td style="border: none; padding: 1.5px 2px;">:</td>
                            <td style="border: none; padding: 1.5px 3px;">{{ $student->birth_place ?? '-' }}, {{ $student->birth_date ? \Carbon\Carbon::parse($student->birth_date)->translatedFormat('d F Y') : '-' }}</td>
                        </tr>
                        <tr>
                            <td style="border: none; padding: 1.5px 3px;">4. Jenis Kelamin / Agama</td>
                            <td style="border: none; padding: 1.5px 2px;">:</td>
                            <td style="border: none; padding: 1.5px 3px;">{{ in_array(strtoupper((string) $student->gender), ['L', 'LAKI-LAKI'], true) ? 'Laki-laki' : 'Perempuan' }} / {{ $student->religion ?? 'Islam' }}</td>
                        </tr>
                        <tr>
                            <td style="border: none; padding: 1.5px 3px;">5. Nama Orang Tua</td>
                            <td style="border: none; padding: 1.5px 2px;">:</td>
                            <td style="border: none; padding: 1.5px 3px;">{{ $parentName }}</td>
                        </tr>
                        <tr>
                            <td style="border: none; padding: 1.5px 3px;">6. Alamat Peserta Didik</td>
                            <td style="border: none; padding: 1.5px 2px;">:</td>
                            <td style="border: none; padding: 1.5px 3px;">{{ $student->address ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td style="border: none; padding: 1.5px 3px;">7. Sekolah Asal / Diterima</td>
                            <td style="border: none; padding: 1.5px 2px;">:</td>
                            <td style="border: none; padding: 1.5px 3px;">
                                {{ $student->school_origin ?: ($student->previous_school ?? '-') }} (Kelas {{ $student->admission_class ?: 'X' }})
                            </td>
                        </tr>
                        <tr>
                            <td style="border: none; padding: 1.5px 3px;">8. Kelas Aktif / No. Ijazah</td>
                            <td style="border: none; padding: 1.5px 2px;">:</td>
                            <td style="border: none; padding: 1.5px 3px;">{{ $student->schoolClass->name ?? '-' }} / {{ $transcript?->diploma_number ?: '-' }}</td>
                        </tr>
                    </table>
                </td>
                <td style="width: 110px; border: none; vertical-align: top; text-align: right;">
                    <div style="width: 2.6cm; height: 3.4cm; border: 1px solid #000; display: inline-flex; align-items: center; justify-content: center; overflow: hidden; text-align: center;">
                        @if(!empty($student->photo))
                            <img src="{{ asset('storage/'.$student->photo) }}" alt="Foto {{ $student->name }}" style="width: 100%; height: 100%; object-fit: cover;">
                        @else
                            <span style="font-size: 8pt;">Foto<br>3 × 4</span>
                        @endif
                    </div>
                </td>
            </tr>
        </table>

        <!-- Riwayat Nilai Akademik Semester 1 s.d. 6 -->
        <div style="font-weight: 700; font-size: 9.5pt; margin-bottom: 4px;">
            A. Riwayat Pencapaian Nilai Rapor (Semester 1 s.d. 6) &amp; Nilai Akhir
        </div>
        <table style="width: 100%; border-collapse: collapse; font-size: 8.5pt; margin-bottom: 10px;">
            <thead>
                <tr style="background-color: #f1f5f9;">
                    <th rowspan="2" style="width: 30px; border: 1px solid #000; padding: 4px; text-align: center;">No</th>
                    <th rowspan="2" style="border: 1px solid #000; padding: 4px 6px; text-align: left;">Mata Pelajaran</th>
                    <th colspan="6" style="border: 1px solid #000; padding: 3px; text-align: center;">Nilai Semester</th>
                    <th rowspan="2" style="width: 58px; border: 1px solid #000; padding: 4px; text-align: center;">Rata2</th>
                    <th rowspan="2" style="width: 58px; border: 1px solid #000; padding: 4px; text-align: center;">Nilai Akhir</th>
                </tr>
                <tr style="background-color: #f1f5f9;">
                    @for($s = 1; $s <= 6; $s++)
                        <th style="width: 38px; border: 1px solid #000; padding: 3px; text-align: center;">{{ $s }}</th>
                    @endfor
                </tr>
            </thead>
            <tbody>
                @php $no = 1; @endphp
                @foreach($groupedSubjects as $groupType => $groups)
                    <tr>
                        <td colspan="10" style="border: 1px solid #000; padding: 3.5px 6px; font-weight: 700; background-color: #f8fafc;">
                            {{ $setting->subjectGroupName((string) $groupType) }}
                        </td>
                    </tr>
                    @foreach($groups as $sg)
                        @php
                            $sid = $sg->subject_id;
                            $semRow = $scoresBySubjectSemester[$sid] ?? [];
                            $subSummary = $scoresBySubject[$sid] ?? [];
                        @endphp
                        <tr>
                            <td style="border: 1px solid #000; padding: 3px; text-align: center;">{{ $no++ }}</td>
                            <td style="border: 1px solid #000; padding: 3px 6px;">{{ $sg->resolvedName() }}</td>
                            @for($s = 1; $s <= 6; $s++)
                                <td style="border: 1px solid #000; padding: 3px; text-align: center;">
                                    {{ isset($semRow[$s]) && $semRow[$s] !== null ? number_format((float) $semRow[$s], 0) : '-' }}
                                </td>
                            @endfor
                            <td style="border: 1px solid #000; padding: 3px; text-align: center; font-weight: 700;">
                                {{ isset($subSummary['report_average']) && $subSummary['report_average'] !== null ? number_format((float) $subSummary['report_average'], 1) : '-' }}
                            </td>
                            <td style="border: 1px solid #000; padding: 3px; text-align: center; font-weight: 700;">
                                {{ isset($subSummary['final_score']) && $subSummary['final_score'] !== null ? number_format((float) $subSummary['final_score'], 1) : '-' }}
                            </td>
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>

        <!-- Kehadiran Kumulatif & Ekstrakurikuler -->
        <table style="width: 100%; border-collapse: collapse; border: none; font-size: 8.5pt; margin-bottom: 12px; page-break-inside: avoid;">
            <tr>
                <td style="width: 45%; border: none; vertical-align: top; padding-right: 10px;">
                    <div style="font-weight: 700; margin-bottom: 3px;">B. Rekap Kehadiran Kumulatif</div>
                    <table style="width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="border: 1px solid #000; padding: 3px 6px;">Sakit</td>
                            <td style="border: 1px solid #000; padding: 3px 6px; text-align: center;">{{ $cumulativeAttendance['sick'] ?? 0 }} hari</td>
                        </tr>
                        <tr>
                            <td style="border: 1px solid #000; padding: 3px 6px;">Izin</td>
                            <td style="border: 1px solid #000; padding: 3px 6px; text-align: center;">{{ $cumulativeAttendance['permission'] ?? 0 }} hari</td>
                        </tr>
                        <tr>
                            <td style="border: 1px solid #000; padding: 3px 6px;">Tanpa Keterangan</td>
                            <td style="border: 1px solid #000; padding: 3px 6px; text-align: center;">{{ $cumulativeAttendance['absent'] ?? 0 }} hari</td>
                        </tr>
                    </table>
                </td>
                <td style="width: 55%; border: none; vertical-align: top;">
                    <div style="font-weight: 700; margin-bottom: 3px;">C. Riwayat Ekstrakurikuler</div>
                    <table style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr style="background-color: #f1f5f9;">
                                <th style="border: 1px solid #000; padding: 3px 6px; text-align: left;">Kegiatan</th>
                                <th style="width: 65px; border: 1px solid #000; padding: 3px 6px; text-align: center;">Predikat</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($extracurriculars as $ex)
                                <tr>
                                    <td style="border: 1px solid #000; padding: 3px 6px;">{{ $ex->extracurricular->name ?? '-' }}</td>
                                    <td style="border: 1px solid #000; padding: 3px 6px; text-align: center; font-weight: 700;">{{ $ex->predicate ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2" style="border: 1px solid #000; padding: 3px 6px; text-align: center;">-</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </td>
            </tr>
        </table>

        <!-- TTD Kepala Sekolah -->
        <table style="width: 100%; border-collapse: collapse; border: none; page-break-inside: avoid;">
            <tr>
                <td style="width: 58%; border: none;"></td>
                <td style="width: 42%; border: none; vertical-align: top;">
                    <div>{{ $setting->report_place ?? 'Sukabumi' }}, {{ $reportDate }}</div>
                    <div>{{ $setting->headmaster_label ?? 'Kepala Sekolah,' }}</div>
                    <div style="position: relative; height: 58px; margin: 4px 0;">
                        @if($stampUrl)
                            <img src="{{ $stampUrl }}" alt="Stempel Sekolah" style="position: absolute; left: -10px; top: -4px; height: 56px; opacity: 0.85;">
                        @endif
                        @if($ksSigUrl)
                            <img src="{{ $ksSigUrl }}" alt="TTD Kepala Sekolah" style="position: relative; height: 54px; object-fit: contain;">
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
