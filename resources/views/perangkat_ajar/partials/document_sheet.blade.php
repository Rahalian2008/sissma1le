@php
    $out = (array) ($document->output_payload ?? []);
    $in = (array) ($document->input_payload ?? []);
    $forWord = (bool) ($forWord ?? false);
    $schoolName = $school->name ?: 'SMA Negeri 1 Lengkong';
    $schoolAddress = $school->address ?: 'Jalan Raya Tegalega, Kecamatan Lengkong, Kabupaten Sukabumi, Provinsi Jawa Barat';
    $schoolBranch = $school->branch_office ?: 'CABANG DINAS PENDIDIKAN WILAYAH V';
    $reportPlace = $in['report_place'] ?? ($school->district ? trim(str_ireplace('Kecamatan ', '', $school->district)) : 'Lengkong');
    $todayIndo = \Carbon\Carbon::now('Asia/Jakarta')->locale('id')->translatedFormat('d F Y');
    $headmasterName = $in['headmaster_name'] ?? $setting?->headmaster_name ?? $school->headmaster_name ?? 'Pian Sopian, S.Pd., M.M.Pd';
    $headmasterNip = $in['headmaster_nip'] ?? $setting?->headmaster_nip ?? $school->headmaster_nip ?? '-';
    $authorName = $in['author_name'] ?? $document->user?->name ?? 'Guru Mata Pelajaran';
    $authorNip = $in['author_nip'] ?? '-';
    $coverLogo = $forWord
        ? ($logoDataUri ?? null)
        : ($school->logo_url ?? (file_exists(public_path('images/logo-sma1.png')) ? asset('images/logo-sma1.png') : null));
@endphp

