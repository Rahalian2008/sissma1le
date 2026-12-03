<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Piagam Penghargaan Tadarus Al-Qur'an - {{ $entry['name'] }}</title>
    @php
        $isF4 = strtolower(request('paper', 'a4')) === 'f4';
        $schoolName = $school['school_name'] ?? 'SMA NEGERI 1 LENGKONG';
        $rawLogo = $school['school_logo'] ?? ($school['logo'] ?? \App\Models\SchoolSetting::get('school_logo', 'images/logo.png'));
        $logoUrl = $rawLogo ? (str_starts_with($rawLogo, 'http') || str_starts_with($rawLogo, 'images/') ? asset($rawLogo) : asset('storage/'.$rawLogo)) : asset('images/logo.png');
    @endphp
    <style>
        @page {
            size: {{ $isF4 ? '330mm 215mm' : 'A4 landscape' }};
            margin: 8mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'Georgia', 'Times New Roman', serif;
            background: #e2e8f0;
            color: #0f172a;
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
        .cert-page {
            width: {{ $isF4 ? '314mm' : '281mm' }};
            min-height: {{ $isF4 ? '198mm' : '192mm' }};
            margin: 16px auto;
            background: #fffdf7;
            padding: 10mm;
            box-shadow: 0 12px 32px rgba(0,0,0,0.18);
            position: relative;
        }
        .outer-frame {
            border: 5px double #065f46;
            padding: 6mm;
            height: 100%;
            position: relative;
        }
        .inner-frame {
            border: 2px solid #d97706;
            padding: 9mm 14mm;
            text-align: center;
            height: 100%;
            background: radial-gradient(circle at top right, rgba(16,185,129,0.06), transparent 55%),
                        radial-gradient(circle at bottom left, rgba(245,158,11,0.08), transparent 55%);
        }
        .header-row {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 14px;
            margin-bottom: 6px;
        }
        .header-row img {
            width: 58px;
            height: 58px;
            object-fit: contain;
        }
        .school-title {
            font-family: system-ui, -apple-system, sans-serif;
            font-size: 11pt;
            font-weight: 800;
            letter-spacing: 1px;
            color: #065f46;
            text-transform: uppercase;
        }
        .cert-heading {
            font-size: 27pt;
            font-weight: bold;
            letter-spacing: 3px;
            color: #064e3b;
            margin: 4px 0 2px 0;
            text-transform: uppercase;
        }
        .cert-number {
            font-family: system-ui, -apple-system, sans-serif;
            font-size: 9.5pt;
            color: #475569;
            margin-bottom: 12px;
        }
        .award-pill {
            display: inline-block;
            padding: 4px 18px;
            border-radius: 999px;
            background: #fef3c7;
            border: 1.5px solid #d97706;
            color: #92400e;
            font-family: system-ui, -apple-system, sans-serif;
            font-size: 10pt;
            font-weight: 800;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            margin-bottom: 10px;
        }
        .recipient-name {
            font-size: 23pt;
            font-weight: bold;
            color: #0f172a;
            border-bottom: 2px solid #d97706;
            display: inline-block;
            padding: 2px 26px 4px 26px;
            margin: 6px 0 6px 0;
        }
        .recipient-meta {
            font-family: system-ui, -apple-system, sans-serif;
            font-size: 10pt;
            color: #334155;
            font-weight: 600;
            margin-bottom: 12px;
        }
        .body-text {
            font-size: 11.5pt;
            line-height: 1.55;
            color: #1e293b;
            max-width: 220mm;
            margin: 0 auto 14px auto;
        }
        .metric-highlight {
            display: inline-flex;
            gap: 24px;
            padding: 8px 22px;
            border-radius: 12px;
            background: #ecfdf5;
            border: 1.5px solid #059669;
            font-family: system-ui, -apple-system, sans-serif;
            margin-bottom: 14px;
        }
        .metric-item strong {
            display: block;
            font-size: 13pt;
            color: #065f46;
        }
        .metric-item span {
            font-size: 8.5pt;
            color: #475569;
            text-transform: uppercase;
            font-weight: 700;
        }
        .sig-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin-top: 10px;
            font-size: 10pt;
        }
        .sig-space {
            height: 46px;
        }
        @media print {
            body { background: #fff; }
            .no-print-bar { display: none !important; }
            .cert-page { margin: 0; box-shadow: none; width: 100%; min-height: auto; padding: 0; }
        }
    </style>
</head>
<body>
    <div class="no-print-bar">
        <div>
            <strong>Piagam Penghargaan Tadarus Al-Qur'an</strong> • {{ $entry['name'] }} ({{ $rank_title }})
        </div>
        <div style="display:flex; gap:8px; align-items:center;">
            <a href="{{ request()->fullUrlWithQuery(['paper' => 'a4']) }}" style="color:#fff; background:{{ !$isF4 ? '#059669' : '#334155' }}; padding:6px 12px; border-radius:8px; text-decoration:none; font-weight:bold;">A4 Landscape</a>
            <a href="{{ request()->fullUrlWithQuery(['paper' => 'f4']) }}" style="color:#fff; background:{{ $isF4 ? '#059669' : '#334155' }}; padding:6px 12px; border-radius:8px; text-decoration:none; font-weight:bold;">F4 Landscape</a>
            <button type="button" onclick="window.print()" style="background:#f59e0b; color:#111; border:none; padding:6px 14px; border-radius:8px; font-weight:bold; cursor:pointer;">🖨️ Cetak Piagam</button>
        </div>
    </div>

    <div class="cert-page">
        <div class="outer-frame">
            <div class="inner-frame">
                <div class="header-row">
                    <img src="{{ $logoUrl }}" alt="Logo {{ $schoolName }}">
                    <div style="text-align:left;">
                        <div class="school-title">PEMERINTAH PROVINSI JAWA BARAT • DINAS PENDIDIKAN</div>
                        <div class="school-title" style="font-size:13pt; color:#0f172a;">{{ strtoupper($schoolName) }}</div>
                    </div>
                </div>

                <div class="cert-heading">PIAGAM PENGHARGAAN</div>
                <div class="cert-number">Nomor: {{ $certificate_number }}</div>

                <div class="award-pill">
                    {{ $rank_title }} • {{ strtoupper($category['title']) }}
                </div>

                <div style="font-size:10.5pt; color:#475569; margin-top:2px;">Diberikan dengan penuh rasa syukur dan apresiasi kepada:</div>
                <div class="recipient-name">{{ $entry['name'] }}</div>
                <div class="recipient-meta">
                    {{ $entry['subtitle'] }} • ID/NIP/NISN: {{ $entry['identifier'] }}
                </div>

                <p class="body-text">
                    Atas keaktifan, ketekunan, dan pencapaian <strong>bacaan ayat Al-Qur'an terverifikasi terbanyak</strong> pada <strong>{{ $period_title }}</strong> (<em>{{ $range['label'] }}</em>) di lingkungan {{ $schoolName }}. Semoga menjadi amal jariyah dan teladan bagi seluruh warga sekolah.
                </p>

                <div class="metric-highlight">
                    <div class="metric-item">
                        <strong>{{ number_format($entry['total_ayahs']) }} Ayat</strong>
                        <span>Total Ayat Terverifikasi</span>
                    </div>
                    <div class="metric-item">
                        <strong>{{ $entry['surahs_count'] }} Surat</strong>
                        <span>Surat Dibaca</span>
                    </div>
                    <div class="metric-item">
                        <strong>{{ $entry['total_minutes'] }} Menit</strong>
                        <span>Durasi Fokus Baca</span>
                    </div>
                    <div class="metric-item">
                        <strong>{{ $entry['avg_validity'] }}%</strong>
                        <span>Skor Keabsahan</span>
                    </div>
                </div>

                <div class="sig-grid">
                    <div>
                        <div>Mengetahui,</div>
                        <div><strong>Koordinator Program Keagamaan</strong></div>
                        <div class="sig-space"></div>
                        <div><strong><u>{{ $coordinatorName }}</u></strong></div>
                        <div>NIP. {{ $coordinatorNip }}</div>
                    </div>
                    <div>
                        <div>Lengkong, {{ $issued_at->translatedFormat('d F Y') }}</div>
                        <div><strong>Kepala {{ $schoolName }}</strong></div>
                        <div class="sig-space"></div>
                        <div><strong><u>{{ $headmasterName }}</u></strong></div>
                        <div>NIP. {{ $headmasterNip }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
