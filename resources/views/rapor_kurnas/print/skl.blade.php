@php
    $father = $student->parents->first(fn ($p) => strtolower((string) $p->relation_type) === 'ayah' || strtolower((string) $p->relation_type) === 'father');
    $mother = $student->parents->first(fn ($p) => strtolower((string) $p->relation_type) === 'ibu' || strtolower((string) $p->relation_type) === 'mother');
    $guardian = $student->parents->first(fn ($p) => strtolower((string) $p->relation_type) === 'wali' || strtolower((string) $p->relation_type) === 'guardian');
    $parentName = $father?->name ?? ($student->father_name ?? ($mother?->name ?? ($student->mother_name ?? ($guardian?->name ?? '-'))));

    $sklNumber = $transcript?->skl_number
        ?: ($setting->skl_announcement_number
            ?: ($setting->skl_number_prefix ?? '421.3/   /SMAN1L/').date('Y'));

    $gradDate = $transcript?->graduation_date
        ? \Carbon\Carbon::parse($transcript->graduation_date)->translatedFormat('d F Y')
        : ($setting->report_date ? \Carbon\Carbon::parse($setting->report_date)->translatedFormat('d F Y') : now()->translatedFormat('d F Y'));

    $scoreDecimals = (int) ($setting->skl_score_decimals ?? 0);
    $avgDecimals = (int) ($setting->skl_average_decimals ?? 2);
    $scoreColTitle = $setting->skl_score_column_title ?: 'Nilai US';
    $showAvgRow = (bool) ($setting->skl_show_average_row ?? true);
    $showPhoto = (bool) ($setting->skl_show_photo ?? true);
    $showCurriculumCol = (bool) ($setting->skl_show_curriculum_col ?? false);
    $groupedSubjects = $subjectGroups->groupBy('group_type');

    $showImg = (bool) ($setting->show_signature_image ?? true);
    $ksSigUrl = $showImg && ! empty($setting->headmaster_signature) ? asset('storage/'.$setting->headmaster_signature) : null;
    $stampUrl = $showImg && ! empty($setting->school_stamp) ? asset('storage/'.$setting->school_stamp) : null;
    $schoolName = $identity->name ?? ($school['school_name'] ?? 'SMA Negeri 1 Lengkong');
    $openingText = $setting->skl_opening_text
        ?: 'Kepala '.$schoolName.', '.$identity->district.', '.$identity->city.', Provinsi '.$identity->province.' menerangkan dengan sebenarnya bahwa:';
    $closingText = $setting->skl_closing_text
        ?: 'Surat Keterangan Lulus ini berlaku sementara sampai diterbitkannya Ijazah resmi, apabila di kemudian hari terdapat kekeliruan dalam data maupun nilai akan dilakukan perbaikan sebagaimana mestinya.';

    $numericScores = [];
    foreach ($subjectGroups as $sg) {
        $entry = $scoresBySubject[$sg->subject_id] ?? [];
        $val = $entry['exam_score'] ?? $entry['final_score'] ?? $entry['report_average'] ?? null;
        if ($val !== null) {
            $numericScores[] = (float) $val;
        }
    }
    $computedAvg = ! empty($numericScores)
        ? array_sum($numericScores) / count($numericScores)
        : ($transcript?->average_score !== null ? (float) $transcript->average_score : null);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Keterangan Lulus (SKL) - {{ $student->name }}</title>
    <style>
        {!! $setting->pageCss('portrait') !!}
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 10pt;
            color: #000;
            background: #fff;
            margin: 0;
            padding: 0;
            line-height: 1.35;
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
    @include('rapor_kurnas.print.partials.print_toolbar', ['documentLabel' => 'Surat Keterangan Lulus (SKL)'])

    <div class="page">
        <!-- 1. KOP SEKOLAH RESMI (Logo Pemda Kiri + Sekolah Tengah + Logo Sekolah Kanan) -->
        @include('rapor_kurnas.print.partials.kop_sekolah', [
            'setting' => $setting,
            'identity' => $identity,
            'school' => $school,
            'kopWidthPct' => $setting->skl_kop_percentage ?? 100,
        ])

        <!-- 2 & 3. JUDUL & NOMOR SURAT -->
        <div style="text-align: center; margin: 10px 0 12px 0;">
            <div style="font-size: 13pt; font-weight: 800; text-decoration: underline; letter-spacing: 0.4px;">
                SURAT KETERANGAN LULUS
            </div>
            <div style="font-size: 10pt; font-style: italic; margin-top: 2px;">
                Nomor : {{ $sklNumber }}
            </div>
        </div>

        <!-- 4. TEKS PEMBUKA -->
        <p style="margin: 0 0 8px 0; text-align: justify;">
            {{ $openingText }}
        </p>

        <!-- 5 s.d. 12. DELAPAN BUTIR IDENTITAS PESERTA DIDIK -->
        <table style="width: 100%; border-collapse: collapse; border: none; font-size: 10pt; margin: 0 0 8px 18px;">
            <tr>
                <td style="width: 31%; border: none; padding: 1.5px 4px;">Nama Peserta Didik</td>
                <td style="width: 3%; border: none; padding: 1.5px 4px;">:</td>
                <td style="border: none; padding: 1.5px 4px; font-weight: 700;">{{ $setting->formatStudentName($student->name) }}</td>
            </tr>
            <tr>
                <td style="border: none; padding: 1.5px 4px;">Tempat dan Tanggal Lahir</td>
                <td style="border: none; padding: 1.5px 4px;">:</td>
                <td style="border: none; padding: 1.5px 4px;">
                    {{ $student->birth_place ?? '-' }}, {{ $student->birth_date ? \Carbon\Carbon::parse($student->birth_date)->translatedFormat('d F Y') : '-' }}
                </td>
            </tr>
            <tr>
                <td style="border: none; padding: 1.5px 4px;">Jenis Kelamin</td>
                <td style="border: none; padding: 1.5px 4px;">:</td>
                <td style="border: none; padding: 1.5px 4px;">
                    {{ in_array(strtoupper((string) $student->gender), ['L', 'LAKI-LAKI'], true) ? 'Laki-laki' : 'Perempuan' }}
                </td>
            </tr>
            <tr>
                <td style="border: none; padding: 1.5px 4px;">NIS</td>
                <td style="border: none; padding: 1.5px 4px;">:</td>
                <td style="border: none; padding: 1.5px 4px;">{{ $student->nis ?? '-' }}</td>
            </tr>
            <tr>
                <td style="border: none; padding: 1.5px 4px;">NISN</td>
                <td style="border: none; padding: 1.5px 4px;">:</td>
                <td style="border: none; padding: 1.5px 4px;">{{ $student->nisn ?? '-' }}</td>
            </tr>
            <tr>
                <td style="border: none; padding: 1.5px 4px;">Agama</td>
                <td style="border: none; padding: 1.5px 4px;">:</td>
                <td style="border: none; padding: 1.5px 4px;">{{ $student->religion ?? 'Islam' }}</td>
            </tr>
            <tr>
                <td style="border: none; padding: 1.5px 4px;">Nama Orang Tua</td>
                <td style="border: none; padding: 1.5px 4px;">:</td>
                <td style="border: none; padding: 1.5px 4px;">{{ $parentName }}</td>
            </tr>
            <tr>
                <td style="border: none; padding: 1.5px 4px; vertical-align: top;">Alamat Peserta Didik</td>
                <td style="border: none; padding: 1.5px 4px; vertical-align: top;">:</td>
                <td style="border: none; padding: 1.5px 4px;">{{ $student->address ?? '-' }}</td>
            </tr>
        </table>

        <!-- 13, 14, 15. STATUS KELULUSAN -->
        <p style="margin: 6px 0;">Yang bersangkutan dinyatakan:</p>
        <div style="text-align: center; margin: 6px 0 8px 0;">
            <span style="display: inline-block; font-size: 13pt; font-weight: 800; letter-spacing: 1px; border: 1.5px solid #000; padding: 4px 28px;">
                {{ strtoupper($transcript?->status_graduation ?? 'LULUS') }}
            </span>
        </div>
        <p style="margin: 0 0 8px 0;">
            dari satuan pendidikan SMA pada Tahun Pelajaran {{ $setting->academicYear->name ?? '2025/2026' }} dengan daftar nilai sebagai berikut:
        </p>

        <!-- 16. TABEL DAFTAR NILAI SKL (No | Mata Pelajaran | Nilai US) -->
        <table style="width: 100%; border-collapse: collapse; font-size: 9pt; margin-bottom: 10px;">
            <thead>
                <tr style="background-color: #f1f5f9;">
                    <th style="width: 36px; border: 1px solid #000; padding: 5px 4px; text-align: center;">No</th>
                    <th style="border: 1px solid #000; padding: 5px 8px; text-align: left;">Mata Pelajaran</th>
                    @if($showCurriculumCol)
                        <th style="width: 110px; border: 1px solid #000; padding: 5px 6px; text-align: center;">Kurikulum</th>
                    @endif
                    <th style="width: 100px; border: 1px solid #000; padding: 5px 6px; text-align: center;">{{ $scoreColTitle }}</th>
                </tr>
            </thead>
            <tbody>
                @php $no = 1; @endphp
                @forelse($groupedSubjects as $groupType => $groups)
                    <tr>
                        <td colspan="{{ $showCurriculumCol ? 4 : 3 }}" style="border: 1px solid #000; padding: 4px 8px; font-weight: 700; background-color: #f8fafc;">
                            {{ $setting->subjectGroupName((string) $groupType) }}
                        </td>
                    </tr>
                    @foreach($groups as $sg)
                        @php
                            $entry = $scoresBySubject[$sg->subject_id] ?? [];
                            $val = $entry['exam_score'] ?? $entry['final_score'] ?? $entry['report_average'] ?? null;
                        @endphp
                        <tr>
                            <td style="border: 1px solid #000; padding: 4px; text-align: center;">{{ $no++ }}</td>
                            <td style="border: 1px solid #000; padding: 4px 8px;">{{ $sg->resolvedName() }}</td>
                            @if($showCurriculumCol)
                                <td style="border: 1px solid #000; padding: 4px 6px; text-align: center;">Kurikulum Merdeka</td>
                            @endif
                            <td style="border: 1px solid #000; padding: 4px 6px; text-align: center; font-weight: 700;">
                                {{ $val !== null ? number_format((float) $val, $scoreDecimals, ',', '.') : '-' }}
                            </td>
                        </tr>
                    @endforeach
                @empty
                    <tr>
                        <td colspan="{{ $showCurriculumCol ? 4 : 3 }}" style="border: 1px solid #000; padding: 8px; text-align: center;">
                            Belum ada daftar mata pelajaran transkrip.
                        </td>
                    </tr>
                @endforelse

                @if($showAvgRow)
                    <tr style="background-color: #f8fafc; font-weight: 700;">
                        <td colspan="{{ $showCurriculumCol ? 3 : 2 }}" style="border: 1px solid #000; padding: 5px 8px; text-align: center;">
                            Rata-Rata
                        </td>
                        <td style="border: 1px solid #000; padding: 5px 6px; text-align: center;">
                            {{ $computedAvg !== null ? number_format($computedAvg, $avgDecimals, ',', '.') : '-' }}
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>

        <!-- 17. TEKS PENUTUP -->
        <p style="margin: 0 0 12px 0; text-align: justify;">
            {{ $closingText }}
        </p>

        <!-- 18 s.d. 22. PAS FOTO 3x4 & TANDA TANGAN KEPALA SEKOLAH -->
        <table style="width: 100%; border-collapse: collapse; border: none; page-break-inside: avoid;">
            <tr>
                <td style="width: 50%; border: none; vertical-align: top; padding-left: 72px;">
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
