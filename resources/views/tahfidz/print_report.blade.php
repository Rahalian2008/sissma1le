<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekapitulasi Setoran Tahfidz Al-Qur'an - {{ $selectedClass?->name ?? 'Semua Kelas' }} [{{ strtoupper(request('paper', 'a4')) }}]</title>
    @php
        $isF4 = strtolower(request('paper', 'a4')) === 'f4';
        $isLandscape = ($orientation ?? 'landscape') === 'landscape';
        $actualKopPath = $kopImageUrl ?? (!empty($school['kop_image']) ? $school['kop_image'] : (!empty($school['school_kop']) ? $school['school_kop'] : (!empty($school['kop_surat_image']) ? $school['kop_surat_image'] : \App\Models\SchoolSetting::get('school_kop', \App\Models\SchoolSetting::get('kop_surat_image', \App\Models\SchoolSetting::get('kop_image'))))));
        $actualKopUrl = $actualKopPath ? (str_starts_with($actualKopPath, 'http') ? $actualKopPath : asset('storage/'.$actualKopPath)) : null;
        $headmasterName = $headmasterName ?? (\App\Models\SchoolSetting::get('headmaster_name') ?? ($school['headmaster_name'] ?? 'Pian Sopian, S.Pd., M.M.Pd'));
        $headmasterNip = $headmasterNip ?? (\App\Models\SchoolSetting::get('headmaster_nip') ?? ($school['headmaster_nip'] ?? '198009132008011005'));
        $recapRows = $recapBundle['rows'] ?? [];
        $recapSummary = $recapBundle['summary'] ?? [];
        $targetGradeLabel = match ($targetGrade ?? 'auto') {
            'all' => 'Seluruh Juz 30 (37 Surat / 564 Ayat)',
            'X' => 'Target Kelas X (25 Surat / 213 Ayat)',
            'XI' => 'Target Kelas XI (7 Surat / 175 Ayat)',
            'XII' => 'Target Kelas XII (5 Surat / 176 Ayat)',
            default => 'Sesuai Tingkat Kelas Siswa (X: 213, XI: 175, XII: 176 Ayat)',
        };
    @endphp
    <style>
        @page {
            size: {{ $isF4 ? '215mm 330mm' : 'A4' }} {{ $isLandscape ? 'landscape' : 'portrait' }};
            margin: 1.0cm 1.2cm;
        }
        body {
            font-family: 'Times New Roman', Times, serif;
            color: #111;
            font-size: {{ $isLandscape ? '9pt' : '8.8pt' }};
            line-height: 1.3;
            background: #f1f5f9;
            margin: 0;
            padding: 0;
        }
        .no-print-bar {
            background: #0f172a;
            color: #fff;
            padding: 10px 16px;
            font-family: system-ui, -apple-system, sans-serif;
            font-size: 11.5px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 50;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            flex-wrap: wrap;
            gap: 10px;
        }
        .filter-inline-form {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }
        .filter-inline-form label {
            display: flex;
            flex-direction: column;
            gap: 2px;
            font-size: 10px;
            color: #94a3b8;
            font-weight: 700;
            text-transform: uppercase;
        }
        .filter-inline-form input,
        .filter-inline-form select {
            background: #1e293b;
            color: #f8fafc;
            border: 1px solid #334155;
            border-radius: 6px;
            padding: 5px 8px;
            font-size: 11px;
            font-weight: 600;
            outline: none;
        }
        .btn-apply {
            background: #4f46e5;
            color: #fff;
            border: none;
            padding: 6px 12px;
            border-radius: 6px;
            font-weight: 700;
            cursor: pointer;
            font-size: 11px;
            align-self: flex-end;
        }
        .btn-print {
            background: #10b981;
            color: #fff;
            border: none;
            padding: 7px 14px;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
            font-size: 11.5px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .btn-back {
            background: #475569;
            color: #fff;
            text-decoration: none;
            padding: 7px 12px;
            border-radius: 6px;
            font-size: 11.5px;
            font-weight: bold;
        }
        .doc-container {
            max-width: {{ $isLandscape ? ($isF4 ? '330mm' : '297mm') : ($isF4 ? '215mm' : '210mm') }};
            margin: 14px auto;
            background: #fff;
            padding: 16px 22px;
            box-shadow: 0 6px 24px rgba(15, 23, 42, 0.12);
        }
        .kop-header {
            text-align: center;
            border-bottom: 3px double #000;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .kop-header h3 {
            margin: 0;
            font-size: 13pt;
            font-weight: bold;
            text-transform: uppercase;
        }
        .kop-header p {
            margin: 2px 0 0 0;
            font-size: 9pt;
        }
        .title-block {
            text-align: center;
            margin-bottom: 10px;
        }
        .title-block h2 {
            margin: 0;
            font-size: 11.5pt;
            text-transform: uppercase;
            text-decoration: underline;
        }
        .meta-table {
            width: 100%;
            margin-bottom: 10px;
            font-size: 9pt;
        }
        .meta-table td {
            padding: 2px 4px;
            vertical-align: top;
        }
        .summary-box {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 12px;
            font-size: 8.8pt;
        }
        .summary-box div {
            border: 1px solid #475569;
            background: #f8fafc;
            padding: 4px 10px;
            border-radius: 4px;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.3pt;
            margin-bottom: 14px;
        }
        .data-table th, .data-table td {
            border: 1px solid #333;
            padding: 4px 6px;
            vertical-align: top;
        }
        .data-table th {
            background: #e2e8f0;
            text-align: center;
            font-weight: bold;
            vertical-align: middle;
        }
        .data-table tr { page-break-inside: avoid; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        .badge-count {
            display: inline-block;
            font-weight: bold;
            font-size: 7.8pt;
            margin-bottom: 2px;
        }
        .surah-list {
            font-size: 7.8pt;
            line-height: 1.3;
        }
        .signature-grid {
            width: 100%;
            margin-top: 22px;
            page-break-inside: avoid;
        }
        .signature-grid td {
            width: 50%;
            vertical-align: top;
            text-align: center;
            font-size: 9.5pt;
        }
        @media print {
            body { background: #fff; }
            .no-print-bar { display: none !important; }
            .doc-container {
                margin: 0;
                padding: 0;
                max-width: none;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>
    <div class="no-print-bar">
        <form method="GET" action="{{ route('tahfidz.print') }}" class="filter-inline-form">
            <label>
                Dari Tanggal
                <input type="date" name="start_date" value="{{ $startDate }}" required>
            </label>
            <label>
                Sampai Tanggal
                <input type="date" name="end_date" value="{{ $endDate }}" required>
            </label>
            <label>
                Kelas
                <select name="class_id">
                    @if(!($isWaliKelas ?? false))
                        <option value="">Semua Kelas</option>
                    @endif
                    @foreach($classes as $c)
                        <option value="{{ $c->id }}" {{ (string) $selectedClassId === (string) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                Target Surat/Ayat
                <select name="target_grade">
                    <option value="auto" {{ ($targetGrade ?? 'auto') === 'auto' ? 'selected' : '' }}>Sesuai Kelas Siswa</option>
                    <option value="X" {{ ($targetGrade ?? '') === 'X' ? 'selected' : '' }}>Kelas X (25 Surat / 213 Ay.)</option>
                    <option value="XI" {{ ($targetGrade ?? '') === 'XI' ? 'selected' : '' }}>Kelas XI (7 Surat / 175 Ay.)</option>
                    <option value="XII" {{ ($targetGrade ?? '') === 'XII' ? 'selected' : '' }}>Kelas XII (5 Surat / 176 Ay.)</option>
                    <option value="all" {{ ($targetGrade ?? '') === 'all' ? 'selected' : '' }}>Semua Juz 30 (37 Surat / 564 Ay.)</option>
                </select>
            </label>
            <label>
                Dasar Hitung
                <select name="recap_status">
                    <option value="lulus" {{ ($recapStatus ?? 'lulus') === 'lulus' ? 'selected' : '' }}>Hanya Lulus (Mutqin)</option>
                    <option value="all" {{ ($recapStatus ?? '') === 'all' ? 'selected' : '' }}>Semua Setoran</option>
                </select>
            </label>
            <label>
                Jenis Rekap
                <select name="mode">
                    <option value="recap" {{ ($printMode ?? 'recap') === 'recap' ? 'selected' : '' }}>Rekap Surat &amp; Ayat</option>
                    <option value="log" {{ ($printMode ?? '') === 'log' ? 'selected' : '' }}>Log Harian Setoran</option>
                </select>
            </label>
            <label>
                Kertas
                <select name="paper">
                    <option value="a4" {{ !$isF4 ? 'selected' : '' }}>A4</option>
                    <option value="f4" {{ $isF4 ? 'selected' : '' }}>F4 / Folio</option>
                </select>
            </label>
            <label>
                Orientasi
                <select name="orientation">
                    <option value="landscape" {{ $isLandscape ? 'selected' : '' }}>Landscape (Mendatar)</option>
                    <option value="portrait" {{ !$isLandscape ? 'selected' : '' }}>Portrait (Tegak)</option>
                </select>
            </label>
            <button type="submit" class="btn-apply">Tampilkan</button>
        </form>

        <div style="display: flex; align-items: center; gap: 8px;">
            <a href="{{ route('tahfidz.report', ['start_date' => $startDate, 'end_date' => $endDate, 'class_id' => $selectedClassId, 'target_grade' => $targetGrade, 'recap_status' => $recapStatus, 'mode' => $printMode]) }}" class="btn-back">← Kembali</a>
            <button onclick="window.print()" class="btn-print">🖨️ Cetak / Simpan PDF</button>
        </div>
    </div>

    <div class="doc-container">
        <!-- KOP Surat Resmi -->
        @if(!empty($actualKopUrl))
            <div style="text-align: center; margin-bottom: 10px; border-bottom: 3px double #000; padding-bottom: 6px;">
                <img src="{{ $actualKopUrl }}" alt="KOP Surat" style="max-width: 100%; max-height: 110px; object-fit: contain;">
            </div>
        @else
            <div class="kop-header">
                <p style="text-transform: uppercase; font-size: 10pt; margin: 0;">PEMERINTAH PROVINSI {{ $schoolProvince ?? ($school['school_province'] ?? 'JAWA BARAT') }}<br>DINAS PENDIDIKAN</p>
                <h3>{{ $schoolName ?? ($school['school_name'] ?? 'SMA NEGERI 1 LENGKONG') }}</h3>
                <p>{{ $schoolAddress ?? ($school['school_address'] ?? 'Jalan Raya Tegalega, Kecamatan Lengkong, Kabupaten Sukabumi, Jawa Barat') }} | Email: {{ $schoolEmail ?? ($school['school_email'] ?? 'sman1lengkong@gmail.com') }}</p>
            </div>
        @endif

        <div class="title-block">
            <h2>
                @if(($printMode ?? 'recap') === 'recap')
                    LAPORAN REKAPITULASI CAPAIAN SETORAN HAFALAN AL-QUR'AN (JUZ 30)
                @else
                    LAPORAN LOG HARIAN SETORAN HAFALAN AL-QUR'AN (JUZ 30)
                @endif
            </h2>
            <p style="margin: 2px 0 0 0; font-size: 9.2pt;">
                Periode Tanggal:
                <strong>{{ \Carbon\Carbon::parse($startDate)->locale('id')->translatedFormat('d F Y') }}</strong>
                s.d.
                <strong>{{ \Carbon\Carbon::parse($endDate)->locale('id')->translatedFormat('d F Y') }}</strong>
            </p>
        </div>

        <table class="meta-table">
            <tr>
                <td style="width: 15%;">Kelas</td>
                <td style="width: 2%;">:</td>
                <td style="width: 35%;" class="font-bold">{{ $selectedClass?->name ?? 'Semua Kelas' }}</td>
                <td style="width: 18%;">Target Kurikulum</td>
                <td style="width: 2%;">:</td>
                <td style="width: 28%;" class="font-bold">{{ $targetGradeLabel }}</td>
            </tr>
            <tr>
                <td>Wali Kelas</td>
                <td>:</td>
                <td>{{ $selectedClass?->homeroomTeacher?->name ?? '-' }}</td>
                <td>Dasar Penilaian</td>
                <td>:</td>
                <td>{{ ($recapStatus ?? 'lulus') === 'all' ? 'Semua Setoran (Lulus & Mengulang)' : 'Setoran Lulus (Mutqin)' }}</td>
            </tr>
        </table>

        @if(($printMode ?? 'recap') === 'recap')
            <!-- Ringkasan Rekap Per Siswa -->
            <div class="summary-box">
                <div>Jumlah Siswa: <strong>{{ number_format($recapSummary['total_students'] ?? 0) }}</strong></div>
                <div>Siswa Sudah Setor: <strong>{{ number_format($recapSummary['students_with_deposits'] ?? 0) }}</strong></div>
                <div>Siswa Tuntas Target: <strong>{{ number_format($recapSummary['students_completed'] ?? 0) }}</strong></div>
                <div>Total Ayat Sudah Setor: <strong style="color: #047857;">{{ number_format($recapSummary['sum_completed_ayat'] ?? 0) }} Ayat</strong></div>
                <div>Total Ayat Belum Setor: <strong style="color: #b45309;">{{ number_format($recapSummary['sum_pending_ayat'] ?? 0) }} Ayat</strong></div>
                <div>Seharusnya Total Ayat: <strong>{{ number_format($recapSummary['sum_target_ayat'] ?? 0) }} Ayat</strong></div>
            </div>

            <!-- Tabel Utama Rekapitulasi Per Siswa -->
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 3%;">No</th>
                        <th style="width: 17%;">Nama Siswa &amp; NISN</th>
                        <th style="width: 8%;">Kelas</th>
                        <th style="width: 27%;">Surat yang Sudah Disebutkan / Disetor</th>
                        <th style="width: 27%;">Surat yang Belum Disetor</th>
                        <th style="width: 6%;">Ayat Sudah Setor</th>
                        <th style="width: 6%;">Ayat Belum Setor</th>
                        <th style="width: 6%;">Total Target Ayat</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recapRows as $idx => $row)
                        <tr>
                            <td class="text-center">{{ $idx + 1 }}</td>
                            <td>
                                <div class="font-bold">{{ $row['student']->name }}</div>
                                <div style="font-size: 7.5pt; color: #475569;">NISN: {{ $row['student']->nisn ?: $row['student']->nis ?: '-' }}</div>
                            </td>
                            <td class="text-center">
                                <div>{{ $row['class_name'] }}</div>
                                <div style="font-size: 7pt; color: #64748b;">({{ $row['target_grade_label'] }})</div>
                            </td>
                            <td>
                                @if($row['deposited_surahs_count'] > 0)
                                    <span class="badge-count" style="color: #047857;">
                                        {{ $row['deposited_surahs_count'] }} Surat Disebutkan:
                                    </span>
                                    <div class="surah-list" style="color: #064e3b;">{{ $row['deposited_surahs_text'] }}</div>
                                @else
                                    <span style="color: #94a3b8; font-style: italic;">Belum ada setoran pada periode ini</span>
                                @endif
                            </td>
                            <td>
                                @if($row['pending_surahs_count'] > 0)
                                    <span class="badge-count" style="color: #b45309;">
                                        {{ $row['pending_surahs_count'] }} Surat Belum Tuntas:
                                    </span>
                                    <div class="surah-list" style="color: #78350f;">{{ $row['pending_surahs_text'] }}</div>
                                @else
                                    <span style="color: #047857; font-weight: bold;">✓ Tuntas Semua ({{ $row['total_surahs'] }} Surat)</span>
                                @endif
                            </td>
                            <td class="text-center font-bold" style="color: #047857;">
                                {{ number_format($row['completed_ayat']) }}
                            </td>
                            <td class="text-center font-bold" style="color: {{ $row['pending_ayat'] > 0 ? '#b45309' : '#047857' }};">
                                {{ number_format($row['pending_ayat']) }}
                            </td>
                            <td class="text-center font-bold">
                                <div>{{ number_format($row['target_ayat']) }}</div>
                                <div style="font-size: 7.2pt; color: #475569;">({{ $row['percentage'] }}%)</div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center" style="padding: 16px;">Tidak ada data siswa pada kelas / filter ini.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if(count($recapRows) > 0)
                <tfoot>
                    <tr style="background: #f1f5f9; font-weight: bold;">
                        <td colspan="5" class="text-right" style="padding: 6px 8px;">TOTAL KESELURUHAN ({{ count($recapRows) }} SISWA):</td>
                        <td class="text-center" style="color: #047857;">{{ number_format($recapSummary['sum_completed_ayat'] ?? 0) }}</td>
                        <td class="text-center" style="color: #b45309;">{{ number_format($recapSummary['sum_pending_ayat'] ?? 0) }}</td>
                        <td class="text-center">{{ number_format($recapSummary['sum_target_ayat'] ?? 0) }}</td>
                    </tr>
                </tfoot>
                @endif
            </table>
        @else
            <!-- Mode Log Harian Setoran -->
            <div class="summary-box">
                <div>Total Log Setoran: <strong>{{ $stats['total'] }}</strong></div>
                <div>Lulus (Mutqin): <strong>{{ $stats['lulus'] }}</strong></div>
                <div>Perlu Mengulang: <strong>{{ $stats['mengulang'] }}</strong></div>
                <div>Siswa Terdata: <strong>{{ $stats['students_count'] }}</strong></div>
            </div>

            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 4%;">No</th>
                        <th style="width: 11%;">Tgl Setor</th>
                        <th style="width: 11%;">NISN</th>
                        <th style="width: 20%;">Nama Siswa</th>
                        <th style="width: 9%;">Kelas</th>
                        <th style="width: 17%;">Surat &amp; Ayat</th>
                        <th style="width: 12%;">Penilaian (M/T/K)</th>
                        <th style="width: 7%;">Hasil</th>
                        <th style="width: 9%;">Penguji</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $idx => $r)
                        <tr>
                            <td class="text-center">{{ $idx + 1 }}</td>
                            <td class="text-center">{{ \Carbon\Carbon::parse($r->deposit_date)->format('d/m/Y') }}</td>
                            <td class="text-center">{{ $r->student?->nisn }}</td>
                            <td class="font-bold">{{ $r->student?->name }}</td>
                            <td class="text-center">{{ $r->student?->schoolClass?->name ?? '-' }}</td>
                            <td>{{ $r->surah_name }} ({{ $r->ayat_range }})</td>
                            <td class="text-center" style="font-size: 8pt;">{{ $r->makhraj }}/{{ $r->tajwid }}/{{ $r->kelancaran }}</td>
                            <td class="text-center font-bold">
                                @if($r->overall_grade === 'Lulus')
                                    <span style="color: #047857;">LULUS</span>
                                @else
                                    <span style="color: #b45309;">RE</span>
                                @endif
                            </td>
                            <td>{{ $r->examiner_name }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center" style="padding: 15px;">Tidak ada data setoran hafalan pada periode dan filter ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        @endif

        <!-- Tanda Tangan Resmi -->
        <table class="signature-grid">
            <tr>
                <td>
                    Mengetahui,<br>
                    Kepala Sekolah
                    <br><br><br><br>
                    <strong><u>{{ $headmasterName }}</u></strong><br>
                    NIP. {{ $headmasterNip ?: '-' }}
                </td>
                <td>
                    @php
                        $printUser = Auth::user();
                        $signerRole = 'Petugas Pencatat';

                        if ($printUser?->hasRole('wali_kelas')) {
                            $wkName = $selectedClass?->name ?? ($printUser->teacher?->homeroomClass?->name ?? '');
                            $signerRole = $wkName ? 'Wali Kelas ' . $wkName : 'Wali Kelas';
                        } elseif ($printUser?->hasRole('koordinator_keagamaan')) {
                            $signerRole = 'Koordinator Keagamaan';
                        } elseif ($printUser?->hasRole('guru')) {
                            $signerRole = 'Guru Pembina / Mata Pelajaran';
                        } elseif ($printUser?->hasRole('kesiswaan')) {
                            $signerRole = 'Pembina Kesiswaan';
                        } elseif ($printUser?->hasRole('bk')) {
                            $signerRole = 'Guru Bimbingan Konseling';
                        } elseif ($printUser?->hasRole('kepala_sekolah')) {
                            $signerRole = 'Kepala Sekolah';
                        } elseif ($printUser?->hasAnyRole(['admin', 'super_admin'])) {
                            $signerRole = 'Administrator Sistem';
                        } elseif ($printUser?->hasRole('sekretaris_kelas')) {
                            $signerRole = 'Sekretaris Kelas ' . ($printUser->student?->schoolClass?->name ?? '');
                        }

                        $signerName = $printUser?->teacher?->name ?? ($printUser?->name ?? 'Petugas Pencatat');
                        if ($printUser?->hasRole('wali_kelas') && !empty($selectedClass?->homeroomTeacher)) {
                            $signerName = $selectedClass->homeroomTeacher->name;
                            $signerNip = $selectedClass->homeroomTeacher->nip;
                        } else {
                            $signerNip = $printUser?->teacher?->nip ?? ($printUser?->username ?? '-');
                        }
                    @endphp
                    {{ $school['school_city'] ?? 'Sukabumi' }}, {{ \Carbon\Carbon::now('Asia/Jakarta')->locale('id')->translatedFormat('d F Y') }}<br>
                    <strong>{{ $signerRole }}</strong>
                    <br><br><br><br>
                    <strong><u>{{ $signerName }}</u></strong><br>
                    NIP. {{ $signerNip ?: '-' }}
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
