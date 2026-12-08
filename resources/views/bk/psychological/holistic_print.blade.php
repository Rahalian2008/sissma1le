<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Komprehensif Asesmen Terpadu 360° - {{ $student->name }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 8mm 12mm;
        }
        *, *::before, *::after {
            box-sizing: border-box;
        }
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 8.5pt;
            line-height: 1.25;
            color: #000;
            margin: 0;
            padding: 0;
        }
        .page-container {
            page-break-after: always;
            break-after: page;
            position: relative;
            padding: 3mm 5mm;
        }
        .page-container:last-child {
            page-break-after: auto;
            break-after: auto;
        }
        .header-kop, .header-kop-banner {
            margin-bottom: 10px !important;
            padding-bottom: 5px !important;
            width: 100% !important;
        }
        .header-kop-banner img {
            width: 100% !important;
            max-width: 100% !important;
            height: auto !important;
            max-height: 145px !important;
            min-height: 85px !important;
            object-fit: contain !important;
        }
        .header-kop img {
            width: 82px !important;
            height: 82px !important;
            max-height: 84px !important;
            object-fit: contain !important;
        }
        .title {
            text-align: center;
            margin-bottom: 6px;
        }
        .title h4 {
            margin: 0;
            font-size: 11pt;
            font-weight: bold;
            text-decoration: underline;
            text-transform: uppercase;
        }
        .title p {
            margin: 1.5px 0;
            font-size: 8.5pt;
            font-weight: bold;
            letter-spacing: 0.5px;
        }
        .title .subtitle {
            font-size: 7.5pt;
            font-style: italic;
            color: #333;
        }
        table.meta {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
        }
        table.meta td {
            padding: 1.5px 3px;
            vertical-align: top;
            font-size: 8.5pt;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin: 3px 0 4px 0;
            page-break-inside: avoid;
        }
        table.data-table th, table.data-table td {
            border: 1px solid #333;
            padding: 3.5px 5px;
            font-size: 8pt;
            vertical-align: top;
        }
        table.data-table th {
            background-color: #f2f2f2;
            text-align: center;
            font-weight: bold;
        }
        .section-box {
            border: 1px solid #333;
            padding: 5px 7px;
            margin-bottom: 5px;
            border-radius: 3px;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .section-box h5 {
            margin: 0 0 3px 0;
            font-size: 8.5pt;
            font-weight: bold;
            text-transform: uppercase;
            border-bottom: 1px solid #999;
            padding-bottom: 1.5px;
        }
        .priority-badge {
            display: inline-block;
            padding: 1.5px 7px;
            border: 1px solid #000;
            font-weight: bold;
            font-size: 8pt;
            text-transform: uppercase;
            margin-bottom: 2px;
            background-color: #e6f4ea;
        }
        .signature-table {
            width: 100%;
            margin-top: 10px;
            border-collapse: collapse;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .signature-table td {
            width: 33.3%;
            text-align: center;
            vertical-align: top;
            font-size: 8.5pt;
        }
        .page-break {
            page-break-before: always;
            break-before: page;
        }
        .badge-dim {
            display: inline-block;
            padding: 1px 4px;
            font-weight: bold;
            font-size: 7.5pt;
            border: 1px solid #777;
            border-radius: 3px;
            background: #fafafa;
        }
        .score-pill {
            font-weight: bold;
            font-size: 8.5pt;
            color: #047857;
        }
        .sub-score {
            font-size: 7.5pt;
            color: #333;
            line-height: 1.25;
            margin-top: 1.5px;
        }
        @media print {
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 8px; text-align: right;">
        <button onclick="window.print()" style="padding: 6px 15px; background: #059669; color: #fff; border: none; border-radius: 6px; font-weight: bold; cursor: pointer; font-size: 10pt; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
            🖨️ Cetak Dokumen Resmi Terpadu (Print A4)
        </button>
    </div>

    @php
        $priority = $report['prioritas_keputusan'] ?? [
            'level' => 'PRIORITAS_2',
            'label' => 'EVALUASI PROFIL TERPADU',
            'deskripsi' => 'Laporan disusun hanya dari instrumen psikotes dan data sekolah yang telah terekam secara nyata.',
            'alasan' => 'Memastikan keakuratan psikometrik tanpa estimasi fiktif.'
        ];

        $vakDom = $vak?->dominant_dimension;
        $vakSec = $vak?->secondary_dimension;
        $vakPct = $vakDom ? (float) (($vak->dimension_scores['percentages'] ?? [])[$vakDom] ?? 0) : null;
        $vakRaw = $vak?->dimension_scores['raw'] ?? [];
        $vakPcts = $vak?->dimension_scores['percentages'] ?? [];

        $riasecDom = $riasec?->dominant_dimension;
        $riasecCode = $riasec?->holland_code;
        $riasecPct = $riasecDom ? (float) (($riasec->dimension_scores['percentages'] ?? [])[$riasecDom] ?? 0) : null;
        $riasecRaw = $riasec?->dimension_scores['raw'] ?? [];
        $riasecPcts = $riasec?->dimension_scores['percentages'] ?? [];

        $gardnerDom = $gardner?->dominant_dimension;
        $gardnerPct = $gardnerDom ? (float) (($gardner->dimension_scores['percentages'] ?? [])[$gardnerDom] ?? 0) : null;
        $gardnerPcts = $gardner?->dimension_scores['percentages'] ?? [];

        $normCategory = static function (?float $pct): string {
            if ($pct === null) {
                return 'Belum Tes';
            }
            return match (true) {
                $pct >= 80 => 'Sangat Tinggi',
                $pct >= 65 => 'Tinggi',
                $pct >= 50 => 'Sedang',
                default => 'Perlu Stimulasi',
            };
        };

        $schoolRecord = $report['rekam_jejak_sekolah'] ?? [
            'attendance_rate' => null,
            'attendance_total' => 0,
            'violation_points' => 0,
            'achievement_points' => 0,
            'kategori' => 'Belum Tercatat',
            'top_subjects' => [],
            'extracurriculars' => [],
            'keterangan' => 'Disinkronkan otomatis dari database presensi, rapor, prestasi, dan tata tertib SIS-SMA1LE.'
        ];
        $attDisplay = $schoolRecord['attendance_rate'] !== null ? $schoolRecord['attendance_rate'].'%' : 'Belum Tercatat';

        $growth = $report['kekuatan_dan_area_pengembangan'] ?? [];
        $pendidikan = $report['rekomendasi_pendidikan'] ?? [];
        $ptKarir = $report['rekomendasi_perguruan_tinggi_dan_karir'] ?? [];
        $rtl = $report['rencana_tindak_lanjut'] ?? [];
        $stakeholders = $report['rekomendasi_pihak_sekolah'] ?? [];

        $latestTestDate = collect([$gardner?->taken_at, $riasec?->taken_at, $vak?->taken_at])->filter()->sortDesc()->first();
        $completedTestsCount = ($vak ? 1 : 0) + ($riasec ? 1 : 0) + ($gardner ? 1 : 0);

        $headmasterName = data_get($headmaster, 'name', 'Pian Sopian, S.Pd., M.M.Pd');
        $headmasterNip = data_get($headmaster, 'nip', '198009132008011005');
        $counselorName = data_get($counselor, 'name', 'Ida Marttin Maolidah SE, SP.,M.Pd.');
        $counselorNip = data_get($counselor, 'nip', '197803102008012006');
    @endphp

    <!-- ========================================== -->
    <!-- HALAMAN 1: MATRIKS & PROFIL SINTESIS 360° -->
    <!-- ========================================== -->
    <div class="page-container">
        <!-- Kop Surat Resmi Halaman 1 -->
        <x-print-kop :school="$school" />

        <!-- Judul Dokumen -->
        <div class="title">
            <h4>LAPORAN KOMPREHENSIF ASESMEN PSIKOLOGIS &amp; PEMINATAN TERPADU</h4>
            <p>UNIT LAYANAN BIMBINGAN DAN KONSELING (POP-BK) BERBASIS AI GROUNDED</p>
            <div class="subtitle">Sintesis Terpadu Tri-Dimensi: Gaya Belajar (VAK) &bull; Minat Karier (Holland RIASEC) &bull; Kecerdasan Majemuk (Howard Gardner)</div>
        </div>

        <!-- Identitas Siswa -->
        <table class="meta">
            <tr>
                <td style="width: 20%;">Nama Peserta Didik</td>
                <td style="width: 2%;">:</td>
                <td style="width: 44%; font-weight: bold;">{{ $student->name }}</td>
                <td style="width: 16%;">Kelas / Fase</td>
                <td style="width: 2%;">:</td>
                <td style="width: 16%; font-weight: bold;">{{ $student->schoolClass?->name ?? '-' }}</td>
            </tr>
            <tr>
                <td>Nomor Induk Siswa</td>
                <td>:</td>
                <td>{{ $student->nisn ?? '-' }} (NIS: {{ $student->nis ?? '-' }})</td>
                <td>Status Asesmen</td>
                <td>:</td>
                <td>{{ $completedTestsCount }}/3 Instrumen</td>
            </tr>
            <tr>
                <td>Jenis Kelamin</td>
                <td>:</td>
                <td>{{ ($student->gender ?? '-') === 'P' ? 'Perempuan' : (($student->gender ?? '-') === 'L' ? 'Laki-laki' : '-') }}</td>
                <td>Tgl Asesmen</td>
                <td>:</td>
                <td>{{ $latestTestDate ? $latestTestDate->format('d/m/Y') : '-' }}</td>
            </tr>
            <tr>
                <td>Status Prioritas BK</td>
                <td>:</td>
                <td colspan="4">
                    <span class="priority-badge">{{ $priority['level'] ?? 'PRIORITAS_2' }}: {{ $priority['label'] ?? '-' }}</span>
                    <span style="font-size: 7.5pt; font-style: italic;"> &mdash; {{ $priority['deskripsi'] ?? '' }}</span>
                </td>
            </tr>
        </table>

        <!-- Ringkasan Eksekutif Terpadu -->
        <div class="section-box">
            <h5>I. Ringkasan Eksekutif &amp; Benang Merah Profil Siswa</h5>
            <p style="margin: 0; font-size: 8pt; text-align: justify; line-height: 1.35; white-space: pre-line;">{{ $report['ringkasan_eksekutif'] ?? 'Data sintesis evaluasi psikometrik belum tersedia.' }}</p>
        </div>

        <!-- Tabel Matriks Pengukuran Tri-Dimensi (Murni Data Aktual dari Database) -->
        <div class="section-box">
            <h5>II. Matriks Integrasi Hasil Pengukuran Tri-Dimensi (Gaya Belajar &bull; Minat Karier &bull; Kecerdasan Majemuk)</h5>
            <p style="margin: 0 0 3px 0; font-size: 7.5pt; color: #444; font-style: italic;">
                * Tabel berikut menyajikan data empiris murni dari hasil jawaban siswa di database. Instrumen yang belum diisi ditampilkan apa adanya.
            </p>
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 18%;">Pilar Asesmen</th>
                        <th style="width: 31%;">Hasil Dominan &amp; Rincian Skor Aktual</th>
                        <th style="width: 13%;">Kategori Norma</th>
                        <th style="width: 38%;">Makna Fungsional &amp; Strategi Tepat</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <strong>1. Gaya Belajar</strong><br>
                            <span style="font-size: 7pt; color: #555;">(Modalitas VAK)</span>
                        </td>
                        <td>
                            @if($vak)
                                <span class="badge-dim">{{ $vakSec ? 'Sekunder: '.$vakSec : 'Profil Utama' }}</span>
                                <strong>{{ $vakDom }}</strong>
                                <div class="sub-score">
                                    @foreach($vakPcts as $dimKey => $dimPctVal)
                                        &bull; {{ ucfirst(strtolower((string) $dimKey)) }}: {{ $dimPctVal }}% ({{ $vakRaw[$dimKey] ?? 0 }} pts)@if(!$loop->last)<br>@endif
                                    @endforeach
                                </div>
                            @else
                                <span class="badge-dim">Belum Dilaksanakan</span>
                                <div class="sub-score">Belum ada jawaban tes Gaya Belajar VAK untuk siswa ini.</div>
                            @endif
                        </td>
                        <td style="text-align: center;">
                            <span class="score-pill">{{ $vakPct !== null ? $vakPct.'%' : '-' }}</span><br>
                            <span style="font-size: 7.5pt; color: {{ $vakPct !== null ? '#047857' : '#64748b' }}; font-weight: bold;">{{ $normCategory($vakPct) }}</span>
                        </td>
                        <td>
                            {{ $pendidikan['strategi_belajar_efektif'] ?? ($vak ? 'Optimalkan cara belajar sesuai modalitas dominan hasil asesmen.' : 'Menunggu pengisian tes VAK agar gaya serap belajar terpetakan akurat.') }}
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <strong>2. Minat Karier</strong><br>
                            <span style="font-size: 7pt; color: #555;">(Holland RIASEC)</span>
                        </td>
                        <td>
                            @if($riasec)
                                <span class="badge-dim">Kode: {{ $riasecCode ?: $riasecDom }}</span>
                                <strong>Dominan {{ $riasecDom }}</strong>
                                <div class="sub-score">
                                    @foreach(array_slice($riasecPcts, 0, 4, true) as $dimKey => $dimPctVal)
                                        &bull; {{ $dimKey }}: {{ $dimPctVal }}% ({{ $riasecRaw[$dimKey] ?? 0 }} pts)@if(!$loop->last) | @endif
                                    @endforeach
                                </div>
                            @else
                                <span class="badge-dim">Belum Dilaksanakan</span>
                                <div class="sub-score">Belum ada kode Holland RIASEC yang diukur untuk siswa ini.</div>
                            @endif
                        </td>
                        <td style="text-align: center;">
                            <span class="score-pill">{{ $riasecPct !== null ? $riasecPct.'%' : '-' }}</span><br>
                            <span style="font-size: 7.5pt; color: {{ $riasecPct !== null ? '#047857' : '#64748b' }}; font-weight: bold;">{{ $normCategory($riasecPct) }}</span>
                        </td>
                        <td>
                            {{ $report['profil_potensi']['pengembangan_karier'] ?? ($riasec ? 'Menunjukkan preferensi lingkungan kerja sesuai kode Holland.' : 'Menunggu pengisian tes RIASEC untuk memetakan minat karier.') }}
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <strong>3. Kecerdasan Majemuk</strong><br>
                            <span style="font-size: 7pt; color: #555;">(Howard Gardner)</span>
                        </td>
                        <td>
                            @if($gardner)
                                <span class="badge-dim">Dominan Utama</span>
                                <strong>{{ str_replace('_', ' ', (string) $gardnerDom) }}</strong>
                                <div class="sub-score">
                                    @foreach(array_slice($gardnerPcts, 0, 4, true) as $dimKey => $dimPctVal)
                                        &bull; {{ ucwords(strtolower(str_replace('_', ' ', (string) $dimKey))) }}: {{ $dimPctVal }}%@if(!$loop->last)<br>@endif
                                    @endforeach
                                </div>
                            @else
                                <span class="badge-dim">Belum Dilaksanakan</span>
                                <div class="sub-score">Belum ada jawaban tes Kecerdasan Majemuk Gardner.</div>
                            @endif
                        </td>
                        <td style="text-align: center;">
                            <span class="score-pill">{{ $gardnerPct !== null ? $gardnerPct.'%' : '-' }}</span><br>
                            <span style="font-size: 7.5pt; color: {{ $gardnerPct !== null ? '#047857' : '#64748b' }}; font-weight: bold;">{{ $normCategory($gardnerPct) }}</span>
                        </td>
                        <td>
                            {{ $report['profil_potensi']['potensi_bakat'] ?? ($gardner ? 'Alat kognitif dan bakat alami sesuai profil dominan.' : 'Menunggu pengisian tes Gardner untuk pemetaan 8 kecerdasan.') }}
                        </td>
                    </tr>
                </tbody>
            </table>

            <!-- Kotak Data Pendukung Verifikasi Perilaku Nyata di Sekolah -->
            <div style="margin-top: 3px; padding: 4px 7px; background-color: #f8fafc; border: 1px dashed #64748b; border-radius: 3px; font-size: 7.5pt;">
                <table style="width: 100%; border-collapse: collapse;">
                    <tr>
                        <td style="width: 74%; vertical-align: middle; padding: 0;">
                            <strong style="color: #0f172a; text-transform: uppercase;">📌 Data Pendukung Faktual Database Sekolah (Non-Psikotes)</strong><br>
                            <span style="font-size: 7pt; color: #475569; line-height: 1.25; display: block; margin-top: 1px;">
                                Disinkronkan dari database SIS-SMA1LE: Kehadiran <strong>{{ $attDisplay }}</strong> &bull; Pelanggaran: <strong>{{ $schoolRecord['violation_points'] ?? 0 }} Pts</strong> &bull; Prestasi: <strong>{{ $schoolRecord['achievement_points'] ?? 0 }} Pts</strong>.
                                @if(!empty($schoolRecord['top_subjects']))
                                    <br>Mapel Unggulan Tercatat: <strong>{{ collect($schoolRecord['top_subjects'])->take(3)->map(fn($s) => ($s['subject'] ?? '').' ('.($s['score'] ?? '-').')')->implode(', ') }}</strong>.
                                @endif
                                @if(!empty($schoolRecord['extracurriculars']))
                                    <br>Ekskul Terdaftar: <strong>{{ implode(', ', $schoolRecord['extracurriculars']) }}</strong>.
                                @endif
                            </span>
                        </td>
                        <td style="width: 26%; vertical-align: middle; text-align: right; padding: 0;">
                            <span style="display: inline-block; padding: 2.5px 7px; font-size: 7.5pt; font-weight: bold; color: #047857; background: #e6f4ea; border: 1px solid #059669; border-radius: 3px; text-align: center;">
                                Kehadiran: {{ $attDisplay }}<br>
                                <span style="font-size: 6.5pt; font-weight: normal; color: #065f46;">Status: {{ $schoolRecord['kategori'] }}</span>
                            </span>
                        </td>
                    </tr>
                </table>
            </div>
        </div>

        <div style="text-align: right; font-size: 7pt; color: #777; font-style: italic; margin-top: 2px;">
            Halaman 1 dari 2 &bull; Dokumen Resmi Unit Layanan Bimbingan &amp; Konseling SMAN 1 Lengkong (SIS-SMA1LE)
        </div>
    </div>

    <!-- ====================================================================================== -->
    <!-- HALAMAN 2: PETA POTENSI, REKOMENDASI PTN/KARIER, RENCANA TINDAK LANJUT, & TANDA TANGAN -->
    <!-- ====================================================================================== -->
    <div class="page-break"></div>

    <div class="page-container">
        <!-- Kop Surat Resmi Halaman 2 -->
        <x-print-kop :school="$school" />

        <div class="title">
            <h4>REKOMENDASI PROGRAM STUDI PERGURUAN TINGGI, KARIER, &amp; RENCANA TINDAK LANJUT</h4>
            <p>SINTESIS LANJUTAN BIMBINGAN KONSELING - {{ $student->name }} ({{ $student->schoolClass?->name ?? '-' }})</p>
            <div class="subtitle">Panduan Terintegrasi Kurikulum Nasional (Fase E/F) &amp; Seleksi Perguruan Tinggi (SNBP / SNBT / Vokasi)</div>
        </div>

        <!-- Peta Kekuatan & Area Pertumbuhan -->
        <div class="section-box">
            <h5>III. Profil Potensi, Karakteristik Belajar &amp; Peta Perkembangan Siswa</h5>
            <table style="width: 100%; border-collapse: collapse;">
                <tr>
                    <td style="width: 50%; vertical-align: top; padding-right: 6px;">
                        <strong style="font-size: 8pt; color: #065f46;">1. Kekuatan Terukur Siswa (Strength Zone):</strong>
                        <ul style="margin: 1.5px 0 4px 12px; padding: 0; font-size: 7.5pt; line-height: 1.25;">
                            @foreach($growth['kekuatan_utama'] ?? ['Profil menunggu kelengkapan hasil asesmen.'] as $item)
                                <li>{{ $item }}</li>
                            @endforeach
                        </ul>
                        <strong style="font-size: 8pt; color: #1e3a8a;">2. Strategi &amp; Mapel Pendukung Disarankan:</strong>
                        <p style="margin: 1.5px 0 0 0; font-size: 7.5pt; line-height: 1.25;">
                            {{ $pendidikan['strategi_belajar_efektif'] ?? '-' }}<br>
                            <strong>Mapel Relevan:</strong> {{ implode(', ', $pendidikan['mata_pelajaran_relevan'] ?? ['-']) }}
                        </p>
                    </td>
                    <td style="width: 50%; vertical-align: top; padding-left: 6px; border-left: 1px solid #ccc;">
                        <strong style="font-size: 8pt; color: #b45309;">3. Area Penguatan &amp; Fokus Pembinaan (Growth Zone):</strong>
                        <ul style="margin: 1.5px 0 4px 12px; padding: 0; font-size: 7.5pt; line-height: 1.25;">
                            @foreach($growth['area_pengembangan'] ?? ['Penguatan manajemen waktu belajar.'] as $item)
                                <li>{{ $item }}</li>
                            @endforeach
                        </ul>
                        <strong style="font-size: 8pt; color: #4338ca;">4. Rekomendasi Ekstrakurikuler &amp; Pengembangan:</strong>
                        <ul style="margin: 1.5px 0 0 12px; padding: 0; font-size: 7.5pt; line-height: 1.25;">
                            <li><strong>Ekstrakurikuler:</strong> {{ implode(', ', $pendidikan['ekstrakurikuler_relevan'] ?? ['-']) }}</li>
                            <li><strong>Program Kompetensi:</strong> {{ $pendidikan['program_kompetensi'] ?? '-' }}</li>
                        </ul>
                    </td>
                </tr>
            </table>
        </div>

        <!-- Rekomendasi PTN/PTS Detail -->
        <div class="section-box">
            <h5>IV. Rekomendasi Terpadu Program Studi Perguruan Tinggi &amp; Arah Karier</h5>
            <p style="margin: 0 0 3px 0; font-size: 7.5pt; color: #444;">
                Bidang Unggulan: <strong>{{ implode(' | ', $ptKarir['alternatif_bidang'] ?? ['-']) }}</strong> &bull;
                Opsi Jalur Alternatif: {{ $ptKarir['opsi_alternatif'] ?? 'Jalur SNBT/Vokasi terapan' }}
            </p>
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 30%;">Program Studi / Jurusan Kuliah</th>
                        <th style="width: 24%;">Rumpun Keilmuan / Fakultas</th>
                        <th style="width: 46%;">Alasan Kesesuaian Berbasis Profil Siswa</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($ptKarir['program_studi'] ?? [] as $idx => $ps)
                        <tr>
                            <td><strong>{{ $idx + 1 }}. {{ $ps['jurusan'] ?? ($ps['major'] ?? '-') }}</strong></td>
                            <td>{{ $ps['fakultas'] ?? ($ps['field'] ?? '-') }}</td>
                            <td>{{ $ps['alasan'] ?? ($ps['prospect'] ?? '-') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @if(!empty($ptKarir['profesi_rekomendasi']))
                <p style="margin: 2px 0 0 0; font-size: 7.5pt; color: #222;">
                    <strong>Prospek Profesi Terkait:</strong>
                    {{ collect($ptKarir['profesi_rekomendasi'])->map(fn($pr) => $pr['profesi'] ?? '-')->implode(' • ') }}
                </p>
            @endif
        </div>

        <!-- Rencana Tindak Lanjut (RTL) Komplit -->
        <div class="section-box">
            <h5>V. Rencana Tindak Lanjut (RTL) &amp; Panduan Operasional Kolaboratif</h5>
            <table style="width: 100%; border-collapse: collapse; margin-bottom: 4px;">
                <tr>
                    <td style="width: 33.3%; vertical-align: top; border: 1px solid #ddd; padding: 3px 5px; font-size: 7.5pt; background: #fafafa;">
                        <strong>Bulan Ke-1 (Jangka Pendek):</strong><br>
                        {{ $rtl['jangka_pendek_1_bulan'][0]['aktivitas'] ?? '-' }}<br>
                        <span style="font-size: 7pt; color: #555;">PIC: {{ $rtl['jangka_pendek_1_bulan'][0]['pic'] ?? 'Guru BK' }}</span>
                    </td>
                    <td style="width: 33.3%; vertical-align: top; border: 1px solid #ddd; padding: 3px 5px; font-size: 7.5pt; background: #fafafa;">
                        <strong>Bulan Ke-3 (Jangka Menengah):</strong><br>
                        {{ $rtl['jangka_menengah_3_bulan'][0]['aktivitas'] ?? '-' }}<br>
                        <span style="font-size: 7pt; color: #555;">PIC: {{ $rtl['jangka_menengah_3_bulan'][0]['pic'] ?? 'Wali Kelas & Guru BK' }}</span>
                    </td>
                    <td style="width: 33.3%; vertical-align: top; border: 1px solid #ddd; padding: 3px 5px; font-size: 7.5pt; background: #fafafa;">
                        <strong>Bulan Ke-6 (Jangka Panjang):</strong><br>
                        {{ $rtl['jangka_panjang_6_bulan'][0]['aktivitas'] ?? '-' }}<br>
                        <span style="font-size: 7pt; color: #555;">PIC: {{ $rtl['jangka_panjang_6_bulan'][0]['pic'] ?? 'Sekolah & Orang Tua' }}</span>
                    </td>
                </tr>
            </table>

            <table style="width: 100%; border-collapse: collapse; font-size: 7.5pt; line-height: 1.25;">
                <tr>
                    <td style="width: 50%; vertical-align: top; padding-right: 5px;">
                        <strong>🏡 Panduan Pendampingan Orang Tua:</strong>
                        <p style="margin: 1.5px 0 0 0;">{{ $stakeholders['orang_tua'] ?? '-' }}</p>
                    </td>
                    <td style="width: 50%; vertical-align: top; padding-left: 5px; border-left: 1px solid #ddd;">
                        <strong>🏫 Rekomendasi Pendidik di Sekolah:</strong>
                        <ul style="margin: 1.5px 0 0 12px; padding: 0;">
                            <li><strong>Guru Mapel:</strong> {{ $stakeholders['guru_mata_pelajaran'] ?? '-' }}</li>
                            <li><strong>Wali Kelas:</strong> {{ $stakeholders['wali_kelas'] ?? '-' }}</li>
                            <li><strong>Koordinator BK:</strong> {{ $stakeholders['guru_bk'] ?? '-' }}</li>
                        </ul>
                    </td>
                </tr>
            </table>
        </div>

        <!-- Kesimpulan Akhir -->
        <div class="section-box" style="background: #fdfdfd; margin-bottom: 5px;">
            <h5>VI. Kesimpulan Akhir Konselor Pendidikan</h5>
            <p style="margin: 0; font-size: 8pt; text-align: justify; line-height: 1.3;">
                {{ is_array($report['kesimpulan_akhir'] ?? null) ? ($report['kesimpulan_akhir']['gambaran_umum'] ?? '-') : ($report['kesimpulan_akhir'] ?? '-') }}
            </p>
        </div>

        <!-- Tanda Tangan 3 Pihak Resmi (Kepsek di Tengah, Koordinator BK di Kanan) -->
        <table class="signature-table">
            <tr>
                <td style="width: 32%;">
                    Mengetahui,<br>
                    Orang Tua / Wali Murid
                    <br><br><br><br>
                    ( .................................................. )
                </td>
                <td style="width: 36%;">
                    Menyetujui,<br>
                    Kepala SMA Negeri 1 Lengkong
                    <br><br><br><br>
                    <strong>{{ $headmasterName }}</strong><br>
                    NIP. {{ $headmasterNip }}
                </td>
                <td style="width: 32%;">
                    Lengkong, {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}<br>
                    Koordinator BK,
                    <br><br><br><br>
                    <strong>{{ $counselorName }}</strong><br>
                    NIP. {{ $counselorNip }}
                </td>
            </tr>
        </table>

        <div style="margin-top: 8px; text-align: center; font-size: 7pt; color: #666; border-top: 1px dashed #ccc; padding-top: 2px;">
            Halaman 2 dari 2 &bull; Dokumen resmi diterbitkan oleh Sistem Informasi Akademik SMAN 1 Lengkong (SIS-SMA1LE) berbasis {{ $provider }}.
        </div>
    </div>
</body>
</html>
