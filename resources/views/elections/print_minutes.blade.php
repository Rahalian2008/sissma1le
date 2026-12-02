<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Berita Acara {{ $election->title }} - {{ $school->name }}</title>
    @php
        $isF4 = strtolower(request('paper', 'a4')) === 'f4';
        $nowJakarta = \Carbon\Carbon::now('Asia/Jakarta');
    @endphp
    <style>
        @page {
            size: {{ $isF4 ? '215mm 330mm' : 'A4' }} portrait;
            margin: 1.2cm 1.5cm;
        }
        body {
            font-family: 'Times New Roman', Times, serif;
            color: #111;
            font-size: 10.5pt;
            line-height: 1.4;
            background: #fff;
            margin: 0;
            padding: 0;
        }
        .no-print-bar {
            background: #0f172a;
            color: #fff;
            padding: 10px 18px;
            font-family: system-ui, sans-serif;
            font-size: 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 50;
            gap: 10px;
            flex-wrap: wrap;
        }
        .btn {
            padding: 6px 14px;
            border-radius: 6px;
            font-weight: bold;
            text-decoration: none;
            cursor: pointer;
            border: none;
            font-size: 12px;
        }
        .btn-print { background: #059669; color: #fff; }
        .btn-back { background: #475569; color: #fff; }
        .paper-toggle { background: #1e293b; padding: 3px; border-radius: 6px; display: inline-flex; gap: 4px; }
        .paper-toggle a { color: #94a3b8; text-decoration: none; padding: 4px 10px; border-radius: 4px; font-weight: bold; font-size: 11px; }
        .paper-toggle a.active { background: #4f46e5; color: #fff; }
        .doc-container { max-width: {{ $isF4 ? '215mm' : '210mm' }}; margin: 0 auto; padding: 14px 22px; }
        .kop-table { width: 100%; border-bottom: 3px double #000; padding-bottom: 8px; margin-bottom: 14px; }
        .kop-text { text-align: center; }
        .kop-text .prov { font-size: 11pt; font-weight: bold; text-transform: uppercase; }
        .kop-text .school { font-size: 14pt; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; }
        .kop-text .addr { font-size: 9pt; }
        .title-block { text-align: center; margin-bottom: 16px; }
        .title-block h2 { margin: 0; font-size: 12.5pt; text-transform: uppercase; text-decoration: underline; }
        .title-block .sub { font-size: 10.5pt; font-weight: bold; margin-top: 3px; }
        table.data-table { width: 100%; border-collapse: collapse; margin: 10px 0 14px; font-size: 9.5pt; }
        table.data-table th, table.data-table td { border: 1px solid #222; padding: 6px 8px; }
        table.data-table th { background: #f1f5f9; font-weight: bold; text-align: center; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .winner-box { border: 1.5px solid #111; background: #f8fafc; padding: 10px 14px; margin: 12px 0; }
        .section-heading { display: block; margin-top: 12px; margin-bottom: 4px; font-weight: bold; }
        .sign-table { width: 100%; margin-top: 22px; text-align: center; font-size: 10pt; page-break-inside: avoid; }
        .sign-space { height: 58px; }
        .candidate-sign-grid { width: 100%; border-collapse: collapse; margin: 8px 0 14px; font-size: 9pt; page-break-inside: avoid; }
        .candidate-sign-grid th, .candidate-sign-grid td { border: 1px solid #222; padding: 6px 8px; vertical-align: middle; }
        .candidate-sign-grid th { background: #f1f5f9; font-weight: bold; text-align: center; }
        .sig-pad-cell { height: 48px; }
        @media print {
            .no-print-bar { display: none !important; }
            .doc-container { padding: 0; }
        }
    </style>
</head>
<body>
    <div class="no-print-bar">
        <div style="display:flex;align-items:center;gap:10px;">
            <a href="{{ route('elections.show', $election) }}" class="btn btn-back">← Kembali</a>
            <span>Berita Acara Resmi Pemilihan ({{ $election->category_label }})</span>
        </div>
        <div style="display:flex;align-items:center;gap:10px;">
            <div class="paper-toggle">
                <a href="{{ request()->fullUrlWithQuery(['paper' => 'a4']) }}" class="{{ ! $isF4 ? 'active' : '' }}">A4</a>
                <a href="{{ request()->fullUrlWithQuery(['paper' => 'f4']) }}" class="{{ $isF4 ? 'active' : '' }}">F4 (Folio)</a>
            </div>
            <button onclick="window.print()" class="btn btn-print">🖨️ Cetak / Simpan PDF</button>
        </div>
    </div>

    <div class="doc-container">
        <!-- Kop Sekolah -->
        @if($school->has_header_image)
            <div style="margin-bottom:12px;">
                <img src="{{ $school->header_image_url }}" alt="Kop Sekolah" style="width:100%;max-height:130px;object-fit:contain;">
            </div>
        @else
            <table class="kop-table">
                <tr>
                    <td style="width:72px;text-align:center;vertical-align:middle;">
                        @if($school->has_logo)
                            <img src="{{ $school->logo_url }}" alt="Logo" style="width:62px;height:62px;object-fit:contain;">
                        @endif
                    </td>
                    <td class="kop-text">
                        <div class="prov">PEMERINTAH DAERAH PROVINSI JAWA BARAT</div>
                        <div class="prov">DINAS PENDIDIKAN &bull; {{ strtoupper($school->branch_office ?? 'CABANG DINAS PENDIDIKAN WILAYAH V') }}</div>
                        <div class="school">{{ $school->name }}</div>
                        <div class="addr">{{ $school->address }}</div>
                        <div class="addr">Email: {{ $school->email }} | Website: {{ $school->website }} | NPSN: {{ $school->npsn }}</div>
                    </td>
                    <td style="width:72px;"></td>
                </tr>
            </table>
        @endif

        @php
            $headmasterName = $headmaster['name'] ?? ($school->headmaster_name ?: 'Pian Sopian, S.Pd., M.M.Pd');
            $headmasterNip = $headmaster['nip'] ?? ($school->headmaster_nip ?: '198009132008011005');
            $wakasekName = $wakasekKesiswaan['name'] ?? 'Wakasek Bidang Kesiswaan';
            $wakasekNip = $wakasekKesiswaan['nip'] ?? '-';
            $startsFormatted = $election->starts_at ? $election->starts_at->timezone('Asia/Jakarta')->translatedFormat('d F Y \p\u\k\u\l H:i').' WIB' : null;
            $endsFormatted = $election->ends_at ? $election->ends_at->timezone('Asia/Jakarta')->translatedFormat('d F Y \p\u\k\u\l H:i').' WIB' : null;
            $baNumber = 'BA-'.str_pad((string) $election->id, 2, '0', STR_PAD_LEFT).'/EVOTING-'.strtoupper($election->category).'/SMA1LE/'.$nowJakarta->format('m/Y');
        @endphp

        <div class="title-block">
            <h2>BERITA ACARA PEMUNGUTAN DAN PENGHITUNGAN SUARA</h2>
            <div class="sub">{{ strtoupper($election->title) }}</div>
            <div style="font-size:9.5pt;">Nomor: {{ $baNumber }} &bull; Kategori: {{ $election->category_label }} &bull; Periode {{ $election->period_label }}</div>
        </div>

        <p style="text-align:justify; margin-bottom:8px;">
            Pada hari ini, <strong>{{ $nowJakarta->translatedFormat('l') }}</strong> tanggal <strong>{{ $nowJakarta->translatedFormat('d F Y') }}</strong> bertempat di <strong>{{ $school->name }}</strong>@if($startsFormatted) (pemungutan suara dibuka mulai <strong>{{ $startsFormatted }}</strong>@if($endsFormatted) sampai dengan <strong>{{ $endsFormatted }}</strong>@endif)@endif, Panitia Pemilihan bersama Saksi-Saksi telah menyelenggarakan pemungutan dan penghitungan suara elektronik (<em>E-Voting</em>) melalui Sistem Informasi Sekolah SIS-SMA1LE secara <strong>Langsung, Umum, Bebas, Rahasia, Jujur, dan Adil (LUBER &amp; JURDIL)</strong> untuk agenda <strong>{{ $election->title }}</strong>@if($election->extracurricular) (Ekstrakurikuler {{ $election->extracurricular->name }})@endif dengan cakupan pemilih <strong>{{ $election->scope_label }}</strong>.
        </p>
        <p style="text-align:justify; margin-top:0; margin-bottom:10px;">
            Pemungutan suara dilaksanakan secara terintegrasi melalui <strong>Akun Sekolah Online</strong> dan <strong>Bilik Suara TPS / Bilik Suara Publik</strong> yang diamankan dengan kunci anti-duplikasi satu pemilih satu suara (<em>one person one vote</em>) serta tanda tangan kriptografi <em>HMAC SHA-256</em> pada setiap surat suara masuk. Berdasarkan hasil rekapitulasi resmi sistem per pukul <strong>{{ $nowJakarta->format('H:i:s') }} WIB</strong>, diperoleh data hasil pemilihan sebagai berikut:
        </p>

        <!-- Ringkasan DPT -->
        <table class="data-table">
            <thead>
                <tr>
                    <th>Jumlah Daftar Pemilih Tetap (DPT)</th>
                    <th>Pemilih Menggunakan Hak Pilih</th>
                    <th>Tidak Menggunakan Hak Pilih</th>
                    <th>Tingkat Partisipasi</th>
                    <th>Integritas Kotak Suara</th>
                </tr>
            </thead>
            <tbody>
                <tr class="text-center">
                    <td>
                        <strong>{{ number_format($analytics['dpt_count']) }}</strong> Pemilih
                        @if($election->includesPtk() || ($analytics['additional_dpt_count'] ?? 0) > 0)
                            <div style="font-size:8.5pt; color:#475569;">
                                ({{ number_format($analytics['student_dpt_count'] ?? 0) }} Siswa
                                @if($election->includesPtk()) + {{ number_format($analytics['ptk_dpt_count'] ?? 0) }} GTK @endif
                                @if(($analytics['additional_dpt_count'] ?? 0) > 0) + {{ number_format($analytics['additional_dpt_count']) }} DPTb @endif)
                            </div>
                        @endif
                    </td>
                    <td>
                        <strong>{{ number_format($analytics['participations_count']) }}</strong> Suara
                        @if($election->includesPtk() || ($analytics['additional_voted_count'] ?? 0) > 0)
                            <div style="font-size:8.5pt; color:#475569;">
                                ({{ number_format($analytics['student_voted_count'] ?? 0) }} Siswa
                                @if($election->includesPtk()) + {{ number_format($analytics['ptk_voted_count'] ?? 0) }} GTK @endif
                                @if(($analytics['additional_voted_count'] ?? 0) > 0) + {{ number_format($analytics['additional_voted_count']) }} DPTb @endif)
                            </div>
                        @endif
                    </td>
                    <td><strong>{{ number_format($analytics['remaining_voters']) }}</strong> Pemilih</td>
                    <td><strong>{{ $analytics['turnout_pct'] }}%</strong></td>
                    <td><strong>{{ $analytics['integrity_verified'] ? 'SAH & TERVERIFIKASI' : 'PERLU AUDIT' }}</strong></td>
                </tr>
            </tbody>
        </table>

        <!-- Tabel Perolehan Suara -->
        <strong>A. Rekapitulasi Perolehan Suara Kandidat / Pasangan Calon:</strong>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width:45px;">No. Urut</th>
                    <th>Nama Kandidat / Pasangan Calon</th>
                    <th>Kelas</th>
                    <th style="width:90px;">Perolehan Suara</th>
                    <th style="width:80px;">Persentase</th>
                    <th style="width:110px;">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($analytics['ranked_candidates'] as $idx => $cand)
                    <tr>
                        <td class="text-center"><strong>{{ $cand['formatted_number'] }}</strong></td>
                        <td>
                            <strong>{{ $cand['primary_name'] }}</strong>
                            @if(!empty($cand['secondary_name']))
                                <br><span>Wakil: {{ $cand['secondary_name'] }}</span>
                            @endif
                        </td>
                        <td class="text-center">
                            {{ $cand['primary_class'] ?? '-' }}
                            @if(!empty($cand['secondary_class']))
                                / {{ $cand['secondary_class'] }}
                            @endif
                        </td>
                        <td class="text-center"><strong>{{ number_format($cand['votes']) }}</strong></td>
                        <td class="text-center"><strong>{{ $cand['percentage'] }}%</strong></td>
                        <td class="text-center">
                            @if($cand['is_sole_leader'])
                                <strong>PERAIH SUARA TERBANYAK</strong>
                            @elseif($cand['is_leading'])
                                <strong>IMBANG TERATAS</strong>
                            @else
                                Peringkat #{{ $idx + 1 }}
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center">Belum ada kandidat terdaftar.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @php
            $topWinner = collect($analytics['ranked_candidates'])->first();
        @endphp
        <div class="winner-box">
            @if(($analytics['votes_cast'] ?? 0) === 0)
                <strong>B. Status &amp; Catatan Penghitungan Suara:</strong> Hingga waktu pencetakan Berita Acara ini ({{ $nowJakarta->format('d F Y H:i') }} WIB), suara sah yang masuk masih <strong>0 suara</strong> (status agenda: <strong>{{ $election->status_label }}</strong>). Berita Acara penetapan pemenang dapat dicetak kembali setelah pemungutan suara selesai dilaksanakan.
            @elseif($analytics['is_tie'])
                <strong>B. Penetapan Hasil Sementara / Imbang (Seri):</strong> Terdapat perolehan suara tertinggi yang imbang/seri sebesar <strong>{{ number_format($analytics['max_votes']) }} suara</strong>. Panitia Pemilihan / Kesiswaan menetapkan tindak lanjut sesuai tata tertib pemilihan yang berlaku di {{ $school->name }}.
            @elseif($topWinner)
                <strong>B. Penetapan Hasil Pemilihan:</strong> Berdasarkan perolehan suara sah terbanyak sejumlah <strong>{{ number_format($topWinner['votes']) }} suara ({{ $topWinner['percentage'] }}%)</strong> dari total <strong>{{ number_format($analytics['votes_cast']) }} suara masuk sah</strong>, maka calon terpilih adalah Nomor Urut <strong>{{ $topWinner['formatted_number'] }} — {{ $topWinner['display_name'] }}</strong>.
            @endif
        </div>

        <!-- Rekap Partisipasi Per Tingkat -->
        <strong class="section-heading">C. Ringkasan Partisipasi Pemilih per Tingkatan Kelas &amp; Unsur Sekolah:</strong>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Tingkatan / Unsur Pemilih</th>
                    <th>Total DPT</th>
                    <th>Sudah Memilih (Hadir)</th>
                    <th>Belum Memilih</th>
                    <th>Persentase Kehadiran</th>
                </tr>
            </thead>
            <tbody>
                @foreach($analytics['level_breakdown'] as $lvl)
                    <tr class="text-center">
                        <td><strong>Siswa Kelas {{ $lvl['grade'] }}</strong></td>
                        <td>{{ number_format($lvl['dpt']) }}</td>
                        <td>{{ number_format($lvl['voted']) }}</td>
                        <td>{{ number_format($lvl['remaining']) }}</td>
                        <td>{{ $lvl['turnout_pct'] }}%</td>
                    </tr>
                @endforeach
                @if($election->includesPtk())
                    <tr class="text-center">
                        <td><strong>Kepala Sekolah, Guru &amp; Staf TU (GTK)</strong></td>
                        <td>{{ number_format($analytics['ptk_dpt_count'] ?? 0) }}</td>
                        <td>{{ number_format($analytics['ptk_voted_count'] ?? 0) }}</td>
                        <td>{{ number_format(max(0, ($analytics['ptk_dpt_count'] ?? 0) - ($analytics['ptk_voted_count'] ?? 0))) }}</td>
                        <td>{{ $analytics['ptk_turnout_pct'] ?? 0 }}%</td>
                    </tr>
                @endif
                @if(($analytics['additional_dpt_count'] ?? 0) > 0)
                    <tr class="text-center">
                        <td><strong>Pemilih Tambahan (DPTb — Siswa/GTK/Pihak Luar)</strong></td>
                        <td>{{ number_format($analytics['additional_dpt_count'] ?? 0) }}</td>
                        <td>{{ number_format($analytics['additional_voted_count'] ?? 0) }}</td>
                        <td>{{ number_format(max(0, ($analytics['additional_dpt_count'] ?? 0) - ($analytics['additional_voted_count'] ?? 0))) }}</td>
                        <td>{{ $analytics['additional_turnout_pct'] ?? 0 }}%</td>
                    </tr>
                @endif
            </tbody>
        </table>

        <!-- D. Tanda Tangan Kandidat / Pasangan Calon -->
        <strong class="section-heading">D. Pernyataan Persetujuan &amp; Tanda Tangan Kandidat / Pasangan Calon:</strong>
        <table class="candidate-sign-grid">
            <thead>
                <tr>
                    <th style="width:52px;">No. Urut</th>
                    <th>Nama Kandidat / Pasangan Calon</th>
                    <th style="width:120px;">Kelas</th>
                    <th style="width:170px;">Tanda Tangan Calon / Paslon</th>
                </tr>
            </thead>
            <tbody>
                @forelse($election->candidates as $cand)
                    <tr>
                        <td class="text-center"><strong>{{ $cand->formatted_number }}</strong></td>
                        <td>
                            <strong>{{ $cand->primary_name }}</strong>
                            @if($cand->secondary_name)
                                <br><span>Wakil: {{ $cand->secondary_name }}</span>
                            @endif
                        </td>
                        <td class="text-center">
                            {{ $cand->primary_class ?? '-' }}
                            @if($cand->secondary_class)
                                <br><span style="font-size:8pt;">/ {{ $cand->secondary_class }}</span>
                            @endif
                        </td>
                        <td class="sig-pad-cell" style="vertical-align:bottom;text-align:center;">
                            <div style="font-size:8pt;color:#475569;">(........................................)</div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center">Belum ada kandidat terdaftar.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <!-- E. Tanda Tangan Saksi-Saksi -->
        <strong class="section-heading">E. Pengesahan Saksi-Saksi Pemungutan &amp; Penghitungan Suara:</strong>
        <table class="candidate-sign-grid">
            <thead>
                <tr>
                    <th style="width:36px;">No</th>
                    <th style="width:200px;">Utusan / Unsur Saksi</th>
                    <th>Nama Lengkap Saksi</th>
                    <th style="width:130px;">Kelas / NIP / Jabatan</th>
                    <th style="width:150px;">Tanda Tangan Saksi</th>
                </tr>
            </thead>
            <tbody>
                @php $witnessNo = 1; @endphp
                @foreach($election->candidates as $cand)
                    <tr>
                        <td class="text-center">{{ $witnessNo++ }}</td>
                        <td>Saksi Paslon No. Urut {{ $cand->formatted_number }}</td>
                        <td></td>
                        <td></td>
                        <td class="sig-pad-cell" style="vertical-align:bottom;text-align:center;font-size:8pt;color:#475569;">(....................................)</td>
                    </tr>
                @endforeach
                <tr>
                    <td class="text-center">{{ $witnessNo++ }}</td>
                    <td>Saksi Unsur Panitia / MPK</td>
                    <td></td>
                    <td></td>
                    <td class="sig-pad-cell" style="vertical-align:bottom;text-align:center;font-size:8pt;color:#475569;">(....................................)</td>
                </tr>
                <tr>
                    <td class="text-center">{{ $witnessNo }}</td>
                    <td>Saksi Unsur Dewan Guru / Pembina</td>
                    <td></td>
                    <td></td>
                    <td class="sig-pad-cell" style="vertical-align:bottom;text-align:center;font-size:8pt;color:#475569;">(....................................)</td>
                </tr>
            </tbody>
        </table>

        <p style="text-align:justify; margin-top:10px;">
            Demikian Berita Acara pemungutan dan penghitungan suara ini dibuat dengan sebenar-benarnya, dalam keadaan sah, transparan, dan tanpa paksaan pihak mana pun berdasarkan data rekapitulasi terenkripsi sistem E-Voting SIS-SMA1LE, serta ditandatangani oleh para kandidat, saksi-saksi, Ketua Panitia, Wakasek Bidang Kesiswaan, dan disahkan oleh Kepala {{ $school->name }} untuk dipergunakan sebagaimana mestinya.
        </p>

        <table class="sign-table">
            <tr>
                <td style="width:33%; vertical-align:top;">
                    Mengesahkan,<br>
                    <strong>Kepala {{ $school->name }}</strong>
                    <div class="sign-space"></div>
                    <div style="text-decoration:underline;font-weight:bold;">{{ $headmasterName }}</div>
                    <div>NIP. {{ $headmasterNip }}</div>
                </td>
                <td style="width:34%; vertical-align:top;">
                    Mengetahui,<br>
                    <strong>Wakasek Bidang Kesiswaan</strong>
                    <div class="sign-space"></div>
                    <div style="text-decoration:underline;font-weight:bold;">{{ $wakasekName }}</div>
                    @if(! empty($wakasekNip) && $wakasekNip !== '-')
                        <div>NIP. {{ $wakasekNip }}</div>
                    @endif
                </td>
                <td style="width:33%; vertical-align:top;">
                    Lengkong, {{ $nowJakarta->translatedFormat('d F Y') }}<br>
                    <strong>Ketua Panitia Pemilihan / MPK</strong>
                    <div class="sign-space"></div>
                    <div style="text-decoration:underline;font-weight:bold;">( ................................................ )</div>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
