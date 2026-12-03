<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Buku Tamu Pengunjung Perpustakaan - {{ $schoolName ?? 'SMAN 1 Lengkong' }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 15mm 15mm 15mm 15mm;
        }

        body {
            font-family: 'Times New Roman', Times, serif;
            color: #000;
            background: #fff;
            margin: 0;
            padding: 0;
            font-size: 11pt;
            line-height: 1.35;
        }

        .container {
            width: 100%;
            max-width: 210mm;
            margin: 0 auto;
        }

        /* Kop Surat Resmi Dinas */
        .kop-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 3px double #000;
            margin-bottom: 15px;
            padding-bottom: 8px;
        }

        .kop-logo {
            width: 80px;
            text-align: center;
            vertical-align: middle;
        }

        .kop-logo img {
            max-width: 75px;
            max-height: 85px;
            object-contain: contain;
        }

        .kop-text {
            text-align: center;
            vertical-align: middle;
            padding: 0 10px;
        }

        .kop-provinsi {
            font-size: 12pt;
            font-weight: bold;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin: 0;
        }

        .kop-cabang {
            font-size: 11pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 0;
        }

        .kop-sekolah {
            font-size: 15pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 2px 0;
        }

        .kop-alamat {
            font-size: 8.5pt;
            margin: 0;
            line-height: 1.25;
        }

        .title-box {
            text-align: center;
            margin: 15px 0 12px 0;
        }

        .title-box h2 {
            font-size: 13pt;
            font-weight: bold;
            text-transform: uppercase;
            text-decoration: underline;
            margin: 0 0 4px 0;
        }

        .title-box p {
            font-size: 10pt;
            margin: 0;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10pt;
            margin-bottom: 12px;
        }

        .meta-table td {
            padding: 2px 4px;
        }

        /* Tabel Data Pengunjung */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9.5pt;
            margin-bottom: 18px;
        }

        .data-table th, .data-table td {
            border: 1px solid #000;
            padding: 5px 6px;
        }

        .data-table th {
            background-color: #f1f5f9;
            text-align: center;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 8.5pt;
        }

        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-mono { font-family: monospace; font-size: 9pt; }

        /* Tanda Tangan: Kepala Sekolah WAJIB di sebelah KIRI */
        .signatures-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 25px;
            page-break-inside: avoid;
            font-size: 10.5pt;
        }

        .signatures-table td {
            vertical-align: top;
            width: 50%;
        }

        .print-btn-bar {
            background: #1e293b;
            color: #fff;
            padding: 10px 20px;
            text-align: right;
            margin-bottom: 15px;
        }

        .print-btn-bar button {
            background: #2563eb;
            color: #fff;
            border: none;
            padding: 6px 16px;
            font-weight: bold;
            border-radius: 6px;
            cursor: pointer;
            font-size: 10pt;
        }

        @media print {
            .print-btn-bar { display: none !important; }
            body {
                margin: 0;
                padding: 0;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }
        .chart-section {
            border: 1px solid #94a3b8;
            border-radius: 6px;
            padding: 10px 12px;
            margin-bottom: 14px;
            background: #fff;
            page-break-inside: avoid;
        }
        .chart-heading {
            font-family: system-ui, -apple-system, sans-serif;
            font-size: 9.5pt;
            font-weight: bold;
            text-transform: uppercase;
            color: #0f172a;
            border-bottom: 1px solid #cbd5e1;
            padding-bottom: 4px;
            margin-bottom: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .horizon-grid {
            display: table;
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 0;
            margin-bottom: 10px;
            font-family: system-ui, -apple-system, sans-serif;
        }
        .horizon-card {
            display: table-cell;
            width: 25%;
            border: 1px solid #cbd5e1;
            border-radius: 5px;
            padding: 6px 8px;
            background: #f8fafc;
        }
        .diagram-split {
            display: table;
            width: 100%;
            border-collapse: collapse;
            font-family: system-ui, -apple-system, sans-serif;
        }
        .diagram-col-donut {
            display: table-cell;
            width: 150px;
            vertical-align: middle;
            text-align: center;
            padding-right: 10px;
        }
        .diagram-col-bars {
            display: table-cell;
            vertical-align: middle;
        }
        .section-caption {
            font-weight: bold;
            font-size: 10pt;
            margin: 10px 0 6px;
            text-transform: uppercase;
        }
    </style>
</head>
<body>

    <div class="print-btn-bar">
        <button onclick="window.print()">🖨️ Cetak / Simpan PDF (A4)</button>
    </div>

    <div class="container">
        
        <!-- KOP SURAT DINAS -->
        @if(!empty($actualKopUrl))
            <div style="text-align: center; margin-bottom: 12px; border-bottom: 3px double #000; padding-bottom: 6px;">
                <img src="{{ $actualKopUrl }}" alt="Kop Surat" style="width: 100%; max-height: 120px; object-fit: contain;">
            </div>
        @else
            <table class="kop-table">
                <tr>
                    <td class="kop-logo">
                        @if(!empty($schoolLogo))
                            <img src="{{ $schoolLogo }}" alt="Logo">
                        @endif
                    </td>
                    <td class="kop-text">
                        <div class="kop-provinsi">PEMERINTAH DAERAH PROVINSI {{ $schoolProvince ?? 'JAWA BARAT' }}</div>
                        <div class="kop-cabang">DINAS PENDIDIKAN &bull; {{ $schoolBranch ?? 'CABANG DINAS PENDIDIKAN WILAYAH V' }}</div>
                        <div class="kop-sekolah">{{ $schoolName ?? 'SMA NEGERI 1 LENGKONG' }}</div>
                        <div class="kop-alamat">
                            {{ $schoolAddress ?? 'Jalan Raya Tegalega, Kecamatan Lengkong, Kabupaten Sukabumi, Jawa Barat' }}<br>
                            Telp: {{ $schoolPhone ?? '(0266) 123456' }} &bull; Website: {{ $schoolWebsite ?? 'https://sman1lengkong.sch.id' }} &bull; Pos-el: {{ $schoolEmail ?? 'sman1lengkong@gmail.com' }}
                        </div>
                    </td>
                    <td class="kop-logo">
                        <!-- Spacer / Logo Kanan jika ada -->
                    </td>
                </tr>
            </table>
        @endif

        <!-- Judul Laporan -->
        <div class="title-box">
            <h2>LAPORAN BUKU TAMU PENGUNJUNG PERPUSTAKAAN</h2>
            <p><strong>{{ $periodLabel }}</strong></p>
        </div>

        <!-- Metadata Rekap Ringkas -->
        <table class="meta-table">
            <tr>
                <td style="width: 17%;"><strong>Unit Layanan</strong></td>
                <td style="width: 33%;">: Perpustakaan {{ $schoolName ?? 'SMAN 1 Lengkong' }}</td>
                <td style="width: 20%;"><strong>Total Pengunjung</strong></td>
                <td style="width: 30%;">: <strong>{{ number_format($totalVisitors) }} Orang</strong></td>
            </tr>
            <tr>
                <td><strong>Periode</strong></td>
                <td>: {{ $periodLabel }}</td>
                <td><strong>Rincian Kategori</strong></td>
                <td>: Siswa: {{ $studentVisitors }} | Guru/Tendik: {{ $teacherVisitors }} | Umum: {{ $generalVisitors }}</td>
            </tr>
            <tr>
                <td><strong>Keperluan</strong></td>
                <td>: <strong>{{ $purposeLabelDisplay }}</strong></td>
                <td><strong>Tipe Pengunjung</strong></td>
                <td>: {{ $visitorTypeLabelDisplay }}</td>
            </tr>
            <tr>
                <td><strong>Tanggal Cetak</strong></td>
                <td>: {{ \Carbon\Carbon::now()->translatedFormat('d F Y, H:i') }} WIB</td>
                <td><strong>Status Verifikasi</strong></td>
                <td>: Dokumen Resmi Terverifikasi Sistem</td>
            </tr>
        </table>

        <!-- BAGIAN I: RINGKASAN GRAFIK & DIAGRAM PENGUNJUNG -->
        <div class="section-caption">I. Grafik Tren &amp; Diagram Rekapitulasi Pengunjung</div>

        <div class="chart-section">
            <div class="chart-heading">
                <span>{{ $trendChart['title'] }} ({{ $purposeLabelDisplay }})</span>
                <span style="font-size: 8.5pt; font-weight: normal; color: #334155;">
                    Rata-rata: {{ $trendChart['average'] }} org/interval
                    @if($trendChart['peak']) &bull; Puncak: {{ $trendChart['peak']['label'] }} ({{ $trendChart['peak']['count'] }} org) @endif
                </span>
            </div>

            <!-- 4 Horizon Comparison -->
            <div class="horizon-grid">
                @foreach($horizonSummary as $h)
                    <div class="horizon-card">
                        <div style="font-size: 7.5pt; font-weight: bold; color: #475569; text-transform: uppercase;">{{ $h['title'] }}</div>
                        <div style="font-size: 14pt; font-weight: 900; color: {{ $h['color'] }}; line-height: 1.15; margin: 2px 0;">{{ number_format($h['count']) }} <span style="font-size: 7.5pt; color: #64748b;">org</span></div>
                        <div style="font-size: 7pt; color: #64748b;">{{ $h['sublabel'] }}</div>
                    </div>
                @endforeach
            </div>

            <!-- SVG Bar Chart -->
            @php
                $pBuckets = $trendChart['buckets'];
                $pCount = max(1, count($pBuckets));
                $pSvgW = max(680, $pCount * 24);
                $pSvgH = 175;
                $pPadL = 34;
                $pPadR = 12;
                $pPadT = 20;
                $pPadB = 30;
                $pPlotW = $pSvgW - $pPadL - $pPadR;
                $pPlotH = $pSvgH - $pPadT - $pPadB;
                $pSlotW = $pPlotW / $pCount;
                $pBarW = min(32, max(7, $pSlotW * 0.62));
                $pMax = max(1, (int) ($trendChart['max'] ?? 1));
            @endphp
            <svg viewBox="0 0 {{ $pSvgW }} {{ $pSvgH }}" style="width: 100%; height: 155px; display: block;" role="img" aria-label="{{ $trendChart['title'] }}">
                @for($g = 0; $g <= 4; $g++)
                    @php
                        $gy = $pPadT + ($pPlotH * (1 - ($g / 4)));
                        $tVal = round(($pMax * $g) / 4, $pMax < 4 ? 1 : 0);
                    @endphp
                    <line x1="{{ $pPadL }}" y1="{{ $gy }}" x2="{{ $pSvgW - $pPadR }}" y2="{{ $gy }}"
                          stroke="#94a3b8" stroke-opacity="0.55" stroke-dasharray="{{ $g === 0 ? '0' : '3 3' }}" stroke-width="1" />
                    <text x="{{ $pPadL - 5 }}" y="{{ $gy + 3 }}" text-anchor="end" fill="#475569" font-size="9" font-family="sans-serif">{{ $tVal }}</text>
                @endfor

                @foreach($pBuckets as $bIdx => $b)
                    @php
                        $bx = $pPadL + ($bIdx * $pSlotW) + (($pSlotW - $pBarW) / 2);
                        $bh = $b['count'] > 0 ? max(4, ($b['count'] / $pMax) * $pPlotH) : 0;
                        $by = $pPadT + $pPlotH - $bh;
                        $cx = $pPadL + ($bIdx * $pSlotW) + ($pSlotW / 2);
                        $isPeakBar = $trendChart['peak'] && $b['count'] === $trendChart['peak']['count'] && $b['count'] > 0;
                    @endphp
                    @if($bh > 0)
                        <rect x="{{ round($bx, 2) }}" y="{{ round($by, 2) }}" width="{{ round($pBarW, 2) }}" height="{{ round($bh, 2) }}" rx="3"
                              fill="{{ $isPeakBar ? '#059669' : '#4f46e5' }}" />
                        <text x="{{ round($cx, 2) }}" y="{{ round($by - 4, 2) }}" text-anchor="middle" fill="#0f172a" font-size="9.5" font-weight="bold" font-family="sans-serif">{{ $b['count'] }}</text>
                    @else
                        <rect x="{{ round($bx, 2) }}" y="{{ round($pPadT + $pPlotH - 1.5, 2) }}" width="{{ round($pBarW, 2) }}" height="1.5" fill="#cbd5e1" />
                    @endif
                    <text x="{{ round($cx, 2) }}" y="{{ $pSvgH - 10 }}" text-anchor="middle" fill="#334155" font-size="{{ $pCount > 20 ? '8' : '9' }}" font-family="sans-serif">{{ $b['short_label'] }}</text>
                @endforeach
            </svg>

            @if(!empty($monthlyWeeklyBreakdown))
                <table class="data-table" style="margin-top: 8px; margin-bottom: 0; font-size: 8.5pt;">
                    <thead>
                        <tr>
                            @foreach($monthlyWeeklyBreakdown as $mw)
                                <th>{{ $mw['label'] }} ({{ $mw['range'] }})</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="text-center">
                            @foreach($monthlyWeeklyBreakdown as $mw)
                                <td><strong>{{ number_format($mw['count']) }} Pengunjung</strong></td>
                            @endforeach
                        </tr>
                    </tbody>
                </table>
            @endif
        </div>

        <!-- Diagram Donat & Batang Keperluan Kunjungan -->
        <div class="chart-section">
            <div class="chart-heading">
                <span>Diagram Komposisi Keperluan Kunjungan ({{ $periodLabel }})</span>
                <span style="font-size: 8.5pt; font-weight: normal; color: #334155;">Total Semua Keperluan: {{ number_format($purposeDiagram['total']) }} Pengunjung</span>
            </div>

            <div class="diagram-split">
                <div class="diagram-col-donut">
                    <svg viewBox="0 0 140 140" style="width: 115px; height: 115px; transform: rotate(-90deg);" role="img" aria-label="Diagram Donat Keperluan">
                        <circle cx="70" cy="70" r="54" fill="none" stroke="#e2e8f0" stroke-width="18" />
                        @foreach($purposeDiagram['donut_segments'] as $seg)
                            <circle cx="70" cy="70" r="54" fill="none"
                                    stroke="{{ $seg['color'] }}"
                                    stroke-width="18"
                                    stroke-dasharray="{{ $seg['dasharray'] }}"
                                    stroke-dashoffset="{{ $seg['dashoffset'] }}" />
                        @endforeach
                    </svg>
                    <div style="font-size: 8.5pt; font-weight: bold; margin-top: 4px;">{{ number_format($purposeDiagram['total']) }} Total</div>
                </div>

                <div class="diagram-col-bars">
                    <table style="width: 100%; border-collapse: collapse; font-size: 8.5pt;">
                        @foreach($purposeDiagram['rows'] as $row)
                            <tr>
                                <td style="width: 38%; padding: 3px 4px; font-weight: {{ $row['is_selected'] ? 'bold' : 'normal' }};">
                                    <span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:{{ $row['color'] }};margin-right:4px;"></span>
                                    {{ $row['label'] }}
                                </td>
                                <td style="width: 44%; padding: 3px 6px;">
                                    <div style="width:100%; height:8px; background:#e2e8f0; border-radius:4px; overflow:hidden;">
                                        <div style="width:{{ $row['pct'] }}%; height:8px; background:{{ $row['color'] }};"></div>
                                    </div>
                                </td>
                                <td style="width: 18%; text-align: right; padding: 3px 4px; font-weight: bold;">
                                    {{ $row['count'] }} ({{ $row['pct'] }}%)
                                </td>
                            </tr>
                        @endforeach
                    </table>
                </div>
            </div>
        </div>

        <!-- BAGIAN II: TABEL DAFTAR NAMA PENGUNJUNG -->
        <div class="section-caption">II. Daftar Rincian Nama Pengunjung Perpustakaan</div>

        <!-- Tabel Rincian Kunjungan -->
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 4%;">No</th>
                    <th style="width: 14%;">Waktu Kunjungan</th>
                    <th style="width: 22%;">Nama Pengunjung</th>
                    <th style="width: 14%;">Identitas (NISN/NIP)</th>
                    <th style="width: 14%;">Kategori / Rombel</th>
                    <th style="width: 16%;">Keperluan</th>
                    <th style="width: 16%;">Keterangan / Rating</th>
                </tr>
            </thead>
            <tbody>
                @forelse($visitors as $idx => $v)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td class="text-center font-mono">
                            {{ $v->visited_at ? $v->visited_at->format('d/m/Y H:i') : '-' }}
                        </td>
                        <td>
                            <strong>{{ $v->name }}</strong>
                        </td>
                        <td class="text-center font-mono">{{ $v->identity_number ?: '-' }}</td>
                        <td class="text-center">
                            {{ strtoupper($v->visitor_type) }}<br>
                            <span style="font-size: 8pt; color: #475569;">{{ $v->class_or_institution ?: '-' }}</span>
                        </td>
                        <td>{{ $v->purpose }}</td>
                        <td style="font-size: 8.5pt;">{{ $v->notes ?: '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center" style="padding: 15px;">
                            <em>Tidak ada data pengunjung perpustakaan pada periode ini.</em>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <!-- TANDA TANGAN RESMI: KEPALA SEKOLAH DI SEBELAH KIRI (WAJIB) -->
        <table class="signatures-table">
            <tr>
                <!-- KIRI: KEPALA SEKOLAH -->
                <td style="text-align: left; padding-left: 20px;">
                    Mengetahui,<br>
                    <strong>Kepala Sekolah</strong><br>
                    {{ $schoolName ?? 'SMAN 1 Lengkong' }}
                    <br><br><br><br><br>
                    <span style="font-weight: bold; text-decoration: underline;">{{ $headmasterName ?? 'Drs. H. Ahmad Sudrajat, M.Pd.' }}</span><br>
                    NIP. {{ $headmasterNip ?? '19680512 199303 1 004' }}
                </td>

                <!-- KANAN: KEPALA / PENGELOLA PERPUSTAKAAN -->
                <td style="text-align: right; padding-right: 20px;">
                    Lengkong, {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}<br>
                    <strong>Pengelola / Kepala Perpustakaan</strong><br>
                    {{ $schoolName ?? 'SMAN 1 Lengkong' }}
                    <br><br><br><br><br>
                    <span style="font-weight: bold; text-decoration: underline;">{{ $librarianName ?? 'Anne Listiyani, S.Si., M.Pd.' }}</span><br>
                    NIP. {{ $librarianNip ?? '19800417 201001 2 014' }}
                </td>
            </tr>
        </table>

    </div>

</body>
</html>

