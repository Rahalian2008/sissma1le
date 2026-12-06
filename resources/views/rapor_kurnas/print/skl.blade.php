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
            font-size: 10.5pt;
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
        .kop-table {
            width: 100%;
            border-bottom: 3px double #000;
            padding-bottom: 6px;
            margin-bottom: 12px;
        }
        .title-block {
            text-align: center;
            margin-bottom: 12px;
        }
        .title-block h2 {
            margin: 0;
            font-size: 13pt;
            font-weight: bold;
            text-decoration: underline;
            letter-spacing: 0.6px;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0 12px 0;
            font-size: 10pt;
        }
        .info-table td {
            padding: 2.5px 4px;
            vertical-align: top;
        }
        .score-table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0 12px 0;
            font-size: 9.5pt;
        }
        .score-table th, .score-table td {
            border: 1px solid #000;
            padding: 4px 7px;
        }
        .score-table th {
            background: #f2f2f2;
            text-align: center;
            font-weight: bold;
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
        <button type="button" onclick="window.print()" style="background: #4f46e5; color: #fff; border: none; padding: 9px 18px; border-radius: 6px; font-weight: bold; cursor: pointer; font-size: 13px;">
            🖨️ Cetak SKL Resmi
        </button>
        <button type="button" onclick="window.close()" style="background: #e2e8f0; color: #1e293b; border: none; padding: 9px 14px; border-radius: 6px; font-weight: bold; cursor: pointer; font-size: 13px;">
            ✕ Tutup
        </button>
    </div>

    <div class="page">
        <!-- KOP SURAT RESMI SATUAN PENDIDIKAN -->
        <table class="kop-table">
            <tr>
                <td style="width: 70px; text-align: center; vertical-align: middle;">
                    <img src="{{ asset('images/logo-tutwuri.png') }}" onerror="this.onerror=null; this.src='{{ asset('images/logo-tutwuri.svg') }}';" alt="Logo" style="height: 60px; width: auto;">
                </td>
                <td style="text-align: center; vertical-align: middle;">
                    <div style="font-size: 10.5pt; font-weight: bold;">PEMERINTAH DAERAH PROVINSI {{ strtoupper(($identity->province ?? null) ?: 'JAWA BARAT') }}</div>
                    <div style="font-size: 10.5pt; font-weight: bold;">DINAS PENDIDIKAN</div>
                    <div style="font-size: 13.5pt; font-weight: bold; letter-spacing: 0.4px;">{{ strtoupper(($identity->name ?? null) ?: 'SMA NEGERI 1 LENGKONG') }}</div>
                    <div style="font-size: 8.5pt;">
                        {{ $identity->address ?: 'Jalan Raya Lengkong' }}, Kec. {{ $identity->district ?: 'Lengkong' }}, {{ $identity->city ?: 'Kab. Sukabumi' }} {{ $identity->postal_code ?? '' }}
                        @if($identity->phone) | Telp. {{ $identity->phone }} @endif
                    </div>
                    <div style="font-size: 8pt;">
                        NPSN: {{ $identity->npsn ?: '-' }} @if($identity->email) | Email: {{ $identity->email }} @endif
                    </div>
                </td>
            </tr>
        </table>

        <!-- JUDUL SURAT -->
        <div class="title-block">
            <h2>SURAT KETERANGAN LULUS</h2>
            <div style="font-size: 10pt; margin-top: 2px;">
                Nomor: {{ $transcript->skl_number ?: (($setting->skl_number_prefix ?? '421.3/   /SMAN1L/').date('Y')) }}
            </div>
        </div>

        <p style="margin: 0 0 8px 0; text-align: justify;">
            {{ $setting->skl_opening_text ?: 'Kepala '.(($identity->name ?? null) ?: 'SMA NEGERI 1 LENGKONG').', Kabupaten/Kota '.($identity->city ?: 'Sukabumi').', Provinsi '.($identity->province ?: 'Jawa Barat').' menerangkan dengan sesungguhnya bahwa:' }}
        </p>

        @php
            $father = $student->parents->firstWhere('relation_type', 'AYAH');
            $parentDisplay = $student->father_name ?: ($father?->name ?? ($student->mother_name ?? '-'));
        @endphp
        <table class="info-table">
            <tr>
                <td style="width: 30%;">Nama Peserta Didik</td>
                <td style="width: 2%;">:</td>
                <td><strong>{{ strtoupper($student->name) }}</strong></td>
            </tr>
            <tr>
                <td>Tempat, Tanggal Lahir</td>
                <td>:</td>
                <td>{{ $student->birth_place ?? 'Sukabumi' }}, {{ $student->birth_date ? \Carbon\Carbon::parse($student->birth_date)->translatedFormat('d F Y') : '-' }}</td>
            </tr>
            <tr>
                <td>Nama Orang Tua / Wali</td>
                <td>:</td>
                <td>{{ $parentDisplay }}</td>
            </tr>
            <tr>
                <td>Nomor Induk Siswa (NIS)</td>
                <td>:</td>
                <td>{{ $student->nis ?? '-' }}</td>
            </tr>
            <tr>
                <td>Nomor Induk Siswa Nasional (NISN)</td>
                <td>:</td>
                <td>{{ $student->nisn ?? '-' }}</td>
            </tr>
            <tr>
                <td>Kelas / Tahun Pelajaran</td>
                <td>:</td>
                <td>{{ $student->schoolClass->name ?? 'XII' }} / {{ $setting->academicYear->name ?? '2025/2026' }}</td>
            </tr>
        </table>

        <div style="border: 2px solid #000; padding: 6px 12px; margin: 10px 0; text-align: center; background: #f9f9f9;">
            <span style="font-size: 9.5pt;">Berdasarkan hasil rapat pleno Dewan Guru tentang kelulusan peserta didik, yang bersangkutan dinyatakan:</span><br>
            <strong style="font-size: 13pt; letter-spacing: 1px;">{{ ($transcript->status_graduation ?? 'LULUS') === 'LULUS' ? 'L U L U S' : 'TIDAK LULUS' }}</strong>
        </div>

        <p style="margin: 6px 0 4px 0; font-size: 9.5pt;">
            Dengan rincian rata-rata nilai rapor dan nilai ujian sekolah sebagai berikut:
        </p>

        <table class="score-table">
            <thead>
                <tr>
                    <th style="width: 7%;">No</th>
                    <th style="width: 63%; text-align: left;">Mata Pelajaran</th>
                    <th style="width: 15%;">Nilai Rapor</th>
                    <th style="width: 15%;">Nilai Akhir</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $no = 1;
                    $sumFinal = 0.0;
                    $countFinal = 0;
                    $groups = [
                        'A' => 'Kelompok Mata Pelajaran Umum',
                        'B' => 'Kelompok Mata Pelajaran Pilihan',
                        'C' => 'Muatan Lokal',
                    ];
                @endphp
                @foreach($groups as $gKey => $gLabel)
                    @php $items = $subjectGroups->where('group_type', $gKey); @endphp
                    @if($items->isNotEmpty())
                        <tr style="background: #eaeaea; font-weight: bold;">
                            <td colspan="4">{{ $gKey }}. {{ $gLabel }}</td>
                        </tr>
                        @foreach($items as $item)
                            @php
                                $scData = $scoresBySubject[$item->subject_id] ?? null;
                                $repAvg = $scData['report_average'] ?? null;
                                $fin = $scData['final_score'] ?? $repAvg;
                                if ($fin !== null) {
                                    $sumFinal += (float) $fin;
                                    $countFinal++;
                                }
                            @endphp
                            <tr>
                                <td style="text-align: center;">{{ $no++ }}</td>
                                <td>{{ $item->display_name ?? $item->subject->name ?? '-' }}</td>
                                <td style="text-align: center;">{{ $repAvg !== null ? number_format((float) $repAvg, 1) : '-' }}</td>
                                <td style="text-align: center; font-weight: bold;">{{ $fin !== null ? number_format((float) $fin, 2) : ($transcript->average_score ? number_format((float) $transcript->average_score, 2) : '-') }}</td>
                            </tr>
                        @endforeach
                    @endif
                @endforeach
                @php
                    $overallAvg = $countFinal > 0 ? round($sumFinal / $countFinal, 2) : ($transcript->average_score ?? null);
                @endphp
                <tr style="background: #f5f5f5; font-weight: bold;">
                    <td colspan="3" style="text-align: right;">Rata-Rata Nilai</td>
                    <td style="text-align: center;">{{ $overallAvg !== null ? number_format((float) $overallAvg, 2) : '-' }}</td>
                </tr>
            </tbody>
        </table>

        <p style="margin: 6px 0 12px 0; text-align: justify; font-size: 9.5pt;">
            {{ $setting->skl_closing_text ?: 'Surat Keterangan Lulus ini berlaku sementara hingga Ijazah dan Transkrip Nilai diterbitkan secara resmi.' }}
        </p>

        @php
            $hmLabel = $setting->headmaster_label ?: 'Kepala Sekolah,';
            $nipPrefix = $setting->nip_label ?: 'NIP.';
        @endphp
        <table style="width: 100%; margin-top: 12px; font-size: 10pt;">
            <tr>
                <td style="width: 55%; vertical-align: middle; text-align: center;">
                    <div style="width: 28mm; height: 36mm; border: 1px solid #000; margin: 0 auto; display: flex; align-items: center; justify-content: center; font-size: 8.5pt; color: #555;">
                        @if($student->photo)
                            <img src="{{ asset('storage/'.$student->photo) }}" alt="Pas Foto" style="width: 100%; height: 100%; object-fit: cover;">
                        @else
                            Pas Foto<br>3 x 4 cm
                        @endif
                    </div>
                </td>
                <td style="width: 45%; vertical-align: top; text-align: left; position: relative;">
                    <p style="margin: 0;">Mengetahui,</p>
                    <p style="margin: 2px 0 0 0;">
                        {{ $setting->report_place ?? 'Lengkong' }},
                        {{ $transcript->graduation_date ? \Carbon\Carbon::parse($transcript->graduation_date)->translatedFormat('d F Y') : \Carbon\Carbon::parse($setting->report_date)->translatedFormat('d F Y') }}
                    </p>
                    <p style="margin: 2px 0 0 0;">{{ $hmLabel }}</p>

                    <div style="height: 55px; position: relative; margin: 2px 0;">
                        @if($setting->show_signature_image)
                            @if($setting->school_stamp)
                                <img src="{{ asset('storage/'.$setting->school_stamp) }}" alt="Stempel" style="position: absolute; left: 5px; top: -6px; height: 65px; opacity: 0.85; z-index: 1;">
                            @endif
                            @if($setting->headmaster_signature)
                                <img src="{{ asset('storage/'.$setting->headmaster_signature) }}" alt="TTD Kepsek" style="position: absolute; left: 25px; top: 0; height: 55px; z-index: 2;">
                            @endif
                        @endif
                    </div>

                    <p style="margin: 0; font-weight: bold; text-decoration: underline;">
                        {{ $setting->headmaster_name ?? ($identity->headmaster_name ?? 'H. Jajang Sutisna, M.Pd.') }}
                    </p>
                    <p style="margin: 2px 0 0 0;">
                        {{ $nipPrefix }} {{ $setting->headmaster_nip ?? ($identity->headmaster_nip ?? '196805141994121001') }}
                    </p>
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