<div class="doc-a4-container" style="font-family: 'Times New Roman', Times, serif; color: #0f172a; line-height: 1.45;">
    @if($document->doc_type === 'cover')
        <div style="border: 4px double #0f172a; padding: 28px 26px; text-align: center; min-height: 920px; display: flex; flex-direction: column; justify-content: space-between; background: #ffffff;">
            <div>
                <p style="margin: 0; font-size: 12pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.04em;">
                    {{ $out['dinas'] ?? mb_strtoupper($schoolBranch) }}
                </p>
                <p style="margin: 4px 0 18px 0; font-size: 14pt; font-weight: bold; text-transform: uppercase;">
                    {{ $out['sekolah'] ?? mb_strtoupper($schoolName) }}
                </p>

                <div style="border-top: 2px solid #0f172a; border-bottom: 2px solid #0f172a; padding: 16px 12px; margin: 16px auto; background: #f8fafc;">
                    <h1 style="margin: 0; font-size: 20pt; font-weight: 800; letter-spacing: 0.05em; text-transform: uppercase; color: #0f172a;">
                        {{ $out['judul'] ?? 'PERANGKAT PEMBELAJARAN' }}
                    </h1>
                    <p style="margin: 6px 0 0 0; font-size: 11.5pt; font-weight: bold; letter-spacing: 0.04em; color: #334155;">
                        {{ $out['sub_judul'] ?? 'KURIKULUM MERDEKA & DEEP LEARNING' }}
                    </p>
                </div>
            </div>

            <div style="margin: 22px auto;">
                @if($coverLogo)
                    <img src="{{ $coverLogo }}" alt="Logo Sekolah" style="width: 140px; height: 140px; object-fit: contain; margin: 0 auto; display: block;">
                @else
                    <div style="width: 130px; height: 130px; border: 2px solid #1e293b; border-radius: 999px; margin: 0 auto; line-height: 126px; font-weight: bold; font-size: 11pt;">
                        LOGO SEKOLAH
                    </div>
                @endif
            </div>

            <div style="margin: 10px auto 20px auto; width: 88%;">
                <table style="width: 100%; border-collapse: collapse; font-size: 11.5pt; text-align: left;">
                    <tr>
                        <td style="padding: 6px 8px; width: 34%; font-weight: bold; border-bottom: 1px dotted #94a3b8;">Mata Pelajaran</td>
                        <td style="padding: 6px 4px; width: 4%; border-bottom: 1px dotted #94a3b8;">:</td>
                        <td style="padding: 6px 8px; font-weight: bold; border-bottom: 1px dotted #94a3b8;">{{ $out['mapel'] ?? $document->subject_name }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 8px; font-weight: bold; border-bottom: 1px dotted #94a3b8;">Kelas / Fase</td>
                        <td style="padding: 6px 4px; border-bottom: 1px dotted #94a3b8;">:</td>
                        <td style="padding: 6px 8px; border-bottom: 1px dotted #94a3b8;">Kelas {{ $out['kelas'] ?? $document->grade }} / Fase {{ $out['fase'] ?? $document->fase }} ({{ $out['jenjang'] ?? $document->jenjang }})</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 8px; font-weight: bold; border-bottom: 1px dotted #94a3b8;">Tahun Pelajaran</td>
                        <td style="padding: 6px 4px; border-bottom: 1px dotted #94a3b8;">:</td>
                        <td style="padding: 6px 8px; border-bottom: 1px dotted #94a3b8;">{{ $out['tahun'] ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 8px; font-weight: bold; border-bottom: 1px dotted #94a3b8;">Disusun Oleh</td>
                        <td style="padding: 6px 4px; border-bottom: 1px dotted #94a3b8;">:</td>
                        <td style="padding: 6px 8px; font-weight: bold; border-bottom: 1px dotted #94a3b8;">{{ $out['penyusun'] ?? $authorName }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 8px; font-weight: bold;">NIP / NUPTK</td>
                        <td style="padding: 6px 4px;">:</td>
                        <td style="padding: 6px 8px;">{{ $out['nip'] ?? $authorNip }}</td>
                    </tr>
                </table>
            </div>

            <div style="border-top: 2px solid #0f172a; padding-top: 12px;">
                <p style="margin: 0; font-size: 12pt; font-weight: bold; text-transform: uppercase;">{{ $out['sekolah'] ?? mb_strtoupper($schoolName) }}</p>
                <p style="margin: 2px 0 0 0; font-size: 9.5pt; color: #334155;">{{ $out['alamat'] ?? $schoolAddress }}</p>
                <p style="margin: 6px 0 0 0; font-size: 11pt; font-weight: bold;">TAHUN PELAJARAN {{ $out['tahun'] ?? '-' }}</p>
            </div>
        </div>
    @else
        {{-- KOP SURAT RESMI --}}
        @if($forWord)
            @if(! empty($kopDataUri))
                <div style="margin-bottom: 10px; border-bottom: 3px double #000000; padding-bottom: 6px;">
                    <img src="{{ $kopDataUri }}" alt="Kop Surat" style="width: 100%; max-height: 110px; height: auto;">
                </div>
            @else
                <table style="width: 100%; border-collapse: collapse; border-bottom: 3px double #000000; margin-bottom: 12px;">
                    <tr>
                        @if(! empty($logoDataUri))
                            <td style="width: 82px; text-align: center; vertical-align: middle; padding-bottom: 8px;">
                                <img src="{{ $logoDataUri }}" alt="Logo" style="width: 68px; height: 68px;">
                            </td>
                        @endif
                        <td style="text-align: center; vertical-align: middle; padding-bottom: 8px;">
                            <div style="font-size: 10.5pt; font-weight: bold; text-transform: uppercase;">PEMERINTAH DAERAH PROVINSI JAWA BARAT</div>
                            <div style="font-size: 11pt; font-weight: bold; text-transform: uppercase;">DINAS PENDIDIKAN &mdash; {{ $schoolBranch }}</div>
                            <div style="font-size: 14pt; font-weight: bold; text-transform: uppercase;">{{ $schoolName }}</div>
                            <div style="font-size: 9pt;">{{ $schoolAddress }}</div>
                        </td>
                    </tr>
                </table>
            @endif
        @else
            <div style="margin-bottom: 10px;">
                <x-print-kop :school="$school" />
            </div>
        @endif

        {{-- JUDUL DOKUMEN --}}
        <div style="text-align: center; margin: 10px 0 14px 0;">
            <h2 style="margin: 0; font-size: 13pt; font-weight: bold; text-transform: uppercase; text-decoration: underline;">
                {{ $document->docTypeLabel() }}
            </h2>
            <p style="margin: 3px 0 0 0; font-size: 10pt; font-weight: bold;">
                {{ $document->subject_name ?: 'Lintas Mata Pelajaran' }} &mdash; Kelas {{ $document->grade }} (Fase {{ $document->fase }}) &bull; Tahun Pelajaran {{ $in['academic_year_name'] ?? '-' }}
            </p>
        </div>

        {{-- 0. ANALISIS CP & TP (DOKUMEN KEMENTERIAN) --}}
        @if($document->doc_type === 'analisis_cp_tp')
            @php $idn = (array) ($out['identitas'] ?? []); @endphp
            <table class="doc-table" style="width:100%; border-collapse:collapse; margin-bottom:10px; font-size:9.5pt;">
                <tr><td style="width:24%; border:1px solid #000; padding:4px 6px; font-weight:bold;">Mata Pelajaran</td><td style="width:26%; border:1px solid #000; padding:4px 6px;">{{ $idn['mapel'] ?? $document->subject_name }}</td><td style="width:24%; border:1px solid #000; padding:4px 6px; font-weight:bold;">Kelas / Fase</td><td style="width:26%; border:1px solid #000; padding:4px 6px;">Kelas {{ $idn['kelas'] ?? $document->grade }} / Fase {{ $idn['fase'] ?? $document->fase }}</td></tr>
                <tr><td style="border:1px solid #000; padding:4px 6px; font-weight:bold;">Guru Penyusun</td><td style="border:1px solid #000; padding:4px 6px;">{{ $idn['guru'] ?? $authorName }}</td><td style="border:1px solid #000; padding:4px 6px; font-weight:bold;">Tahun Pelajaran</td><td style="border:1px solid #000; padding:4px 6px;">{{ $idn['tahun'] ?? '-' }}</td></tr>
                <tr><td style="border:1px solid #000; padding:4px 6px; font-weight:bold;">Dasar Regulasi</td><td colspan="3" style="border:1px solid #000; padding:4px 6px;">{{ $idn['dasar_hukum'] ?? '-' }} ({{ $idn['sumber_dokumen'] ?? ($in['source_file_name'] ?? 'Dokumen Resmi') }})</td></tr>
            </table>
            @if(! empty($idn['rasional_fokus']))
                <div style="border:1px solid #000; padding:7px 9px; margin-bottom:10px; background:#f8fafc; font-size:9.5pt;">
                    <strong>Fokus Kelas {{ $idn['kelas'] ?? $document->grade }}:</strong> {{ $idn['rasional_fokus'] }}
                </div>
            @endif

            <div class="section-banner" style="background:#e2e8f0; border:1px solid #000; padding:4px 8px; font-weight:bold; margin:8px 0 6px 0; font-size:10pt;">A. ANALISIS CAPAIAN PEMBELAJARAN (CP) PER ELEMEN REGULASI</div>
            <table class="doc-table" style="width:100%; border-collapse:collapse; margin-bottom:12px; font-size:9.5pt;">
                <thead>
                    <tr style="background:#f1f5f9;">
                        <th style="width:5%; border:1px solid #000; padding:4px;">No</th>
                        <th style="width:18%; border:1px solid #000; padding:4px; text-align:left;">Elemen CP</th>
                        <th style="width:37%; border:1px solid #000; padding:4px; text-align:left;">Rumusan CP Resmi</th>
                        <th style="width:20%; border:1px solid #000; padding:4px; text-align:left;">Kompetensi</th>
                        <th style="width:20%; border:1px solid #000; padding:4px; text-align:left;">Lingkup Materi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse((array) ($out['elemen_cp'] ?? []) as $el)
                        <tr>
                            <td style="border:1px solid #000; padding:4px; text-align:center;">{{ $loop->iteration }}</td>
                            <td style="border:1px solid #000; padding:4px; font-weight:bold;">{{ $el['elemen'] ?? '-' }}</td>
                            <td style="border:1px solid #000; padding:4px;">{{ $el['cp_regulasi'] ?? '-' }}</td>
                            <td style="border:1px solid #000; padding:4px;">{{ $el['kompetensi'] ?? '-' }}</td>
                            <td style="border:1px solid #000; padding:4px;">{{ $el['lingkup_materi'] ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" style="border:1px solid #000; padding:6px; text-align:center;">Belum ada rincian elemen CP.</td></tr>
                    @endforelse
                </tbody>
            </table>

            <div class="section-banner" style="background:#e2e8f0; border:1px solid #000; padding:4px 8px; font-weight:bold; margin:8px 0 6px 0; font-size:10pt;">B. PENURUNAN OPERASIONAL TUJUAN PEMBELAJARAN (TP) &mdash; KELAS {{ $idn['kelas'] ?? $document->grade }}</div>
            <table class="doc-table" style="width:100%; border-collapse:collapse; margin-bottom:10px; font-size:9.5pt;">
                <thead>
                    <tr style="background:#f1f5f9;">
                        <th style="width:9%; border:1px solid #000; padding:4px;">Kode TP</th>
                        <th style="width:16%; border:1px solid #000; padding:4px; text-align:left;">Elemen</th>
                        <th style="width:37%; border:1px solid #000; padding:4px; text-align:left;">Rumusan Tujuan Pembelajaran (TP)</th>
                        <th style="width:20%; border:1px solid #000; padding:4px; text-align:left;">Materi Inti</th>
                        <th style="width:9%; border:1px solid #000; padding:4px;">Smt</th>
                        <th style="width:9%; border:1px solid #000; padding:4px;">Alokasi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse((array) ($out['daftar_tp'] ?? []) as $tpRow)
                        <tr>
                            <td style="border:1px solid #000; padding:4px; text-align:center; font-weight:bold;">{{ $tpRow['kode_tp'] ?? 'TP-'.$loop->iteration }}</td>
                            <td style="border:1px solid #000; padding:4px;">{{ $tpRow['elemen'] ?? '-' }}</td>
                            <td style="border:1px solid #000; padding:4px;">{{ $tpRow['tujuan_pembelajaran'] ?? '-' }}</td>
                            <td style="border:1px solid #000; padding:4px;">{{ $tpRow['materi_inti'] ?? '-' }}</td>
                            <td style="border:1px solid #000; padding:4px; text-align:center;">{{ $tpRow['semester'] ?? '1' }}</td>
                            <td style="border:1px solid #000; padding:4px; text-align:center;">{{ $tpRow['alokasi_jp'] ?? '6 JP' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" style="border:1px solid #000; padding:6px; text-align:center;">Belum ada daftar TP terpetakan.</td></tr>
                    @endforelse
                </tbody>
            </table>

        {{-- 1. PROTA --}}
        @elseif($document->doc_type === 'prota')
            @php $idn = (array) ($out['identitas'] ?? []); @endphp
            <table class="doc-table" style="width:100%; border-collapse:collapse; margin-bottom:10px; font-size:10pt;">
                <tr><td style="width:24%; border:1px solid #000; padding:4px 6px; font-weight:bold;">Mata Pelajaran</td><td style="width:26%; border:1px solid #000; padding:4px 6px;">{{ $idn['mapel'] ?? $document->subject_name }}</td><td style="width:24%; border:1px solid #000; padding:4px 6px; font-weight:bold;">Kelas / Fase</td><td style="width:26%; border:1px solid #000; padding:4px 6px;">Kelas {{ $idn['kelas'] ?? $document->grade }} / Fase {{ $idn['fase'] ?? $document->fase }}</td></tr>
                <tr><td style="border:1px solid #000; padding:4px 6px; font-weight:bold;">Guru Penyusun</td><td style="border:1px solid #000; padding:4px 6px;">{{ $idn['guru'] ?? $authorName }}</td><td style="border:1px solid #000; padding:4px 6px; font-weight:bold;">Tahun Pelajaran</td><td style="border:1px solid #000; padding:4px 6px;">{{ $idn['tahun'] ?? '-' }}</td></tr>
            </table>
            @if(! empty($idn['cp_analisis']))
                <div style="border:1px solid #000; padding:7px 9px; margin-bottom:12px; background:#f8fafc; font-size:10pt;">
                    <strong>Analisis Capaian Pembelajaran (CP):</strong> {{ $idn['cp_analisis'] }}
                </div>
            @endif

            @foreach(['semester1' => 'SEMESTER I (GANJIL)', 'semester2' => 'SEMESTER II (GENAP)'] as $semKey => $semLabel)
                <div class="section-banner" style="background:#e2e8f0; border:1px solid #000; padding:4px 8px; font-weight:bold; margin:10px 0 6px 0; font-size:10.5pt;">{{ $semLabel }}</div>
                <table class="doc-table" style="width:100%; border-collapse:collapse; margin-bottom:10px; font-size:10pt;">
                    <thead>
                        <tr style="background:#f1f5f9;">
                            <th style="width:5%; border:1px solid #000; padding:5px;">No</th>
                            <th style="width:37%; border:1px solid #000; padding:5px; text-align:left;">Tujuan Pembelajaran (TP)</th>
                            <th style="width:28%; border:1px solid #000; padding:5px; text-align:left;">Materi Pokok / Topik</th>
                            <th style="width:12%; border:1px solid #000; padding:5px;">Alokasi</th>
                            <th style="width:18%; border:1px solid #000; padding:5px; text-align:left;">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse((array) ($out[$semKey] ?? []) as $row)
                            <tr>
                                <td style="border:1px solid #000; padding:5px; text-align:center;">{{ $row['no'] ?? $loop->iteration }}</td>
                                <td style="border:1px solid #000; padding:5px;">{{ $row['tujuan_pembelajaran'] ?? '-' }}</td>
                                <td style="border:1px solid #000; padding:5px;">{{ $row['materi_pokok'] ?? '-' }}</td>
                                <td style="border:1px solid #000; padding:5px; text-align:center;">{{ $row['alokasi_waktu'] ?? '-' }}</td>
                                <td style="border:1px solid #000; padding:5px;">{{ $row['keterangan'] ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" style="border:1px solid #000; padding:6px; text-align:center;">Belum ada rincian semester.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @endforeach

        {{-- 2. PROMES --}}
        @elseif($document->doc_type === 'promes')
            @php $idn = (array) ($out['identitas'] ?? []); @endphp
            <table class="doc-table" style="width:100%; border-collapse:collapse; margin-bottom:10px; font-size:10pt;">
                <tr><td style="width:22%; border:1px solid #000; padding:4px 6px; font-weight:bold;">Mata Pelajaran</td><td style="width:28%; border:1px solid #000; padding:4px 6px;">{{ $idn['mapel'] ?? $document->subject_name }}</td><td style="width:22%; border:1px solid #000; padding:4px 6px; font-weight:bold;">Semester / Tahun</td><td style="width:28%; border:1px solid #000; padding:4px 6px;">Semester {{ $idn['semester'] ?? $document->semester }} / {{ $idn['tahun'] ?? '-' }}</td></tr>
                <tr><td style="border:1px solid #000; padding:4px 6px; font-weight:bold;">Kelas / Fase</td><td style="border:1px solid #000; padding:4px 6px;">Kelas {{ $idn['kelas'] ?? $document->grade }} / Fase {{ $idn['fase'] ?? $document->fase }}</td><td style="border:1px solid #000; padding:4px 6px; font-weight:bold;">Guru Penyusun</td><td style="border:1px solid #000; padding:4px 6px;">{{ $idn['guru'] ?? $authorName }}</td></tr>
            </table>
            @if(! empty($idn['analisis_cp']))
                <div style="border:1px solid #000; padding:7px 9px; margin-bottom:10px; background:#f8fafc; font-size:10pt;">
                    <strong>Fokus Capaian Semester:</strong> {{ $idn['analisis_cp'] }}
                </div>
            @endif
            <table class="doc-table" style="width:100%; border-collapse:collapse; margin-bottom:12px; font-size:10pt;">
                <thead>
                    <tr style="background:#f1f5f9;">
                        <th style="width:6%; border:1px solid #000; padding:5px;">No</th>
                        <th style="width:50%; border:1px solid #000; padding:5px; text-align:left;">Lingkup Materi / Tujuan Pembelajaran</th>
                        <th style="width:14%; border:1px solid #000; padding:5px;">Alokasi</th>
                        <th style="width:30%; border:1px solid #000; padding:5px; text-align:left;">Jadwal Pelaksanaan (Bulan / Pekan)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach((array) ($out['list'] ?? []) as $row)
                        <tr>
                            <td style="border:1px solid #000; padding:5px; text-align:center;">{{ $row['no'] ?? $loop->iteration }}</td>
                            <td style="border:1px solid #000; padding:5px;">{{ $row['materi'] ?? '-' }}</td>
                            <td style="border:1px solid #000; padding:5px; text-align:center;">{{ $row['alokasi'] ?? '-' }}</td>
                            <td style="border:1px solid #000; padding:5px;">{{ $row['ket'] ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

        {{-- 3. ATP --}}
        @elseif($document->doc_type === 'atp')
            @php $idn = (array) ($out['identitas'] ?? []); @endphp
            <table class="doc-table" style="width:100%; border-collapse:collapse; margin-bottom:12px; font-size:10pt;">
                <tr><td style="width:22%; border:1px solid #000; padding:4px 6px; font-weight:bold;">Mata Pelajaran</td><td style="width:28%; border:1px solid #000; padding:4px 6px;">{{ $idn['mapel'] ?? $document->subject_name }}</td><td style="width:22%; border:1px solid #000; padding:4px 6px; font-weight:bold;">Kelas / Fase</td><td style="width:28%; border:1px solid #000; padding:4px 6px;">Kelas {{ $idn['kelas'] ?? $document->grade }} / Fase {{ $idn['fase'] ?? $document->fase }}</td></tr>
                <tr><td style="border:1px solid #000; padding:4px 6px; font-weight:bold;">Guru Penyusun</td><td style="border:1px solid #000; padding:4px 6px;">{{ $idn['guru'] ?? $authorName }}</td><td style="border:1px solid #000; padding:4px 6px; font-weight:bold;">Tahun Pelajaran</td><td style="border:1px solid #000; padding:4px 6px;">{{ $idn['tahun'] ?? '-' }}</td></tr>
            </table>
            <table class="doc-table" style="width:100%; border-collapse:collapse; margin-bottom:12px; font-size:9.5pt;">
                <thead>
                    <tr style="background:#f1f5f9;">
                        <th style="width:8%; border:1px solid #000; padding:5px;">Alur</th>
                        <th style="width:16%; border:1px solid #000; padding:5px; text-align:left;">Elemen CP</th>
                        <th style="width:24%; border:1px solid #000; padding:5px; text-align:left;">Capaian Pembelajaran</th>
                        <th style="width:26%; border:1px solid #000; padding:5px; text-align:left;">Tujuan Pembelajaran (TP)</th>
                        <th style="width:17%; border:1px solid #000; padding:5px; text-align:left;">Profil Lulusan</th>
                        <th style="width:9%; border:1px solid #000; padding:5px;">Alokasi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach((array) ($out['list'] ?? []) as $row)
                        <tr>
                            <td style="border:1px solid #000; padding:5px; text-align:center; font-weight:bold;">{{ $row['alur'] ?? 'ATP '.$loop->iteration }}</td>
                            <td style="border:1px solid #000; padding:5px;">{{ $row['elemen'] ?? '-' }}</td>
                            <td style="border:1px solid #000; padding:5px;">{{ $row['cp_elemen'] ?? '-' }}</td>
                            <td style="border:1px solid #000; padding:5px;">{{ $row['tp'] ?? '-' }}</td>
                            <td style="border:1px solid #000; padding:5px;">{{ $row['p3'] ?? '-' }}</td>
                            <td style="border:1px solid #000; padding:5px; text-align:center;">{{ $row['alokasi'] ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

        {{-- 4. MODUL AJAR / RPM DEEP LEARNING --}}
        @elseif($document->doc_type === 'modul_ajar')
            @php
                $info = (array) ($out['informasi_umum'] ?? []);
                $inti = (array) ($out['komponen_inti'] ?? []);
                $lampiran = (array) ($out['lampiran'] ?? []);
                $lkpd = (array) ($lampiran['lkpd'] ?? []);
                $ases = (array) ($inti['asesmen'] ?? []);
                $pengayaanRem = (array) ($lampiran['pengayaan_remedial'] ?? []);
            @endphp
            <div class="section-banner" style="background:#e2e8f0; border:1px solid #000; padding:4px 8px; font-weight:bold; margin:8px 0 6px 0;">A. INFORMASI UMUM</div>
            <table class="doc-table" style="width:100%; border-collapse:collapse; margin-bottom:10px; font-size:10pt;">
                @foreach([
                    'Nama Penyusun' => $info['penyusun'] ?? $authorName,
                    'Satuan Pendidikan' => $info['institusi'] ?? $schoolName,
                    'Tahun Pelajaran' => $info['tahun'] ?? '-',
                    'Jenjang / Kelas / Fase' => ($info['jenjang'] ?? 'SMA').' / '.($info['kelas_fase'] ?? 'Kelas '.$document->grade.' / Fase '.$document->fase),
                    'Mata Pelajaran' => $info['mapel'] ?? $document->subject_name,
                    'Alokasi Waktu' => $info['alokasi'] ?? ($in['alokasi'] ?? '2 x 45 Menit'),
                    'Model Pembelajaran' => $info['model_pembelajaran'] ?? ($in['model_pembelajaran'] ?? 'CTL + Deep Learning'),
                    'Kompetensi Awal' => $info['kompetensi_awal'] ?? '-',
                    'Dimensi Profil Lulusan' => $info['profil_lulusan'] ?? '-',
                    'Sarana & Prasarana' => $info['sarana'] ?? '-',
                    'Target Peserta Didik' => $info['target_peserta'] ?? 'Peserta didik reguler SMA',
                ] as $label => $value)
                    <tr>
                        <td style="width:28%; border:1px solid #000; padding:4px 6px; font-weight:bold; background:#f8fafc;">{{ $label }}</td>
                        <td style="border:1px solid #000; padding:4px 6px;">{{ $value }}</td>
                    </tr>
                @endforeach
            </table>

            <div class="section-banner" style="background:#e2e8f0; border:1px solid #000; padding:4px 8px; font-weight:bold; margin:10px 0 6px 0;">B. KOMPONEN INTI</div>
            <p style="margin:4px 0 2px 0; font-weight:bold;">1. Tujuan Pembelajaran</p>
            <ul style="margin:2px 0 8px 20px; padding:0;">
                @foreach((array) ($inti['tujuan_pembelajaran'] ?? []) as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>
            <p style="margin:4px 0 2px 0; font-weight:bold;">2. Indikator Ketercapaian Tujuan Pembelajaran (IKTP)</p>
            <ul style="margin:2px 0 8px 20px; padding:0;">
                @foreach((array) ($inti['iktp'] ?? []) as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>
            <p style="margin:4px 0 2px 0; font-weight:bold;">3. Pemahaman Bermakna</p>
            <p style="margin:2px 0 8px 0;">{{ $inti['pemahaman_bermakna'] ?? '-' }}</p>
            <p style="margin:4px 0 2px 0; font-weight:bold;">4. Pertanyaan Pemantik</p>
            <ul style="margin:2px 0 8px 20px; padding:0;">
                @foreach((array) ($inti['pertanyaan_pemantik'] ?? []) as $q)
                    <li>{{ $q }}</li>
                @endforeach
            </ul>
            <p style="margin:4px 0 4px 0; font-weight:bold;">5. Rancangan Asesmen</p>
            <table class="doc-table" style="width:100%; border-collapse:collapse; margin-bottom:10px; font-size:9.5pt;">
                <tr><td style="width:22%; border:1px solid #000; padding:4px 6px; font-weight:bold;">Diagnostik</td><td style="border:1px solid #000; padding:4px 6px;">{{ $ases['diagnostik'] ?? '-' }}</td></tr>
                <tr><td style="border:1px solid #000; padding:4px 6px; font-weight:bold;">Formatif</td><td style="border:1px solid #000; padding:4px 6px;">{{ $ases['formatif'] ?? '-' }}</td></tr>
                <tr><td style="border:1px solid #000; padding:4px 6px; font-weight:bold;">Sumatif</td><td style="border:1px solid #000; padding:4px 6px;">{{ $ases['sumatif'] ?? '-' }}</td></tr>
            </table>
            <p style="margin:4px 0 4px 0; font-weight:bold;">6. Skenario Kegiatan Pembelajaran (Deep Learning)</p>
            <table class="doc-table" style="width:100%; border-collapse:collapse; margin-bottom:10px; font-size:9.5pt;">
                <thead>
                    <tr style="background:#f1f5f9;">
                        <th style="width:26%; border:1px solid #000; padding:5px; text-align:left;">Tahapan Kegiatan</th>
                        <th style="width:60%; border:1px solid #000; padding:5px; text-align:left;">Deskripsi Aktivitas Mindful, Meaningful & Joyful</th>
                        <th style="width:14%; border:1px solid #000; padding:5px;">Waktu</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach((array) ($inti['kegiatan_pembelajaran'] ?? []) as $step)
                        <tr>
                            <td style="border:1px solid #000; padding:5px; font-weight:bold;">{{ $step['tahapan'] ?? '-' }}</td>
                            <td style="border:1px solid #000; padding:5px;">{{ $step['deskripsi'] ?? '-' }}</td>
                            <td style="border:1px solid #000; padding:5px; text-align:center;">{{ $step['alokasi'] ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <table class="doc-table" style="width:100%; border-collapse:collapse; margin-bottom:10px; font-size:9.5pt;">
                <tr>
                    <td style="width:50%; border:1px solid #000; padding:6px;"><strong>Refleksi Guru:</strong><br>{{ $inti['refleksi_guru'] ?? '-' }}</td>
                    <td style="width:50%; border:1px solid #000; padding:6px;"><strong>Refleksi Peserta Didik:</strong><br>{{ $inti['refleksi_siswa'] ?? '-' }}</td>
                </tr>
            </table>

            <div class="section-banner" style="background:#e2e8f0; border:1px solid #000; padding:4px 8px; font-weight:bold; margin:10px 0 6px 0;">C. LAMPIRAN</div>
            @if(! empty($lkpd))
                <div style="border:1px solid #000; padding:8px 10px; margin-bottom:10px; font-size:9.5pt;">
                    <p style="margin:0 0 4px 0; font-weight:bold; text-decoration:underline;">1. {{ $lkpd['judul'] ?? 'Lembar Kerja Peserta Didik (LKPD)' }}</p>
                    <p style="margin:2px 0;"><strong>Tujuan:</strong> {{ $lkpd['tujuan'] ?? '-' }}</p>
                    <p style="margin:2px 0;"><strong>Alat/Bahan:</strong> {{ $lkpd['alat_bahan'] ?? '-' }}</p>
                    @if(! empty($lkpd['langkah']))
                        <p style="margin:4px 0 2px 0;"><strong>Langkah Kerja:</strong></p>
                        <ol style="margin:0 0 4px 18px; padding:0;">
                            @foreach((array) $lkpd['langkah'] as $st)<li>{{ $st }}</li>@endforeach
                        </ol>
                    @endif
                    @if(! empty($lkpd['studi_kasus']))
                        <p style="margin:4px 0;"><strong>Studi Kasus:</strong> {{ $lkpd['studi_kasus'] }}</p>
                    @endif
                    @if(! empty($lkpd['pertanyaan']))
                        <p style="margin:4px 0 2px 0;"><strong>Pertanyaan Diskusi:</strong></p>
                        <ol style="margin:0 0 4px 18px; padding:0;">
                            @foreach((array) $lkpd['pertanyaan'] as $pq)<li>{{ $pq }}</li>@endforeach
                        </ol>
                    @endif
                    @if(! empty($lkpd['kesimpulan']))
                        <p style="margin:4px 0 0 0;"><strong>Simpulan:</strong> {{ $lkpd['kesimpulan'] }}</p>
                    @endif
                </div>
            @endif
            @if(! empty($lampiran['rubrik_penilaian']))
                <p style="margin:4px 0; font-weight:bold;">2. Rubrik Penilaian & Penskoran</p>
                @if(! empty($lampiran['kunci_penskoran']))
                    <p style="margin:2px 0 6px 0; font-size:9.5pt;">{{ $lampiran['kunci_penskoran'] }}</p>
                @endif
                <table class="doc-table" style="width:100%; border-collapse:collapse; margin-bottom:10px; font-size:9pt;">
                    <thead>
                        <tr style="background:#f1f5f9;">
                            <th style="border:1px solid #000; padding:4px; text-align:left;">Aspek</th>
                            <th style="border:1px solid #000; padding:4px; text-align:left;">Sangat Baik</th>
                            <th style="border:1px solid #000; padding:4px; text-align:left;">Baik</th>
                            <th style="border:1px solid #000; padding:4px; text-align:left;">Cukup</th>
                            <th style="border:1px solid #000; padding:4px; text-align:left;">Perlu Bimbingan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach((array) $lampiran['rubrik_penilaian'] as $r)
                            <tr>
                                <td style="border:1px solid #000; padding:4px; font-weight:bold;">{{ $r['aspek'] ?? '-' }}</td>
                                <td style="border:1px solid #000; padding:4px;">{{ $r['sangat_baik'] ?? '-' }}</td>
                                <td style="border:1px solid #000; padding:4px;">{{ $r['baik'] ?? '-' }}</td>
                                <td style="border:1px solid #000; padding:4px;">{{ $r['cukup'] ?? '-' }}</td>
                                <td style="border:1px solid #000; padding:4px;">{{ $r['perlu_bimbingan'] ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
            <table class="doc-table" style="width:100%; border-collapse:collapse; margin-bottom:10px; font-size:9.5pt;">
                <tr><td style="width:24%; border:1px solid #000; padding:4px 6px; font-weight:bold;">Pengayaan</td><td style="border:1px solid #000; padding:4px 6px;">{{ $pengayaanRem['pengayaan'] ?? '-' }}</td></tr>
                <tr><td style="border:1px solid #000; padding:4px 6px; font-weight:bold;">Remedial</td><td style="border:1px solid #000; padding:4px 6px;">{{ $pengayaanRem['remedial'] ?? '-' }}</td></tr>
                <tr><td style="border:1px solid #000; padding:4px 6px; font-weight:bold;">Bahan Bacaan & Media</td><td style="border:1px solid #000; padding:4px 6px;">{{ $lampiran['bahan_bacaan'] ?? '-' }} | {{ $lampiran['media_pembelajaran'] ?? '-' }}</td></tr>
            </table>
            @if(! empty($lampiran['glosarium']))
                <p style="margin:4px 0 2px 0; font-weight:bold;">3. Glosarium</p>
                <ul style="margin:2px 0 8px 20px; padding:0; font-size:9.5pt;">
                    @foreach((array) $lampiran['glosarium'] as $g)<li>{{ $g }}</li>@endforeach
                </ul>
            @endif
            @if(! empty($lampiran['daftar_pustaka']))
                <p style="margin:4px 0 2px 0; font-weight:bold;">4. Daftar Pustaka</p>
                <ul style="margin:2px 0 8px 20px; padding:0; font-size:9.5pt;">
                    @foreach((array) $lampiran['daftar_pustaka'] as $dp)<li>{{ $dp }}</li>@endforeach
                </ul>
            @endif

        {{-- 5. BAHAN AJAR --}}
        @elseif($document->doc_type === 'bahan_ajar')
            @php $idn = (array) ($out['identitas'] ?? []); @endphp
            <div style="text-align:center; font-weight:bold; font-size:11.5pt; margin-bottom:8px;">{{ $out['judul'] ?? $document->title }}</div>
            <table class="doc-table" style="width:100%; border-collapse:collapse; margin-bottom:10px; font-size:10pt;">
                <tr><td style="width:22%; border:1px solid #000; padding:4px 6px; font-weight:bold;">Mata Pelajaran</td><td style="border:1px solid #000; padding:4px 6px;">{{ $idn['mapel'] ?? $document->subject_name }}</td><td style="width:22%; border:1px solid #000; padding:4px 6px; font-weight:bold;">Kelas / Fase</td><td style="border:1px solid #000; padding:4px 6px;">{{ $idn['kelas'] ?? $document->grade }} / {{ $idn['fase'] ?? $document->fase }}</td></tr>
            </table>
            <div class="section-banner" style="background:#e2e8f0; border:1px solid #000; padding:4px 8px; font-weight:bold; margin:8px 0 6px 0;">PENDAHULUAN & PETA KONSEP</div>
            <p style="margin:4px 0 8px 0;">{{ $out['pendahuluan'] ?? '-' }}</p>
            <ul style="margin:2px 0 10px 20px; padding:0;">
                @foreach((array) ($out['peta_konsep'] ?? []) as $pk)<li>{{ $pk }}</li>@endforeach
            </ul>
            <div class="section-banner" style="background:#e2e8f0; border:1px solid #000; padding:4px 8px; font-weight:bold; margin:8px 0 6px 0;">URAIAN MATERI MENDALAM</div>
            @foreach((array) ($out['uraian_materi'] ?? []) as $sub)
                <p style="margin:6px 0 2px 0; font-weight:bold;">{{ $sub['sub_judul'] ?? 'Sub Materi' }}</p>
                <p style="margin:0 0 8px 0; text-align:justify;">{{ $sub['isi'] ?? '-' }}</p>
            @endforeach
            <div class="section-banner" style="background:#e2e8f0; border:1px solid #000; padding:4px 8px; font-weight:bold; margin:8px 0 6px 0;">RANGKUMAN & LATIHAN PEMAHAMAN</div>
            <p style="margin:4px 0 8px 0;">{{ $out['rangkuman'] ?? '-' }}</p>
            <ol style="margin:2px 0 10px 20px; padding:0;">
                @foreach((array) ($out['latihan'] ?? []) as $lat)<li>{{ $lat }}</li>@endforeach
            </ol>

        {{-- 6. LKPD --}}
        @elseif($document->doc_type === 'lkpd')
            @php
                $idn = (array) ($out['identitas'] ?? []);
                $akt = (array) ($out['aktivitas_pembelajaran'] ?? []);
            @endphp
            <div style="text-align:center; font-weight:bold; font-size:11.5pt; margin-bottom:8px;">{{ $out['judul'] ?? $document->title }}</div>
            <table class="doc-table" style="width:100%; border-collapse:collapse; margin-bottom:10px; font-size:9.5pt;">
                <tr><td style="width:24%; border:1px solid #000; padding:4px 6px; font-weight:bold;">Mata Pelajaran</td><td style="width:26%; border:1px solid #000; padding:4px 6px;">{{ $idn['mapel'] ?? $document->subject_name }}</td><td style="width:24%; border:1px solid #000; padding:4px 6px; font-weight:bold;">Nama Kelompok / Siswa</td><td style="width:26%; border:1px solid #000; padding:4px 6px;">............................................</td></tr>
                <tr><td style="border:1px solid #000; padding:4px 6px; font-weight:bold;">Kelas / Fase / Waktu</td><td style="border:1px solid #000; padding:4px 6px;">{{ $idn['kelas'] ?? $document->grade }} / {{ $idn['fase'] ?? $document->fase }} ({{ $idn['alokasi'] ?? '2 x 45 Menit' }})</td><td style="border:1px solid #000; padding:4px 6px; font-weight:bold;">Tanggal Pelaksanaan</td><td style="border:1px solid #000; padding:4px 6px;">............................................</td></tr>
            </table>
            <p style="margin:4px 0 2px 0; font-weight:bold;">A. Petunjuk Belajar</p>
            <ol style="margin:2px 0 8px 20px; padding:0;">
                @foreach((array) ($out['petunjuk_belajar'] ?? []) as $pb)<li>{{ $pb }}</li>@endforeach
            </ol>
            <p style="margin:4px 0 2px 0; font-weight:bold;">B. Ringkasan Materi</p>
            <p style="margin:2px 0 8px 0;">{{ $out['deskripsi_materi'] ?? '-' }}</p>
            <p style="margin:4px 0 2px 0; font-weight:bold;">C. Alur Aktivitas Pembelajaran</p>
            <p style="margin:2px 0 6px 0;"><em>Stimulus Awal:</em> {{ $akt['awal'] ?? '-' }}</p>
            @foreach((array) ($akt['inti'] ?? []) as $ak)
                <div style="border:1px solid #000; padding:6px 8px; margin-bottom:6px;">
                    <strong>{{ $ak['judul_kegiatan'] ?? 'Aktivitas' }}</strong><br>
                    {{ $ak['deskripsi'] ?? '-' }}
                </div>
            @endforeach
            <p style="margin:4px 0 2px 0; font-weight:bold;">D. Pertanyaan & Tugas Analisis</p>
            <ol style="margin:2px 0 10px 20px; padding:0;">
                @foreach((array) ($out['tugas_pertanyaan'] ?? []) as $tpq)
                    <li style="margin-bottom:14px;"><strong>[{{ $tpq['jenis'] ?? 'Tugas' }}]</strong> {{ $tpq['soal'] ?? '-' }}</li>
                @endforeach
            </ol>
            @if(! empty($out['penilaian_guru']))
                <p style="margin:4px 0 2px 0; font-weight:bold;">E. Rubrik Penilaian Guru</p>
                <table class="doc-table" style="width:100%; border-collapse:collapse; margin-bottom:10px; font-size:9.5pt;">
                    <thead><tr style="background:#f1f5f9;"><th style="border:1px solid #000; padding:4px;">Aspek Penilaian</th><th style="border:1px solid #000; padding:4px;">Teknik</th><th style="border:1px solid #000; padding:4px;">Keterkaitan TP</th></tr></thead>
                    <tbody>
                        @foreach((array) $out['penilaian_guru'] as $pg)
                            <tr><td style="border:1px solid #000; padding:4px;">{{ $pg['aspek'] ?? '-' }}</td><td style="border:1px solid #000; padding:4px;">{{ $pg['teknik'] ?? '-' }}</td><td style="border:1px solid #000; padding:4px;">{{ $pg['keterkaitan'] ?? '-' }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

        {{-- 7. PROGRAM ASESMEN --}}
        @elseif($document->doc_type === 'program_asesmen')
            @php
                $idn = (array) ($out['identitas'] ?? []);
                $tjp = (array) ($out['tujuan_prinsip'] ?? []);
                $jns = (array) ($out['jenis_teknik'] ?? []);
                $kktpMek = (array) ($out['kktp_mekanisme'] ?? []);
                $pel = (array) ($out['pelaporan_tindak_lanjut'] ?? []);
            @endphp
            <table class="doc-table" style="width:100%; border-collapse:collapse; margin-bottom:10px; font-size:9.5pt;">
                <tr><td style="width:24%; border:1px solid #000; padding:4px 6px; font-weight:bold;">Mata Pelajaran</td><td style="border:1px solid #000; padding:4px 6px;">{{ $idn['mapel'] ?? $document->subject_name }}</td><td style="width:24%; border:1px solid #000; padding:4px 6px; font-weight:bold;">Fase / Kelas</td><td style="border:1px solid #000; padding:4px 6px;">{{ $idn['fase_kelas'] ?? 'Fase '.$document->fase.' / Kelas '.$document->grade }}</td></tr>
                <tr><td style="border:1px solid #000; padding:4px 6px; font-weight:bold;">Semester / Tahun</td><td style="border:1px solid #000; padding:4px 6px;">Semester {{ $idn['semester'] ?? $document->semester }} / {{ $idn['tahun'] ?? '-' }}</td><td style="border:1px solid #000; padding:4px 6px; font-weight:bold;">Penyusun</td><td style="border:1px solid #000; padding:4px 6px;">{{ $idn['guru'] ?? $authorName }}</td></tr>
            </table>
            <div class="section-banner" style="background:#e2e8f0; border:1px solid #000; padding:4px 8px; font-weight:bold; margin:8px 0 6px 0;">A. TUJUAN & PRINSIP DEEP LEARNING</div>
            <p style="margin:2px 0;"><strong>Tujuan:</strong> {{ $tjp['tujuan'] ?? '-' }}</p>
            <ul style="margin:4px 0 8px 20px; padding:0; font-size:9.5pt;">
                <li><strong>Joyful:</strong> {{ $tjp['prinsip_joyful'] ?? '-' }}</li>
                <li><strong>Meaningful:</strong> {{ $tjp['prinsip_meaningful'] ?? '-' }}</li>
                <li><strong>Mindful:</strong> {{ $tjp['prinsip_mindful'] ?? '-' }}</li>
            </ul>
            <div class="section-banner" style="background:#e2e8f0; border:1px solid #000; padding:4px 8px; font-weight:bold; margin:8px 0 6px 0;">B. JENIS, KKTP & TINDAK LANJUT</div>
            <table class="doc-table" style="width:100%; border-collapse:collapse; margin-bottom:10px; font-size:9.5pt;">
                <tr><td style="width:26%; border:1px solid #000; padding:4px 6px; font-weight:bold;">Diagnostik</td><td style="border:1px solid #000; padding:4px 6px;">{{ $jns['diagnostik'] ?? '-' }}</td></tr>
                <tr><td style="border:1px solid #000; padding:4px 6px; font-weight:bold;">Formatif</td><td style="border:1px solid #000; padding:4px 6px;">{{ $jns['formatif'] ?? '-' }}</td></tr>
                <tr><td style="border:1px solid #000; padding:4px 6px; font-weight:bold;">Sumatif</td><td style="border:1px solid #000; padding:4px 6px;">{{ $jns['sumatif'] ?? '-' }}</td></tr>
                <tr><td style="border:1px solid #000; padding:4px 6px; font-weight:bold;">KKTP & Pengolahan</td><td style="border:1px solid #000; padding:4px 6px;">{{ $kktpMek['kktp'] ?? '-' }} {{ $kktpMek['pengolahan_nilai'] ?? '' }}</td></tr>
                <tr><td style="border:1px solid #000; padding:4px 6px; font-weight:bold;">Pelaporan & Remedial</td><td style="border:1px solid #000; padding:4px 6px;">{{ $pel['pelaporan'] ?? '-' }} ({{ $pel['remedial'] ?? '-' }})</td></tr>
            </table>
            <div class="section-banner" style="background:#e2e8f0; border:1px solid #000; padding:4px 8px; font-weight:bold; margin:8px 0 6px 0;">C. TABEL JADWAL PROGRAM ASESMEN</div>
            <table class="doc-table" style="width:100%; border-collapse:collapse; margin-bottom:10px; font-size:9.5pt;">
                <thead><tr style="background:#f1f5f9;"><th style="width:6%; border:1px solid #000; padding:4px;">No</th><th style="border:1px solid #000; padding:4px; text-align:left;">Lingkup Materi</th><th style="border:1px solid #000; padding:4px;">Jenis</th><th style="border:1px solid #000; padding:4px;">Teknik</th><th style="border:1px solid #000; padding:4px;">Instrumen</th><th style="border:1px solid #000; padding:4px;">Waktu</th></tr></thead>
                <tbody>
                    @foreach((array) ($out['tabel_program'] ?? []) as $row)
                        <tr><td style="border:1px solid #000; padding:4px; text-align:center;">{{ $row['no'] ?? $loop->iteration }}</td><td style="border:1px solid #000; padding:4px;">{{ $row['materi'] ?? '-' }}</td><td style="border:1px solid #000; padding:4px; text-align:center;">{{ $row['jenis'] ?? '-' }}</td><td style="border:1px solid #000; padding:4px;">{{ $row['teknik'] ?? '-' }}</td><td style="border:1px solid #000; padding:4px;">{{ $row['instrumen'] ?? '-' }}</td><td style="border:1px solid #000; padding:4px;">{{ $row['waktu'] ?? '-' }}</td></tr>
                    @endforeach
                </tbody>
            </table>

        {{-- 8. KKTP --}}
        @elseif($document->doc_type === 'kktp')
            @php
                $idn = (array) ($out['identitas'] ?? []);
                $ind = (array) ($out['indikator_aspek'] ?? []);
                $tl = (array) ($out['tindak_lanjut'] ?? []);
            @endphp
            <table class="doc-table" style="width:100%; border-collapse:collapse; margin-bottom:10px; font-size:9.5pt;">
                <tr><td style="width:24%; border:1px solid #000; padding:4px 6px; font-weight:bold;">Mata Pelajaran</td><td style="border:1px solid #000; padding:4px 6px;">{{ $idn['mapel'] ?? $document->subject_name }}</td><td style="width:24%; border:1px solid #000; padding:4px 6px; font-weight:bold;">Kelas / Semester</td><td style="border:1px solid #000; padding:4px 6px;">{{ $idn['kelas_semester'] ?? 'Kelas '.$document->grade.' / Smt '.$document->semester }}</td></tr>
                <tr><td style="border:1px solid #000; padding:4px 6px; font-weight:bold;">Tujuan Pembelajaran</td><td colspan="3" style="border:1px solid #000; padding:4px 6px;">{{ $idn['tp'] ?? ($in['tp'] ?? '-') }}</td></tr>
            </table>
            <p style="margin:4px 0;"><strong>Kriteria Ketuntasan:</strong> {{ $out['kriteria_ketuntasan'] ?? '-' }}</p>
            <table class="doc-table" style="width:100%; border-collapse:collapse; margin:8px 0 10px 0; font-size:9.5pt;">
                <tr><td style="width:24%; border:1px solid #000; padding:4px 6px; font-weight:bold;">Aspek Pengetahuan</td><td style="border:1px solid #000; padding:4px 6px;">{{ $ind['pengetahuan'] ?? '-' }}</td></tr>
                <tr><td style="border:1px solid #000; padding:4px 6px; font-weight:bold;">Aspek Keterampilan</td><td style="border:1px solid #000; padding:4px 6px;">{{ $ind['keterampilan'] ?? '-' }}</td></tr>
                <tr><td style="border:1px solid #000; padding:4px 6px; font-weight:bold;">Aspek Sikap</td><td style="border:1px solid #000; padding:4px 6px;">{{ $ind['sikap'] ?? '-' }}</td></tr>
            </table>
            <div class="section-banner" style="background:#e2e8f0; border:1px solid #000; padding:4px 8px; font-weight:bold; margin:8px 0 6px 0;">INTERVAL NILAI & DESKRIPSI KETERCAPAIAN</div>
            <table class="doc-table" style="width:100%; border-collapse:collapse; margin-bottom:10px; font-size:9.5pt;">
                <thead><tr style="background:#f1f5f9;"><th style="width:20%; border:1px solid #000; padding:4px; text-align:left;">Predikat</th><th style="width:16%; border:1px solid #000; padding:4px;">Rentang Nilai</th><th style="border:1px solid #000; padding:4px; text-align:left;">Deskripsi & Tindak Lanjut</th></tr></thead>
                <tbody>
                    @foreach((array) ($out['interval_nilai'] ?? []) as $iv)
                        <tr><td style="border:1px solid #000; padding:4px; font-weight:bold;">{{ $iv['level'] ?? '-' }}</td><td style="border:1px solid #000; padding:4px; text-align:center; font-weight:bold;">{{ $iv['rentang'] ?? '-' }}</td><td style="border:1px solid #000; padding:4px;">{{ $iv['deskripsi'] ?? '-' }}</td></tr>
                    @endforeach
                </tbody>
            </table>
            <p style="margin:4px 0; font-size:9.5pt;"><strong>Remedial:</strong> {{ $tl['remedial'] ?? '-' }} | <strong>Pengayaan:</strong> {{ $tl['pengayaan'] ?? '-' }}</p>

        {{-- 9. BANK SOAL & KISI-KISI AI + KARTU SOAL --}}
        @elseif($document->doc_type === 'bank_soal')
            @php $idn = (array) ($out['identitas'] ?? []); @endphp
            <table class="doc-table" style="width:100%; border-collapse:collapse; margin-bottom:10px; font-size:9.5pt;">
                <tr><td style="width:22%; border:1px solid #000; padding:4px 6px; font-weight:bold;">Mata Pelajaran</td><td style="border:1px solid #000; padding:4px 6px;">{{ $idn['mapel'] ?? $document->subject_name }}</td><td style="width:22%; border:1px solid #000; padding:4px 6px; font-weight:bold;">Kelas / Fase</td><td style="border:1px solid #000; padding:4px 6px;">Kelas {{ $idn['kelas'] ?? $document->grade }} / Fase {{ $idn['fase'] ?? $document->fase }}</td></tr>
                <tr><td style="border:1px solid #000; padding:4px 6px; font-weight:bold;">Taksonomi & Karakter</td><td style="border:1px solid #000; padding:4px 6px;">{{ $idn['taksonomi'] ?? '-' }} ({{ $idn['karakter'] ?? 'HOTS' }})</td><td style="border:1px solid #000; padding:4px 6px; font-weight:bold;">Penyusun</td><td style="border:1px solid #000; padding:4px 6px;">{{ $idn['penyusun'] ?? $authorName }}</td></tr>
            </table>

            @if(! empty($out['kisi_kisi']))
                <div class="section-banner" style="background:#e2e8f0; border:1px solid #000; padding:4px 8px; font-weight:bold; margin:8px 0 6px 0;">BAGIAN I: KISI-KISI PENULISAN SOAL</div>
                <table class="doc-table" style="width:100%; border-collapse:collapse; margin-bottom:10px; font-size:9pt;">
                    <thead><tr style="background:#f1f5f9;"><th style="border:1px solid #000; padding:4px;">No</th><th style="border:1px solid #000; padding:4px; text-align:left;">TP</th><th style="border:1px solid #000; padding:4px; text-align:left;">Indikator Soal</th><th style="border:1px solid #000; padding:4px;">Level</th><th style="border:1px solid #000; padding:4px;">Bentuk</th><th style="border:1px solid #000; padding:4px;">No Soal</th></tr></thead>
                    <tbody>
                        @foreach((array) $out['kisi_kisi'] as $kr)
                            <tr><td style="border:1px solid #000; padding:4px; text-align:center;">{{ $kr['no'] ?? $loop->iteration }}</td><td style="border:1px solid #000; padding:4px;">{{ $kr['tp'] ?? '-' }}</td><td style="border:1px solid #000; padding:4px;">{{ $kr['indikator'] ?? '-' }}</td><td style="border:1px solid #000; padding:4px; text-align:center;">{{ $kr['level'] ?? '-' }}</td><td style="border:1px solid #000; padding:4px;">{{ $kr['bentuk'] ?? '-' }}</td><td style="border:1px solid #000; padding:4px; text-align:center;">{{ $kr['no_soal'] ?? '-' }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            <div class="section-banner" style="background:#e2e8f0; border:1px solid #000; padding:4px 8px; font-weight:bold; margin:10px 0 6px 0;">BAGIAN II: NASKAH SOAL PESERTA DIDIK</div>
            @if(! empty($out['petunjuk_umum']))
                <p style="margin:2px 0; font-weight:bold; font-size:9.5pt;">Petunjuk Umum:</p>
                <ol style="margin:0 0 8px 20px; padding:0; font-size:9.5pt;">
                    @foreach((array) $out['petunjuk_umum'] as $pu)<li>{{ $pu }}</li>@endforeach
                </ol>
            @endif

            @foreach((array) ($out['parts'] ?? []) as $pIdx => $part)
                <p style="margin:8px 0 2px 0; font-weight:bold; font-size:10.5pt;">{{ chr(65 + $pIdx) }}. {{ $part['jenis'] ?? 'Soal' }}</p>
                @if(! empty($part['instruksi']))
                    <p style="margin:0 0 6px 0; font-style:italic; font-size:9.5pt;">{{ $part['instruksi'] }}</p>
                @endif
                @foreach((array) ($part['soal'] ?? []) as $s)
                    <div style="margin-bottom:8px; font-size:10pt;">
                        @if(! empty($s['stimulus']))
                            <div style="border-left:3px solid #64748b; padding:4px 8px; margin-bottom:4px; background:#f8fafc; font-size:9.5pt;">{{ $s['stimulus'] }}</div>
                        @endif
                        <p style="margin:0 0 3px 0;"><strong>{{ $s['nomor'] ?? $loop->iteration }}.</strong> {{ $s['pertanyaan'] ?? '-' }}</p>
                        @if(! empty($s['opsi']))
                            <ul style="list-style:none; margin:0 0 0 18px; padding:0;">
                                @foreach((array) $s['opsi'] as $opt)<li>{{ $opt }}</li>@endforeach
                            </ul>
                        @endif
                    </div>
                @endforeach
            @endforeach

            <div class="section-banner" style="background:#e2e8f0; border:1px solid #000; padding:4px 8px; font-weight:bold; margin:10px 0 6px 0;">BAGIAN III: KUNCI JAWABAN & PEMBAHASAN</div>
            <table class="doc-table" style="width:100%; border-collapse:collapse; margin-bottom:10px; font-size:9.5pt;">
                <thead><tr style="background:#f1f5f9;"><th style="width:8%; border:1px solid #000; padding:4px;">No</th><th style="width:20%; border:1px solid #000; padding:4px;">Kunci Jawaban</th><th style="border:1px solid #000; padding:4px; text-align:left;">Pembahasan / Pedoman Penskoran</th></tr></thead>
                <tbody>
                    @foreach((array) ($out['parts'] ?? []) as $part)
                        @foreach((array) ($part['soal'] ?? []) as $s)
                            <tr><td style="border:1px solid #000; padding:4px; text-align:center; font-weight:bold;">{{ $s['nomor'] ?? '-' }}</td><td style="border:1px solid #000; padding:4px; font-weight:bold;">{{ $s['kunci'] ?? '-' }}</td><td style="border:1px solid #000; padding:4px;">{{ $s['pembahasan'] ?? '-' }}</td></tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>

            @if(! empty($out['kartu_soal']))
                <div class="section-banner" style="background:#e2e8f0; border:1px solid #000; padding:4px 8px; font-weight:bold; margin:10px 0 6px 0;">BAGIAN IV: KARTU SOAL PENILAIAN</div>
                @foreach((array) $out['kartu_soal'] as $ks)
                    <table class="doc-table" style="width:100%; border-collapse:collapse; margin-bottom:10px; font-size:9pt; page-break-inside: avoid;">
                        <thead>
                            <tr style="background:#e2e8f0;">
                                <th style="width:22%; border:1px solid #000; padding:4px 6px; text-align:left;">KARTU SOAL NO. {{ $ks['no_soal'] ?? $loop->iteration }}</th>
                                <th style="width:28%; border:1px solid #000; padding:4px 6px; text-align:left;">Bentuk: {{ $ks['bentuk'] ?? '-' }}</th>
                                <th style="width:30%; border:1px solid #000; padding:4px 6px; text-align:left;">Level: {{ $ks['level'] ?? '-' }}</th>
                                <th style="width:20%; border:1px solid #000; padding:4px 6px; text-align:center;">Skor Maks: {{ $ks['skor_maks'] ?? (str_contains((string) ($ks['bentuk'] ?? ''), 'Uraian') ? 10 : 2) }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if(! empty($ks['elemen_cp']) || ! empty($ks['cp_tp']))
                                <tr>
                                    <td style="border:1px solid #000; padding:4px 6px; font-weight:bold; background:#f8fafc;">Elemen &amp; CP / TP</td>
                                    <td colspan="3" style="border:1px solid #000; padding:4px 6px;">@if(! empty($ks['elemen_cp']))<strong>[{{ $ks['elemen_cp'] }}]</strong> @endif{{ $ks['cp_tp'] ?? '-' }}</td>
                                </tr>
                            @endif
                            <tr>
                                <td style="border:1px solid #000; padding:4px 6px; font-weight:bold; background:#f8fafc;">Materi &amp; Indikator</td>
                                <td colspan="3" style="border:1px solid #000; padding:4px 6px;">{{ $ks['materi'] ?? '-' }} &mdash; {{ $ks['indikator'] ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td colspan="4" style="border:1px solid #000; padding:5px 6px;">
                                    @if(! empty($ks['stimulus']))
                                        <div style="border-left:3px solid #64748b; padding:3px 7px; margin-bottom:4px; background:#f8fafc; font-size:8.5pt;">{{ $ks['stimulus'] }}</div>
                                    @endif
                                    <div><strong>Rumusan Butir Soal:</strong> {{ $ks['uraian_soal'] ?? '-' }}</div>
                                    @if(! empty($ks['opsi']))
                                        <ul style="list-style:none; margin:2px 0 0 14px; padding:0;">
                                            @foreach((array) $ks['opsi'] as $op)<li>{{ $op }}</li>@endforeach
                                        </ul>
                                    @endif
                                </td>
                            </tr>
                            <tr style="background:#f8fafc;">
                                <td style="border:1px solid #000; padding:4px 6px; font-weight:bold;">Kunci &amp; Penskoran</td>
                                <td colspan="3" style="border:1px solid #000; padding:4px 6px;">
                                    <strong>Kunci:</strong> {{ $ks['kunci'] ?? '-' }}
                                    @if(! empty($ks['pembahasan']))
                                        <br><strong>Pedoman / Pembahasan:</strong> {{ $ks['pembahasan'] }}
                                    @endif
                                </td>
                            </tr>
                            @if(! empty($ks['sumber_materi']))
                                <tr>
                                    <td style="border:1px solid #000; padding:4px 6px; font-weight:bold; background:#f8fafc;">Sumber Materi</td>
                                    <td colspan="3" style="border:1px solid #000; padding:4px 6px;">{{ $ks['sumber_materi'] }}</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                @endforeach
            @endif

        {{-- 10. KISI-KISI PENULISAN SOAL --}}
        @elseif($document->doc_type === 'kisi_kisi')
            @php $idn = (array) ($out['identitas'] ?? []); @endphp
            <table class="doc-table" style="width:100%; border-collapse:collapse; margin-bottom:10px; font-size:9.5pt;">
                <tr><td style="width:22%; border:1px solid #000; padding:4px 6px; font-weight:bold;">Mata Pelajaran</td><td style="border:1px solid #000; padding:4px 6px;">{{ $idn['mapel'] ?? $document->subject_name }}</td><td style="width:22%; border:1px solid #000; padding:4px 6px; font-weight:bold;">Kelas / Fase</td><td style="border:1px solid #000; padding:4px 6px;">{{ $idn['kelas'] ?? $document->grade }} / {{ $idn['fase'] ?? $document->fase }}</td></tr>
                <tr><td style="border:1px solid #000; padding:4px 6px; font-weight:bold;">Topik / Materi</td><td style="border:1px solid #000; padding:4px 6px;">{{ $idn['topik'] ?? ($in['topic'] ?? '-') }}</td><td style="border:1px solid #000; padding:4px 6px; font-weight:bold;">Jumlah Soal</td><td style="border:1px solid #000; padding:4px 6px;">{{ $idn['jumlah_soal'] ?? '-' }} Butir</td></tr>
            </table>
            <table class="doc-table" style="width:100%; border-collapse:collapse; margin-bottom:10px; font-size:9.5pt;">
                <thead><tr style="background:#f1f5f9;"><th style="border:1px solid #000; padding:4px;">No</th><th style="border:1px solid #000; padding:4px; text-align:left;">KD / TP</th><th style="border:1px solid #000; padding:4px; text-align:left;">Materi</th><th style="border:1px solid #000; padding:4px; text-align:left;">Indikator Soal</th><th style="border:1px solid #000; padding:4px;">Level</th><th style="border:1px solid #000; padding:4px;">Bentuk</th><th style="border:1px solid #000; padding:4px;">No Soal</th></tr></thead>
                <tbody>
                    @foreach((array) ($out['tabel'] ?? []) as $row)
                        <tr><td style="border:1px solid #000; padding:4px; text-align:center;">{{ $row['no'] ?? $loop->iteration }}</td><td style="border:1px solid #000; padding:4px;">{{ $row['kd_tp'] ?? '-' }}</td><td style="border:1px solid #000; padding:4px;">{{ $row['materi'] ?? '-' }}</td><td style="border:1px solid #000; padding:4px;">{{ $row['indikator'] ?? '-' }}</td><td style="border:1px solid #000; padding:4px; text-align:center;">{{ $row['level'] ?? '-' }}</td><td style="border:1px solid #000; padding:4px;">{{ $row['bentuk'] ?? '-' }}</td><td style="border:1px solid #000; padding:4px; text-align:center;">{{ $row['no_soal'] ?? '-' }}</td></tr>
                    @endforeach
                </tbody>
            </table>

        {{-- 10B. KARTU SOAL PENILAIAN RESMI --}}
        @elseif($document->doc_type === 'kartu_soal')
            @php $idn = (array) ($out['identitas'] ?? []); @endphp
            <table class="doc-table" style="width:100%; border-collapse:collapse; margin-bottom:10px; font-size:9.5pt;">
                <tr><td style="width:22%; border:1px solid #000; padding:4px 6px; font-weight:bold;">Mata Pelajaran</td><td style="width:28%; border:1px solid #000; padding:4px 6px;">{{ $idn['mapel'] ?? $document->subject_name }}</td><td style="width:22%; border:1px solid #000; padding:4px 6px; font-weight:bold;">Kelas / Fase</td><td style="width:28%; border:1px solid #000; padding:4px 6px;">Kelas {{ $idn['kelas'] ?? $document->grade }} / Fase {{ $idn['fase'] ?? $document->fase }}</td></tr>
                <tr><td style="border:1px solid #000; padding:4px 6px; font-weight:bold;">Kurikulum / Smt</td><td style="border:1px solid #000; padding:4px 6px;">{{ $idn['kurikulum'] ?? 'Kurikulum Merdeka' }} / Smt {{ $idn['semester'] ?? $document->semester }}</td><td style="border:1px solid #000; padding:4px 6px; font-weight:bold;">Penyusun</td><td style="border:1px solid #000; padding:4px 6px;">{{ $idn['penyusun'] ?? $authorName }}</td></tr>
                @if(! empty($idn['sumber_referensi']))
                    <tr><td style="border:1px solid #000; padding:4px 6px; font-weight:bold;">Sumber Referensi</td><td colspan="3" style="border:1px solid #000; padding:4px 6px;">{{ $idn['sumber_referensi'] }}</td></tr>
                @endif
            </table>

            @forelse((array) ($out['kartu'] ?? []) as $card)
                <table class="doc-table" style="width:100%; border-collapse:collapse; margin-bottom:12px; font-size:9.5pt; page-break-inside: avoid;">
                    <thead>
                        <tr style="background:#e2e8f0;">
                            <th style="width:22%; border:1px solid #000; padding:5px 6px; text-align:left;">KARTU SOAL NO. {{ $card['nomor_soal'] ?? $loop->iteration }}</th>
                            <th style="width:28%; border:1px solid #000; padding:5px 6px; text-align:left;">Bentuk: {{ $card['bentuk_soal'] ?? 'Pilihan Ganda' }}</th>
                            <th style="width:30%; border:1px solid #000; padding:5px 6px; text-align:left;">Level: {{ $card['level_kognitif'] ?? 'L2' }}</th>
                            <th style="width:20%; border:1px solid #000; padding:5px 6px; text-align:center;">Skor Maks: {{ $card['skor_maks'] ?? 2 }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td style="border:1px solid #000; padding:4px 6px; font-weight:bold; background:#f8fafc;">Elemen &amp; CP / TP</td>
                            <td colspan="3" style="border:1px solid #000; padding:4px 6px;">@if(! empty($card['elemen_cp']))<strong>[{{ $card['elemen_cp'] }}]</strong> @endif{{ $card['cp_tp'] ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td style="border:1px solid #000; padding:4px 6px; font-weight:bold; background:#f8fafc;">Materi Pokok</td>
                            <td colspan="3" style="border:1px solid #000; padding:4px 6px;">{{ $card['materi'] ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td style="border:1px solid #000; padding:4px 6px; font-weight:bold; background:#f8fafc;">Indikator Soal</td>
                            <td colspan="3" style="border:1px solid #000; padding:4px 6px;">{{ $card['indikator_soal'] ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td colspan="4" style="border:1px solid #000; padding:7px 8px;">
                                <div style="font-weight:bold; margin-bottom:4px;">Rumusan Butir Soal:</div>
                                @if(! empty($card['stimulus']))
                                    <div style="border-left:3px solid #64748b; padding:4px 8px; margin-bottom:6px; background:#f8fafc; font-size:9pt;">{{ $card['stimulus'] }}</div>
                                @endif
                                <div style="margin-bottom:4px;">{{ $card['rumusan_soal'] ?? '-' }}</div>
                                @if(! empty($card['opsi']))
                                    <ul style="list-style:none; margin:3px 0 0 14px; padding:0;">
                                        @foreach((array) $card['opsi'] as $op)
                                            <li>{{ $op }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </td>
                        </tr>
                        <tr style="background:#f8fafc;">
                            <td style="border:1px solid #000; padding:4px 6px; font-weight:bold;">Kunci &amp; Penskoran</td>
                            <td colspan="3" style="border:1px solid #000; padding:4px 6px;">
                                <strong>Kunci:</strong> {{ $card['kunci_jawaban'] ?? '-' }}
                                @if(! empty($card['pedoman_penskoran']))
                                    <br><strong>Pedoman / Pembahasan:</strong> {{ $card['pedoman_penskoran'] }}
                                @endif
                            </td>
                        </tr>
                        @if(! empty($card['sumber_materi']))
                            <tr>
                                <td style="border:1px solid #000; padding:4px 6px; font-weight:bold; background:#f8fafc;">Sumber Materi</td>
                                <td colspan="3" style="border:1px solid #000; padding:4px 6px;">{{ $card['sumber_materi'] }}</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            @empty
                <p style="font-size:9.5pt;">Belum ada butir Kartu Soal.</p>
            @endforelse

        {{-- 11. KOKURIKULER KESISWAAN (BAGIAN A - K) --}}
        @elseif($document->doc_type === 'kokurikuler')
            @php
                $info = (array) ($out['informasi_umum'] ?? []);
                $desc = (array) ($out['deskripsi'] ?? []);
                $refl = (array) ($out['refleksi'] ?? []);
            @endphp
            <div class="section-banner" style="background:#e2e8f0; border:1px solid #000; padding:4px 8px; font-weight:bold; margin:8px 0 6px 0;">A. INFORMASI UMUM KEGIATAN KOKURIKULER</div>
            <table class="doc-table" style="width:100%; border-collapse:collapse; margin-bottom:10px; font-size:9.5pt;">
                @foreach([
                    'Nama / Judul Kegiatan' => $info['nama_kegiatan'] ?? $document->title,
                    'Model Kokurikuler' => $info['model_kokurikuler'] ?? ($in['model_kokurikuler'] ?? '-'),
                    'Sumber Kegiatan Kesiswaan' => $info['sumber_kesiswaan'] ?? ($in['kesiswaan_activities_text'] ?? '-'),
                    'Keterkaitan Mata Pelajaran' => $info['keterkaitan_mapel'] ?? $document->subject_name,
                    'Kelas / Fase / Jenjang' => ($info['kelas_fase'] ?? 'Kelas '.$document->grade.' / Fase '.$document->fase).' ('.($info['jenjang'] ?? 'SMA').')',
                    'Waktu Pelaksanaan' => $info['waktu'] ?? 'Semester '.$document->semester,
                    'Dimensi Profil Lulusan' => $info['profil_lulusan'] ?? '-',
                    'Nilai Karakter & Keteladanan' => ($info['nilai_karakter'] ?? '-').(! empty($info['tema_cinta']) ? ' — '.$info['tema_cinta'] : ''),
                    'Target Peserta Didik' => $info['target_peserta'] ?? 'Peserta didik '.$schoolName,
                    'Sarana & Media' => $info['sarana'] ?? '-',
                ] as $label => $value)
                    <tr><td style="width:28%; border:1px solid #000; padding:4px 6px; font-weight:bold; background:#f8fafc;">{{ $label }}</td><td style="border:1px solid #000; padding:4px 6px;">{{ $value }}</td></tr>
                @endforeach
            </table>

            <div class="section-banner" style="background:#e2e8f0; border:1px solid #000; padding:4px 8px; font-weight:bold; margin:8px 0 6px 0;">B. DESKRIPSI & RELEVANSI KEHIDUPAN NYATA</div>
            <p style="margin:2px 0;"><strong>Latar Belakang:</strong> {{ $desc['latar_belakang'] ?? '-' }}</p>
            <p style="margin:2px 0;"><strong>Keterkaitan Pembelajaran Lintas Mapel:</strong> {{ $desc['keterkaitan_pembelajaran'] ?? '-' }}</p>
            <p style="margin:2px 0 8px 0;"><strong>Relevansi Kehidupan Nyata:</strong> {{ $desc['relevansi_kehidupan'] ?? '-' }}</p>

            <div class="section-banner" style="background:#e2e8f0; border:1px solid #000; padding:4px 8px; font-weight:bold; margin:8px 0 6px 0;">C. TUJUAN KEGIATAN</div>
            <ol style="margin:2px 0 8px 20px; padding:0; font-size:9.5pt;">
                @foreach((array) ($out['tujuan'] ?? []) as $t)<li>{{ $t }}</li>@endforeach
            </ol>

            <div class="section-banner" style="background:#e2e8f0; border:1px solid #000; padding:4px 8px; font-weight:bold; margin:8px 0 6px 0;">D. CAPAIAN KOKURIKULER</div>
            <ul style="margin:2px 0 8px 20px; padding:0; font-size:9.5pt;">
                @foreach((array) ($out['capaian'] ?? []) as $c)<li>{{ $c }}</li>@endforeach
            </ul>

            <div class="section-banner" style="background:#e2e8f0; border:1px solid #000; padding:4px 8px; font-weight:bold; margin:8px 0 6px 0;">E. BENTUK & METODE KEGIATAN</div>
            <p style="margin:2px 0 8px 0; font-size:9.5pt;">{{ $out['bentuk_kegiatan'] ?? '-' }}</p>

            <div class="section-banner" style="background:#e2e8f0; border:1px solid #000; padding:4px 8px; font-weight:bold; margin:8px 0 6px 0;">F. ALUR & TAHAPAN PELAKSANAAN KEGIATAN</div>
            <table class="doc-table" style="width:100%; border-collapse:collapse; margin-bottom:10px; font-size:9.5pt;">
                <thead><tr style="background:#f1f5f9;"><th style="width:26%; border:1px solid #000; padding:4px; text-align:left;">Tahapan</th><th style="border:1px solid #000; padding:4px; text-align:left;">Deskripsi Operasional</th><th style="width:18%; border:1px solid #000; padding:4px;">Waktu</th></tr></thead>
                <tbody>
                    @foreach((array) ($out['alur_kegiatan'] ?? []) as $al)
                        <tr><td style="border:1px solid #000; padding:4px; font-weight:bold;">{{ $al['tahap'] ?? '-' }}</td><td style="border:1px solid #000; padding:4px;">{{ $al['deskripsi'] ?? '-' }}</td><td style="border:1px solid #000; padding:4px;">{{ $al['waktu'] ?? '-' }}</td></tr>
                    @endforeach
                </tbody>
            </table>

            <div class="section-banner" style="background:#e2e8f0; border:1px solid #000; padding:4px 8px; font-weight:bold; margin:8px 0 6px 0;">G. ASESMEN & H. INDIKATOR KEBERHASILAN</div>
            <table class="doc-table" style="width:100%; border-collapse:collapse; margin-bottom:10px; font-size:9.5pt;">
                <tr>
                    <td style="width:50%; border:1px solid #000; padding:5px 7px;"><strong>G. Teknik & Instrumen Asesmen:</strong><ul style="margin:3px 0 0 18px; padding:0;">@foreach((array) ($out['asesmen'] ?? []) as $as)<li>{{ $as }}</li>@endforeach</ul></td>
                    <td style="width:50%; border:1px solid #000; padding:5px 7px;"><strong>H. Indikator Keberhasilan:</strong><ul style="margin:3px 0 0 18px; padding:0;">@foreach((array) ($out['indikator_keberhasilan'] ?? []) as $ik)<li>{{ $ik }}</li>@endforeach</ul></td>
                </tr>
            </table>

            <div class="section-banner" style="background:#e2e8f0; border:1px solid #000; padding:4px 8px; font-weight:bold; margin:8px 0 6px 0;">I. REFLEKSI SISWA & PENDIDIK / PEMBINA</div>
            <table class="doc-table" style="width:100%; border-collapse:collapse; margin-bottom:10px; font-size:9.5pt;">
                <tr>
                    <td style="width:50%; border:1px solid #000; padding:5px 7px;"><strong>Refleksi Peserta Didik:</strong><ul style="margin:3px 0 0 18px; padding:0;">@foreach((array) ($refl['siswa'] ?? []) as $rs)<li>{{ $rs }}</li>@endforeach</ul></td>
                    <td style="width:50%; border:1px solid #000; padding:5px 7px;"><strong>Refleksi Pendidik / Pembina:</strong><ul style="margin:3px 0 0 18px; padding:0;">@foreach((array) ($refl['guru'] ?? []) as $rg)<li>{{ $rg }}</li>@endforeach</ul></td>
                </tr>
            </table>

            <div class="section-banner" style="background:#e2e8f0; border:1px solid #000; padding:4px 8px; font-weight:bold; margin:8px 0 6px 0;">J. TINDAK LANJUT & K. DAFTAR PUSTAKA</div>
            <p style="margin:2px 0 6px 0; font-size:9.5pt;"><strong>Tindak Lanjut & Portofolio Rapor Kurnas:</strong> {{ $out['tindak_lanjut_dok'] ?? '-' }}</p>
            <ol style="margin:2px 0 10px 20px; padding:0; font-size:9pt;">
                @foreach((array) ($out['daftar_pustaka'] ?? []) as $dp)<li>{{ $dp }}</li>@endforeach
            </ol>
        @endif

        {{-- BLOK TANDA TANGAN RESMI --}}
        <table style="width: 100%; border-collapse: collapse; margin-top: 24px; font-size: 10pt; page-break-inside: avoid;">
            <tr>
                <td style="width: 52%; vertical-align: top; text-align: left; padding-left: 16px;">
                    <p style="margin: 0;">Mengetahui,</p>
                    <p style="margin: 0;">Kepala {{ $schoolName }}</p>
                    <div style="height: 58px;"></div>
                    <p style="margin: 0; font-weight: bold; text-decoration: underline;">{{ $headmasterName }}</p>
                    <p style="margin: 2px 0 0 0;">NIP. {{ $headmasterNip }}</p>
                </td>
                <td style="width: 48%; vertical-align: top; text-align: left; padding-left: 24px;">
                    <p style="margin: 0;">{{ $reportPlace }}, {{ $todayIndo }}</p>
                    <p style="margin: 0;">{{ $document->doc_type === 'kokurikuler' ? 'Penyusun / Pembina Kokurikuler' : 'Guru Mata Pelajaran' }}</p>
                    <div style="height: 58px;"></div>
                    <p style="margin: 0; font-weight: bold; text-decoration: underline;">{{ $authorName }}</p>
                    <p style="margin: 2px 0 0 0;">NIP. {{ $authorNip }}</p>
                </td>
            </tr>
        </table>
    @endif
</div>
