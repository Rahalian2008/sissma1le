<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Tadarus Al-Qur'an Warga Sekolah - {{ $school['school_name'] ?? 'SMAN 1 Lengkong' }}</title>
    @php
        $isF4 = strtolower(request('paper', 'a4')) === 'f4';
        $actualKopPath = !empty($school['kop_image']) ? $school['kop_image'] : (!empty($school['school_kop']) ? $school['school_kop'] : (!empty($school['kop_surat_image']) ? $school['kop_surat_image'] : \App\Models\SchoolSetting::get('school_kop', \App\Models\SchoolSetting::get('kop_surat_image', \App\Models\SchoolSetting::get('kop_image')))));
        $actualKopUrl = $actualKopPath ? (str_starts_with($actualKopPath, 'http') ? $actualKopPath : asset('storage/'.$actualKopPath)) : null;
        $schoolName = $school['school_name'] ?? 'SMA NEGERI 1 LENGKONG';
    @endphp
    <style>
        @page {
            size: {{ $isF4 ? '215mm 330mm' : 'A4' }} portrait;
            margin: 12mm 14mm;
        }
        body {
            font-family: 'Times New Roman', Times, serif;
            color: #111;
            font-size: 9.5pt;
            line-height: 1.35;
            background: #f1f5f9;
            margin: 0;
            padding: 0;
        }
        .no-print-bar {
            background: #0f172a;
            color: #fff;
            padding: 10px 18px;
            font-family: system-ui, -apple-system, sans-serif;
            font-size: 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }
        .sheet {
            max-width: {{ $isF4 ? '215mm' : '210mm' }};
            min-height: {{ $isF4 ? '320mm' : '285mm' }};
            margin: 18px auto;
            background: #fff;
            padding: 12mm 14mm;
            box-shadow: 0 10px 25px rgba(0,0,0,0.12);
            box-sizing: border-box;
        }
        .kop-img {
            width: 100%;
            max-height: 125px;
            object-fit: contain;
            display: block;
            margin: 0 auto 8px auto;
        }
        .kop-fallback {
            text-align: center;
            border-bottom: 3px double #000;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .title-block {
            text-align: center;
            margin-bottom: 12px;
        }
        .title-block h2 {
            margin: 0;
            font-size: 12pt;
            text-transform: uppercase;
            text-decoration: underline;
        }
        .title-block p {
            margin: 3px 0 0 0;
            font-size: 9.5pt;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            font-size: 8.8pt;
        }
        th, td {
            border: 1px solid #333;
            padding: 4px 6px;
            vertical-align: top;
        }
        th {
            background: #f1f5f9;
            font-weight: bold;
            text-align: left;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .sig-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            margin-top: 22px;
            page-break-inside: avoid;
        }
        .sig-box {
            text-align: center;
            font-size: 9.5pt;
        }
        .sig-space {
            height: 58px;
        }
        @media print {
            body { background: #fff; }
            .no-print-bar { display: none !important; }
            .sheet { margin: 0; padding: 0; box-shadow: none; max-width: none; }
        }
    </style>
</head>
<body>
    <div class="no-print-bar">
        <div>
            <strong>Pratinjau Cetak Laporan Tadarus Al-Qur'an</strong> • {{ $range['label'] }}
        </div>
        <div style="display:flex; gap:8px; align-items:center;">
            <a href="{{ request()->fullUrlWithQuery(['paper' => 'a4']) }}" style="color:#fff; background:{{ !$isF4 ? '#059669' : '#334155' }}; padding:6px 12px; border-radius:8px; text-decoration:none; font-weight:bold;">A4</a>
            <a href="{{ request()->fullUrlWithQuery(['paper' => 'f4']) }}" style="color:#fff; background:{{ $isF4 ? '#059669' : '#334155' }}; padding:6px 12px; border-radius:8px; text-decoration:none; font-weight:bold;">F4</a>
            <button type="button" onclick="window.print()" style="background:#f59e0b; color:#111; border:none; padding:6px 14px; border-radius:8px; font-weight:bold; cursor:pointer;">🖨️ Cetak Sekarang</button>
        </div>
    </div>

    <div class="sheet">
        @if(!empty($actualKopUrl))
            <img src="{{ $actualKopUrl }}" alt="KOP {{ $schoolName }}" class="kop-img">
        @else
            <div class="kop-fallback">
                <div style="font-size:10pt; font-weight:bold;">PEMERINTAH PROVINSI JAWA BARAT • DINAS PENDIDIKAN</div>
                <div style="font-size:13pt; font-weight:bold;">{{ strtoupper($schoolName) }}</div>
                <div style="font-size:8.5pt;">Laporan Resmi Program Tadarus Al-Qur'an Terverifikasi Warga Sekolah</div>
            </div>
        @endif

        <div class="title-block">
            <h2>LAPORAN REKAPITULASI & VERIFIKASI TADARUS AL-QUR'AN</h2>
            <p>{{ $range['label'] }} • Unsur: {{ $filters['group'] === 'all' ? 'Semua Warga (Siswa, Guru, Kepala Sekolah & TU)' : ($groupLabels[$filters['group']] ?? ucfirst($filters['group'])) }}</p>
        </div>

        <h4 style="margin:8px 0 4px 0; font-size:9.5pt;">A. Rekapitulasi Partisipasi per Unsur Warga Sekolah</h4>
        <table>
            <thead>
                <tr>
                    <th>Unsur Warga Sekolah</th>
                    <th class="text-center">Jumlah Wajib/Aktif</th>
                    <th class="text-center">Sudah Tadarus (Sah)</th>
                    <th class="text-center">Belum Tadarus</th>
                    <th class="text-center">Capaian (%)</th>
                    <th class="text-center">Total Ayat Sah</th>
                    <th class="text-center">Durasi (Mnt)</th>
                    <th class="text-center">Anomali / Pending</th>
                </tr>
            </thead>
            <tbody>
                @foreach($group_breakdown as $grp)
                    <tr>
                        <td><strong>{{ $grp['label'] }}</strong></td>
                        <td class="text-center">{{ $grp['total_members'] }}</td>
                        <td class="text-center">{{ $grp['valid_participants'] }}</td>
                        <td class="text-center">{{ $grp['not_yet_count'] }}</td>
                        <td class="text-center">{{ $grp['participation_pct'] }}%</td>
                        <td class="text-center">{{ number_format($grp['valid_ayahs']) }}</td>
                        <td class="text-center">{{ number_format($grp['valid_minutes']) }}</td>
                        <td class="text-center">{{ $grp['flagged_sessions'] }}</td>
                    </tr>
                @endforeach
                <tr style="background:#f8fafc; font-weight:bold;">
                    <td>TOTAL KESELURUHAN</td>
                    <td class="text-center">{{ $summary['total_members'] }}</td>
                    <td class="text-center">{{ $summary['valid_participants'] }}</td>
                    <td class="text-center">{{ $summary['not_yet_participants'] }}</td>
                    <td class="text-center">{{ $summary['participation_pct'] }}%</td>
                    <td class="text-center">{{ number_format($summary['valid_ayahs']) }}</td>
                    <td class="text-center">{{ number_format($summary['valid_minutes']) }}</td>
                    <td class="text-center">{{ $summary['flagged_sessions'] }}</td>
                </tr>
            </tbody>
        </table>

        <h4 style="margin:10px 0 4px 0; font-size:9.5pt;">B. Rincian Catatan Pelaksanaan & Status Keabsahan Tadarus</h4>
        <table>
            <thead>
                <tr>
                    <th class="text-center" style="width:28px;">No</th>
                    <th>Nama Pembaca</th>
                    <th>Unsur / Kelas</th>
                    <th>Surat & Ayat</th>
                    <th class="text-center">Jml Ayat</th>
                    <th class="text-center">Durasi</th>
                    <th class="text-center">Skor</th>
                    <th>Status Verifikasi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $idx => $log)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td>{{ $log->user?->getOfficialName() ?: ($log->user?->name ?? '-') }}</td>
                        <td>{{ $log->group_label }}{{ $log->schoolClass ? ' ('.$log->schoolClass->name.')' : '' }}</td>
                        <td>{{ $log->surah_name }} : {{ $log->ayah_start }}–{{ $log->ayah_end }} ({{ $log->reading_date?->format('d/m/Y') }})</td>
                        <td class="text-center">{{ $log->total_ayahs }}</td>
                        <td class="text-center">{{ $log->duration_formatted }}</td>
                        <td class="text-center">{{ $log->validity_score }}%</td>
                        <td>{{ $log->status_label }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center">Belum ada data catatan tadarus pada periode terpilih.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="sig-grid">
            <div class="sig-box">
                <div>Mengetahui,</div>
                <div><strong>Koordinator Program Keagamaan</strong></div>
                <div class="sig-space"></div>
                <div><strong><u>{{ $coordinatorName }}</u></strong></div>
                <div>NIP. {{ $coordinatorNip }}</div>
            </div>
            <div class="sig-box">
                <div>Lengkong, {{ $printedAt->translatedFormat('d F Y') }}</div>
                <div><strong>Kepala {{ $schoolName }}</strong></div>
                <div class="sig-space"></div>
                <div><strong><u>{{ $headmasterName }}</u></strong></div>
                <div>NIP. {{ $headmasterNip }}</div>
            </div>
        </div>
    </div>
</body>
</html>
