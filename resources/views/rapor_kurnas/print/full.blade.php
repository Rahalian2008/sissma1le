<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buku e-Rapor Lengkap - {{ $student->name }} - SMAN 1 Lengkong</title>
    <style>
        {!! $setting->pageCss('portrait') !!}
        body {
            font-family: 'Times New Roman', Times, serif;
            color: #000;
            background: #fff;
            margin: 0;
            padding: 0;
        }
        .page-break {
            page-break-after: always;
            break-after: page;
        }
        @media print {
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <div class="no-print" style="position: fixed; top: 15px; right: 15px; z-index: 9999; display: flex; gap: 8px; background: rgba(255,255,255,0.95); padding: 8px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.15);">
        <button type="button" onclick="window.print()" style="background: #4f46e5; color: #fff; border: none; padding: 10px 20px; border-radius: 6px; font-weight: bold; cursor: pointer; box-shadow: 0 2px 6px rgba(79,70,229,0.3); font-size: 13px;">
            🖨️ Cetak Semua Halaman (1 Paket Buku Rapor)
        </button>
        <button type="button" onclick="window.close()" style="background: #e2e8f0; color: #1e293b; border: none; padding: 10px 15px; border-radius: 6px; font-weight: bold; cursor: pointer; font-size: 13px;">
            ✕ Tutup
        </button>
    </div>

    <!-- 1. HALAMAN SAMPUL -->
    <div style="display: flex; justify-content: center; align-items: center; min-height: 250mm;" class="page-break">
        <div style="width: 170mm; border: 3px double #000; padding: 15mm 10mm; box-sizing: border-box; text-align: center;">
            <h1 style="font-size: 20pt; font-weight: bold; margin: 0 0 5px 0;">RAPOR PESERTA DIDIK</h1>
            <h2 style="font-size: 16pt; font-weight: bold; margin: 0 0 5px 0;">SEKOLAH MENENGAH ATAS (SMA)</h2>
            <h3 style="margin-top: 10px; font-size: 11pt; font-weight: normal;">KURIKULUM NASIONAL / KURIKULUM MERDEKA</h3>

            <div style="margin: 25mm 0;">
                <img src="{{ asset('images/logo-tutwuri.png') }}" onerror="this.onerror=null; this.src='{{ asset('images/logo-tutwuri.svg') }}';" style="width: 135px; height: auto;" alt="Logo Tut Wuri Handayani">
            </div>

            <p style="font-size: 12pt; margin: 4px 0;">Nama Peserta Didik:</p>
            <div style="border: 1px solid #000; padding: 8px 15px; display: inline-block; min-width: 90mm; font-size: 14pt; font-weight: bold;">
                {{ strtoupper($student->name) }}
            </div>

            <p style="margin-top: 15px; font-size: 12pt;">Nomor Induk Siswa Nasional (NISN):</p>
            <div style="font-size: 13pt; font-weight: bold; font-family: monospace;">
                {{ $student->nisn ?? $student->nis ?? '-' }}
            </div>

            <div style="margin-top: 25mm;">
                <h3 style="font-size: 13pt; font-weight: bold; margin: 3px 0;">KEMENTERIAN PENDIDIKAN DASAR DAN MENENGAH</h3>
                <h3 style="font-size: 13pt; font-weight: bold; margin: 3px 0;">REPUBLIK INDONESIA</h3>
                <p style="margin-top: 8px; font-weight: bold;">{{ strtoupper($identity->name ?: 'SMA NEGERI 1 LENGKONG') }}</p>
                <p style="margin: 2px 0;">{{ strtoupper(trim(($identity->city ?: 'KABUPATEN SUKABUMI').' - '.($identity->province ?: 'JAWA BARAT'), ' -')) }}</p>
            </div>
        </div>
    </div>

    <!-- 1B. HALAMAN IDENTITAS SATUAN PENDIDIKAN (PELENGKAP RAPOR) -->
    <div style="padding: 10mm 5mm;" class="page-break">
        <h2 style="text-align: center; font-size: 14pt; font-weight: bold; margin-bottom: 22px; text-transform: uppercase;">
            IDENTITAS SATUAN PENDIDIKAN
        </h2>
        <table style="width: 100%; border-collapse: collapse; font-size: 11pt; line-height: 1.8;">
            <tr><td style="width: 210px;">Nama Sekolah</td><td style="width: 20px;">:</td><td><strong>{{ strtoupper($identity->name ?: 'SMA NEGERI 1 LENGKONG') }}</strong></td></tr>
            <tr><td>NPSN / NSS</td><td>:</td><td>{{ $identity->npsn ?: '-' }} / {{ $identity->nss ?: '-' }}</td></tr>
            <tr><td>Alamat Sekolah</td><td>:</td><td>{{ $identity->address ?: '-' }}</td></tr>
            <tr><td>Kode Pos / Telepon</td><td>:</td><td>{{ $identity->postal_code ?: '-' }} / {{ $identity->phone ?: '-' }}</td></tr>
            <tr><td>Kecamatan</td><td>:</td><td>{{ $identity->district ?: 'Lengkong' }}</td></tr>
            <tr><td>Kabupaten / Kota</td><td>:</td><td>{{ $identity->city ?: 'Sukabumi' }}</td></tr>
            <tr><td>Provinsi</td><td>:</td><td>{{ $identity->province ?: 'Jawa Barat' }}</td></tr>
            <tr><td>Website</td><td>:</td><td>{{ $identity->website ?: '-' }}</td></tr>
            <tr><td>Email</td><td>:</td><td>{{ $identity->email ?: '-' }}</td></tr>
        </table>
    </div>

    <!-- 2. HALAMAN IDENTITAS -->
    @php
        $father = $student->parents->firstWhere('relation_type', 'AYAH');
        $mother = $student->parents->firstWhere('relation_type', 'IBU');
        $guardian = $student->parents->firstWhere('relation_type', 'WALI');
    @endphp
    <div style="padding: 10mm 5mm;" class="page-break">
        <h2 style="text-align: center; font-size: 14pt; font-weight: bold; margin-bottom: 25px; text-transform: uppercase;">
            KETERANGAN TENTANG DIRI PESERTA DIDIK
        </h2>

        <table style="width: 100%; border-collapse: collapse; font-size: 11pt; margin-bottom: 25px;">
            <tr>
                <td style="width: 25px; vertical-align: top;">1.</td>
                <td style="width: 220px; vertical-align: top;">Nama Peserta Didik</td>
                <td style="width: 15px; vertical-align: top; text-align: center;">:</td>
                <td style="vertical-align: top;"><strong>{{ strtoupper($student->name) }}</strong></td>
            </tr>
            <tr>
                <td style="vertical-align: top;">2.</td>
                <td style="vertical-align: top;">Nomor Induk / NISN</td>
                <td style="vertical-align: top; text-align: center;">:</td>
                <td style="vertical-align: top;">{{ $student->nis ?? '-' }} / {{ $student->nisn ?? '-' }}</td>
            </tr>
            <tr>
                <td style="vertical-align: top;">3.</td>
                <td style="vertical-align: top;">Tempat, Tanggal Lahir</td>
                <td style="vertical-align: top; text-align: center;">:</td>
                <td style="vertical-align: top;">{{ $student->birth_place ?? 'Sukabumi' }}, {{ $student->birth_date ? Carbon\Carbon::parse($student->birth_date)->translatedFormat('d F Y') : '-' }}</td>
            </tr>
            <tr>
                <td style="vertical-align: top;">4.</td>
                <td style="vertical-align: top;">Jenis Kelamin</td>
                <td style="vertical-align: top; text-align: center;">:</td>
                <td style="vertical-align: top;">{{ $student->gender === 'L' || $student->gender === 'Laki-laki' ? 'Laki-laki' : 'Perempuan' }}</td>
            </tr>
            <tr>
                <td style="vertical-align: top;">5.</td>
                <td style="vertical-align: top;">Agama</td>
                <td style="vertical-align: top; text-align: center;">:</td>
                <td style="vertical-align: top;">{{ $student->religion ?? 'Islam' }}</td>
            </tr>
            <tr>
                <td style="vertical-align: top;">6.</td>
                <td style="vertical-align: top;">Alamat Peserta Didik</td>
                <td style="vertical-align: top; text-align: center;">:</td>
                <td style="vertical-align: top;">{{ $student->address ?? 'Kec. Lengkong, Kab. Sukabumi' }}</td>
            </tr>
            <tr>
                <td style="vertical-align: top;">7.</td>
                <td style="vertical-align: top;">Sekolah Asal (SMP/MTs)</td>
                <td style="vertical-align: top; text-align: center;">:</td>
                <td style="vertical-align: top;">{{ $student->previous_school ?? 'SMP Negeri Lengkong' }}</td>
            </tr>
            <tr>
                <td style="vertical-align: top;">8.</td>
                <td style="vertical-align: top;">Diterima Kelas / Tanggal</td>
                <td style="vertical-align: top; text-align: center;">:</td>
                <td style="vertical-align: top;">Kelas {{ $student->admission_class ?? ($schoolClass->grade ?? 'X') }}, {{ $student->admission_date ? \Carbon\Carbon::parse($student->admission_date)->translatedFormat('d F Y') : '-' }}</td>
            </tr>
            <tr>
                <td style="vertical-align: top;">9.</td>
                <td style="vertical-align: top;">Nama Orang Tua &amp; Pekerjaan</td>
                <td style="vertical-align: top; text-align: center;">:</td>
                <td style="vertical-align: top;">Ayah: {{ $student->father_name ?: ($father?->name ?? '-') }} ({{ $father?->occupation ?: '-' }}) | Ibu: {{ $student->mother_name ?: ($mother?->name ?? '-') }} ({{ $mother?->occupation ?: '-' }})</td>
            </tr>
            @if($guardian)
                <tr>
                    <td style="vertical-align: top;">10.</td>
                    <td style="vertical-align: top;">Nama Wali</td>
                    <td style="vertical-align: top; text-align: center;">:</td>
                    <td style="vertical-align: top;">{{ $guardian->name }} ({{ $guardian->phone ?? '-' }})</td>
                </tr>
            @endif
        </table>

        <!-- TTD KEPALA SEKOLAH DI KIRI -->
        <table style="width: 100%; margin-top: 35px;">
            <tr>
                <td style="width: 60%; text-align: left; vertical-align: top;">
                    <p style="margin: 0;">Mengetahui,</p>
                    <p style="margin: 2px 0 0 0;">{{ $setting->report_place ?? 'Lengkong' }}, {{ Carbon\Carbon::parse($setting->report_date)->translatedFormat('d F Y') }}</p>
                    <p style="margin: 3px 0 65px 0;">{{ $setting->headmaster_label ?: 'Kepala Sekolah,' }}</p>
                    <p style="margin: 0; font-weight: bold; text-decoration: underline;">
                        {{ $setting->headmaster_name ?? 'H. Jajang Sutisna, M.Pd.' }}
                    </p>
                    <p style="margin: 2px 0 0 0;">
                        {{ $setting->nip_label ?: 'NIP.' }} {{ $setting->headmaster_nip ?? '196805141994121001' }}
                    </p>
                </td>
                <td style="width: 40%; text-align: center; vertical-align: top;">
                    <div style="width: 30mm; height: 40mm; border: 1px solid #000; margin: 0 auto; display: flex; align-items: center; justify-content: center; font-size: 9pt; color: #666;">
                        Pas Foto<br>3 x 4 cm
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <!-- 3. HALAMAN RAPOR AKADEMIK -->
    <div style="padding: 5mm;" class="page-break">
        @include('rapor_kurnas.print.academic_content')
    </div>

    <!-- 4. HALAMAN RAPOR KOKURIKULER -->
    <div style="padding: 5mm;" class="page-break">
        @include('rapor_kurnas.print.cocurricular_content')
    </div>

    <!-- 5. HALAMAN KETERANGAN PINDAH SEKOLAH (PELENGKAP RAPOR) -->
    <div style="padding: 10mm 5mm;">
        <h3 style="text-align: center; font-size: 12pt; font-weight: bold; margin-bottom: 12px; text-transform: uppercase;">KETERANGAN PINDAH SEKOLAH</h3>
        <table style="width: 100%; border-collapse: collapse; font-size: 9pt;">
            <thead>
                <tr style="background: #f2f2f2;">
                    <th colspan="4" style="border: 1px solid #000; padding: 5px; text-align: center;">KELUAR / PINDAH DARI SATUAN PENDIDIKAN</th>
                </tr>
                <tr>
                    <th style="border: 1px solid #000; padding: 5px; width: 18%;">Tanggal</th>
                    <th style="border: 1px solid #000; padding: 5px; width: 16%;">Kelas yang Ditinggalkan</th>
                    <th style="border: 1px solid #000; padding: 5px; width: 34%;">Sebab-sebab Keluar atau Atas Permintaan (Tertulis)</th>
                    <th style="border: 1px solid #000; padding: 5px; width: 32%;">Tanda Tangan Kepala Sekolah, Stempel, dan Tanda Tangan Orang Tua/Wali</th>
                </tr>
            </thead>
            <tbody>
                @for($pRow = 1; $pRow <= 2; $pRow++)
                    <tr>
                        <td style="border: 1px solid #000; height: 55px;"></td>
                        <td style="border: 1px solid #000;"></td>
                        <td style="border: 1px solid #000;"></td>
                        <td style="border: 1px solid #000; font-size: 8pt; vertical-align: top; padding: 4px;">
                            {{ $setting->report_place ?? 'Lengkong' }}, ........................<br>
                            Kepala Sekolah,<br><br><br>
                            {{ $setting->headmaster_name ?? '..............................' }}<br>
                            Orang Tua/Wali: ......................
                        </td>
                    </tr>
                @endfor
            </tbody>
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

