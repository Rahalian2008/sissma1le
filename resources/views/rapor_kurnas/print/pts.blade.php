<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Hasil Asesmen Tengah Semester (PTS/STS) - {{ $student->name }}</title>
    <style>
        {!! $setting->pageCss('portrait') !!}
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 10pt;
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
        .judul-rapor {
            text-align: center;
            font-weight: bold;
            font-size: 12pt;
            text-transform: uppercase;
            margin-bottom: 12px;
            letter-spacing: 0.5px;
            text-decoration: underline;
        }
        .identitas-table {
            width: 100%;
            margin-bottom: 12px;
            font-size: 9.5pt;
        }
        .identitas-table td {
            padding: 2px 4px;
            vertical-align: top;
        }
        .table-nilai {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            font-size: 9.5pt;
        }
        .table-nilai th, .table-nilai td {
            border: 1px solid #000;
            padding: 5px 6px;
            vertical-align: top;
        }
        .table-nilai th {
            background-color: #f2f2f2;
            text-align: center;
            font-weight: bold;
        }
        .table-absen {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            font-size: 9.5pt;
        }
        .table-absen th, .table-absen td {
            border: 1px solid #000;
            padding: 4px 6px;
        }
        .ttd-table {
            width: 100%;
            margin-top: 20px;
            font-size: 10pt;
        }
        .ttd-table td {
            vertical-align: top;
            text-align: center;
            padding: 0 10px;
        }
        @media print {
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <div class="no-print" style="background: #1e293b; color: white; padding: 12px 20px; text-align: center; font-family: sans-serif; font-size: 12px; margin-bottom: 15px;">
        <button onclick="window.print()" style="background: #10b981; color: white; border: none; padding: 8px 18px; border-radius: 8px; font-weight: bold; cursor: pointer; font-size: 13px;">
            🖨️ Cetak Rapor Tengah Semester (PTS)
        </button>
        <span style="margin: 0 10px;">|</span>
        <span>Format Resmi Kurikulum Merdeka - e-Rapor SMA 2025</span>
    </div>

    <div class="page">
        <div class="judul-rapor" style="margin-top: 10px; margin-bottom: 15px;">
            LAPORAN HASIL ASESMEN TENGAH SEMESTER (PTS/STS)
        </div>

        <!-- Identitas Siswa -->
        <table class="identitas-table">
            <tr>
                <td style="width: 18%;">Nama Peserta Didik</td>
                <td style="width: 2%;">:</td>
                <td style="width: 45%;"><strong>{{ $student->name }}</strong></td>
                <td style="width: 15%;">Kelas / Fase</td>
                <td style="width: 2%;">:</td>
                <td style="width: 18%;">{{ $schoolClass ? $schoolClass->name : '-' }} (Fase {{ ($schoolClass->grade ?? 'X') == 'X' ? 'E' : 'F' }})</td>
            </tr>
            <tr>
                <td>NISN / NIS</td>
                <td>:</td>
                <td>{{ $student->nisn ?: '-' }} / {{ $student->nis ?: '-' }}</td>
                <td>Semester</td>
                <td>:</td>
                <td>{{ $setting->semester == '2' ? '2 (Genap)' : '1 (Ganjil)' }}</td>
            </tr>
            <tr>
                <td>Satuan Pendidikan</td>
                <td>:</td>
                <td>{{ $identity->name }}</td>
                <td>Tahun Ajaran</td>
                <td>:</td>
                <td>{{ $setting->academicYear?->name ?: '2025/2026' }}</td>
            </tr>
        </table>

        <!-- Tabel Nilai Tengah Semester -->
        <table class="table-nilai">
            <thead>
                <tr>
                    <th style="width: 5%;">No</th>
                    <th style="width: 32%;">Mata Pelajaran</th>
                    <th style="width: 15%;">Nilai PTS/STS</th>
                    <th style="width: 48%;">Capaian Kompetensi Tengah Semester</th>
                </tr>
            </thead>
            <tbody>
                @forelse($scores as $idx => $sc)
                    <tr>
                        <td style="text-align: center;">{{ $idx + 1 }}</td>
                        <td><strong>{{ $sc->courseClass?->subject?->name ?: '-' }}</strong></td>
                        <td style="text-align: center; font-weight: bold; font-size: 11pt;">
                            {{ $sc->mid_term_score !== null ? number_format($sc->mid_term_score, 0) : ($sc->score ? number_format($sc->score, 0) : '-') }}
                        </td>
                        <td style="font-size: 8.5pt; text-align: justify;">
                            {{ $sc->mid_term_description ?: ($sc->optimal_description ?: 'Menunjukkan penguasaan materi yang baik pada asesmen tengah semester.') }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" style="text-align: center; padding: 12px; color: #666;">
                            Nilai Tengah Semester belum diinput untuk siswa ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <!-- Ketidakhadiran Tengah Semester & Catatan Walas -->
        <table style="width: 100%; margin-top: 10px;">
            <tr>
                <td style="width: 45%; vertical-align: top;">
                    <div style="font-weight: bold; font-size: 9.5pt; margin-bottom: 4px;">Ketidakhadiran (Absensi) :</div>
                    <table class="table-absen">
                        <tr>
                            <td style="width: 65%;">Sakit (S)</td>
                            <td style="text-align: center; font-weight: bold;">{{ $homeroom ? $homeroom->sick : 0 }} hari</td>
                        </tr>
                        <tr>
                            <td>Izin (I)</td>
                            <td style="text-align: center; font-weight: bold;">{{ $homeroom ? $homeroom->permission : 0 }} hari</td>
                        </tr>
                        <tr>
                            <td>Tanpa Keterangan (A)</td>
                            <td style="text-align: center; font-weight: bold;">{{ $homeroom ? $homeroom->absent : 0 }} hari</td>
                        </tr>
                    </table>
                </td>
                <td style="width: 5%;"></td>
                <td style="width: 50%; vertical-align: top;">
                    <div style="font-weight: bold; font-size: 9.5pt; margin-bottom: 4px;">Catatan Wali Kelas :</div>
                    <div style="border: 1px solid #000; padding: 8px; font-size: 8.5pt; min-height: 65px; line-height: 1.4; text-align: justify;">
                        {{ $homeroom && $homeroom->note ? $homeroom->note : 'Tingkatkan motivasi belajar dan keaktifan diskusi di kelas menjelang akhir semester.' }}
                    </div>
                </td>
            </tr>
        </table>

        <!-- Tanda Tangan -->
        <table class="ttd-table">
            <tr>
                <td style="width: 33%;">
                    Mengetahui,<br>Orang Tua / Wali Siswa
                    <br><br><br><br><br>
                    ...................................................
                </td>
                <td style="width: 33%;"></td>
                <td style="width: 33%;">
                    {{ $setting->report_place ?: 'Lengkong' }}, {{ $setting->mid_term_report_date ? $setting->mid_term_report_date->translatedFormat('d F Y') : ($setting->report_date ? $setting->report_date->translatedFormat('d F Y') : date('d F Y')) }}<br>
                    Wali Kelas,
                    <br><br><br><br><br>
                    <strong>{{ $schoolClass?->homeroomTeacher?->formatted_name ?: ($schoolClass?->teacher?->name ?: '...................................................') }}</strong><br>
                    {{ $setting->nip_label ?: 'NIP.' }} {{ $schoolClass?->homeroomTeacher?->nip ?: ($schoolClass?->teacher?->nip ?: '-') }}
                </td>
            </tr>
            <tr>
                <td colspan="3" style="text-align: center; padding-top: 15px;">
                    Mengetahui,<br>{{ $setting->headmaster_label ?: 'Kepala Sekolah' }}
                    <br><br><br><br><br>
                    <strong><u>{{ $identity->headmaster_name ?: $setting->headmaster_name }}</u></strong><br>
                    {{ $setting->nip_label ?: 'NIP.' }} {{ $identity->headmaster_nip ?: $setting->headmaster_nip }}
                </td>
            </tr>
        </table>
    </div>

    <script>
        document.addEventListener('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && (e.key === 'p' || e.key === 'P')) {
                e.preventDefault();
                window.print();
            }
        });
    </script>
</body>
</html>
