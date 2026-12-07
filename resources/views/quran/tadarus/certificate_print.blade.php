<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Piagam Penghargaan Tadarus Al-Qur'an - {{ $entry['name'] }}</title>
    @php
        $isF4 = strtolower((string) request('paper', 'a4')) === 'f4';
        $schoolName = $school['school_name'] ?? 'SMA Negeri 1 Lengkong';
        $schoolSubdistrict = $school['school_subdistrict'] ?? 'Lengkong';
        $rawLogo = $school['school_logo'] ?? ($school['logo'] ?? \App\Models\SchoolSetting::get('school_logo', 'images/logo.png'));
        $logoUrl = $rawLogo
            ? (str_starts_with($rawLogo, 'http') || str_starts_with($rawLogo, 'images/')
                ? asset($rawLogo)
                : asset('storage/'.$rawLogo))
            : asset('images/logo.png');

        $startFormatted = \Carbon\Carbon::parse($range['start_date'], 'Asia/Jakarta')->translatedFormat('d F Y');
        $endFormatted = \Carbon\Carbon::parse($range['end_date'], 'Asia/Jakarta')->translatedFormat('d F Y');
        $currentCat = $category['key'] ?? 'siswa';
        $categoryAccent = match ($currentCat) {
            'guru' => ['bg' => '#0b1e3b', 'border' => '#d4af37', 'text' => '#fef3c7', 'badge' => 'KATEGORI DEWAN GURU'],
            'tu' => ['bg' => '#78350f', 'border' => '#f59e0b', 'text' => '#fef3c7', 'badge' => 'KATEGORI STAF TATA USAHA (TU)'],
            default => ['bg' => '#043927', 'border' => '#d4af37', 'text' => '#fef3c7', 'badge' => 'KATEGORI PESERTA DIDIK (SISWA)'],
        };
    @endphp
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Cinzel:wght@600;700;800&family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,500&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <style>
        @page {
            size: {{ $isF4 ? '330mm 215mm' : '297mm 210mm' }};
            margin: 0;
        }
        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            background: radial-gradient(circle at top, #0f172a, #020617);
            color: #0f172a;
            margin: 0;
            padding: 20px 14px 30px 14px;
            display: flex;
            flex-direction: column;
            align-items: center;
            min-height: 100vh;
        }
        .no-print-bar {
            width: 100%;
            max-width: {{ $isF4 ? '330mm' : '297mm' }};
            background: rgba(15, 23, 42, 0.96);
            border: 1px solid rgba(212, 175, 55, 0.3);
            border-radius: 14px;
            color: #f8fafc;
            padding: 12px 18px;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            backdrop-filter: blur(10px);
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.45);
        }
        .toolbar-info {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        .toolbar-info strong {
            font-size: 13px;
            color: #fcd34d;
        }
        .toolbar-info span {
            font-size: 11px;
            color: #cbd5e1;
        }
        .toolbar-form {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }
        .toolbar-field {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        .toolbar-field label {
            font-size: 9px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #94a3b8;
        }
        .toolbar-input {
            background: #1e293b;
            border: 1px solid #475569;
            color: #f8fafc;
            font-size: 11px;
            font-weight: 700;
            padding: 5px 8px;
            border-radius: 8px;
            outline: none;
        }
        .btn-tool {
            border: none;
            border-radius: 8px;
            padding: 7px 12px;
            font-size: 11px;
            font-weight: 800;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: opacity 0.15s ease;
        }
        .btn-tool:hover { opacity: 0.92; }
        .btn-gold { background: linear-gradient(135deg, #f59e0b, #d97706); color: #0f172a; }
        .btn-emerald { background: #059669; color: #fff; }
        .btn-slate { background: #334155; color: #e2e8f0; }
        .btn-print { background: linear-gradient(135deg, #fbbf24, #f59e0b); color: #0f172a; box-shadow: 0 2px 10px rgba(245, 158, 11, 0.35); }

        .info-toast {
            width: 100%;
            max-width: {{ $isF4 ? '330mm' : '297mm' }};
            margin: 0 auto 14px auto;
            padding: 9px 14px;
            border-radius: 10px;
            background: rgba(16, 185, 129, 0.18);
            border: 1px solid rgba(52, 211, 153, 0.45);
            color: #a7f3d0;
            font-size: 12px;
            font-weight: 700;
        }

        .cert-sheet {
            width: {{ $isF4 ? '330mm' : '297mm' }};
            height: {{ $isF4 ? '215mm' : '210mm' }};
            max-width: {{ $isF4 ? '330mm' : '297mm' }};
            max-height: {{ $isF4 ? '215mm' : '210mm' }};
            background: #fffefa;
            position: relative;
            overflow: hidden;
            box-shadow: 0 28px 65px rgba(0, 0, 0, 0.72);
            display: flex;
            flex-direction: column;
        }

        .bg-emerald-glow {
            position: absolute;
            inset: 0;
            background:
                radial-gradient(circle at 18% 18%, rgba(16, 185, 129, 0.08), transparent 45%),
                radial-gradient(circle at 82% 82%, rgba(200, 155, 60, 0.1), transparent 46%),
                linear-gradient(180deg, #ffffff 0%, #fbf8ef 100%);
            z-index: 1;
            pointer-events: none;
        }

        .islamic-pattern-bg {
            position: absolute;
            inset: 0;
            opacity: 0.036;
            pointer-events: none;
            z-index: 2;
            background-image: url("data:image/svg+xml,%3Csvg width='64' height='64' viewBox='0 0 64 64' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' stroke='%23043927' stroke-width='0.9'%3E%3Cpolygon points='32,4 40,24 60,32 40,40 32,60 24,40 4,32 24,24'/%3E%3Crect x='14' y='14' width='36' height='36' transform='rotate(45 32 32)'/%3E%3C/g%3E%3C/svg%3E");
            background-size: 46px 46px;
        }

        /* Architectural Emerald + Gold Corner Accents (Compact 42mm agar bebas tumpang tindih tanda tangan) */
        .geo-ribbon-top-left {
            position: absolute;
            top: 0;
            left: 0;
            width: 42mm;
            height: 42mm;
            background: linear-gradient(135deg, #043927 0%, #043927 48%, #d4af37 48%, #d4af37 51%, transparent 51%);
            z-index: 5;
            pointer-events: none;
        }

        .geo-ribbon-bottom-right {
            position: absolute;
            bottom: 0;
            right: 0;
            width: 42mm;
            height: 42mm;
            background: linear-gradient(315deg, #043927 0%, #043927 48%, #d4af37 48%, #d4af37 51%, transparent 51%);
            z-index: 5;
            pointer-events: none;
        }

        .frame-outer {
            position: absolute;
            inset: 7mm;
            border: 1.5px solid #c89b3c;
            z-index: 8;
            pointer-events: none;
        }
        .frame-inner {
            position: absolute;
            inset: 9.5mm;
            border: 0.8px solid rgba(4, 57, 39, 0.25);
            z-index: 9;
            pointer-events: none;
        }

        .content-layer {
            position: relative;
            z-index: 20;
            height: 100%;
            width: 100%;
            padding: {{ $isF4 ? '13mm 28mm 12mm 28mm' : '12mm 26mm 11mm 26mm' }};
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            text-align: center;
        }

        /* Ceremonial Emblem + Bismillah Header (Tanpa Kop Surat Dinas) */
        .ceremonial-top {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 3px;
        }
        .crest-bismillah-wrap {
            display: inline-flex;
            align-items: center;
            gap: 12px;
        }
        .crest-ring {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            padding: 2.5px;
            background: linear-gradient(135deg, #f6e27a, #b48a28);
            box-shadow: 0 3px 10px rgba(4, 57, 39, 0.18);
        }
        .crest-inner {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 3px;
        }
        .crest-inner img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
        .bismillah-row {
            font-family: 'Amiri', Georgia, serif;
            font-size: {{ $isF4 ? '17.5pt' : '16.5pt' }};
            font-weight: 700;
            color: #043927;
            line-height: 1.1;
        }
        .program-kicker {
            font-size: 7.5pt;
            font-weight: 800;
            letter-spacing: 0.24em;
            text-transform: uppercase;
            color: #9a7015;
        }

        .title-block {
            margin: 0;
        }
        .cert-title {
            font-family: 'Cinzel', Georgia, serif;
            font-size: {{ $isF4 ? '28pt' : '26pt' }};
            font-weight: 800;
            letter-spacing: 0.16em;
            color: #043927;
            margin: 0;
            line-height: 1.06;
            text-transform: uppercase;
        }
        .gold-divider {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin: 4px auto 3px auto;
            max-width: 130mm;
        }
        .gold-divider span.line {
            height: 1.5px;
            flex: 1;
            background: linear-gradient(90deg, transparent, #c89b3c, transparent);
        }
        .gold-diamond {
            width: 6.5px;
            height: 6.5px;
            background: #c89b3c;
            transform: rotate(45deg);
        }
        .cert-number {
            display: inline-block;
            padding: 2px 12px;
            border-radius: 999px;
            background: #ecfdf5;
            border: 1px solid rgba(5, 150, 105, 0.3);
            font-size: 7.8pt;
            font-weight: 700;
            color: #065f46;
            letter-spacing: 0.04em;
        }

        .award-banner {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 4px 20px;
            border-radius: 999px;
            background: {{ $categoryAccent['bg'] }};
            border: 1.5px solid {{ $categoryAccent['border'] }};
            color: {{ $categoryAccent['text'] }};
            font-family: 'Cinzel', Georgia, serif;
            font-size: 8.8pt;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            margin: 5px auto 3px auto;
            box-shadow: 0 4px 12px rgba(4, 57, 39, 0.16);
        }

        .recipient-block {
            margin: 0;
        }
        .presented-to {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 9.5pt;
            font-style: italic;
            color: #475569;
        }
        .recipient-name {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: {{ $isF4 ? '25pt' : '23pt' }};
            font-weight: 800;
            color: #0f172a;
            line-height: 1.12;
            padding: 2px 28px 4px 28px;
            margin: 2px auto 3px auto;
            display: inline-block;
            border-bottom: 2px solid #c89b3c;
        }
        .recipient-meta {
            font-size: 8.8pt;
            font-weight: 700;
            color: #065f46;
            margin-bottom: 4px;
        }
        .citation-text {
            font-size: {{ $isF4 ? '9.8pt' : '9.3pt' }};
            line-height: 1.46;
            color: #1e293b;
            max-width: {{ $isF4 ? '235mm' : '218mm' }};
            margin: 0 auto 5px auto;
        }
        .period-chip {
            display: inline-block;
            padding: 1px 8px;
            border-radius: 5px;
            background: #fef3c7;
            border: 1px solid #d97706;
            color: #78350f;
            font-weight: 800;
            font-size: 9pt;
        }

        .metrics-ribbon {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
            max-width: 205mm;
            margin: 0 auto;
            width: 100%;
        }
        .metric-card {
            background: #ffffff;
            border: 1px solid rgba(5, 150, 105, 0.28);
            border-top: 3px solid #059669;
            border-radius: 10px;
            padding: 5px 8px;
            box-shadow: 0 2px 8px rgba(4, 57, 39, 0.05);
        }
        .metric-card.gold-top {
            border-color: rgba(200, 155, 60, 0.45);
            border-top-color: #c89b3c;
            background: linear-gradient(180deg, #fffdf6, #ffffff);
        }
        .metric-value {
            font-size: {{ $isF4 ? '12.5pt' : '11.5pt' }};
            font-weight: 800;
            color: #043927;
            line-height: 1.15;
        }
        .metric-card.gold-top .metric-value {
            color: #9a7015;
        }
        .metric-label {
            font-size: 7pt;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
            margin-top: 1px;
        }

        /* Footer: Hanya Segel Emas & Tanda Tangan Kepala Sekolah */
        .footer-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            align-items: center;
            gap: 24px;
            margin-top: 4px;
            padding: 0 28px 0 18px;
        }
        .seal-verification-box {
            display: flex;
            align-items: center;
            justify-content: flex-start;
            gap: 12px;
            text-align: left;
        }
        .seal-verification-meta {
            line-height: 1.35;
        }
        .seal-verification-meta .verify-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 999px;
            background: #ecfdf5;
            border: 1px solid #059669;
            color: #043927;
            font-size: 7pt;
            font-weight: 800;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            margin-bottom: 3px;
        }
        .seal-verification-meta div.meta-line {
            font-size: 7.5pt;
            color: #475569;
            font-weight: 600;
        }

        .sig-box {
            text-align: center;
            justify-self: end;
            min-width: 68mm;
            line-height: 1.3;
            font-size: 8.8pt;
            color: #1e293b;
        }
        .sig-date {
            font-size: 8pt;
            color: #475569;
            margin-bottom: 1px;
        }
        .sig-role {
            font-weight: 800;
            color: #043927;
            font-size: 9pt;
        }
        .sig-space {
            height: {{ $isF4 ? '42px' : '38px' }};
        }
        .sig-rule {
            width: 185px;
            height: 1px;
            background: #334155;
            margin: 0 auto 3px auto;
        }
        .sig-name {
            font-weight: 800;
            color: #0f172a;
            font-size: 9.2pt;
        }
        .sig-nip {
            font-size: 7.8pt;
            font-family: monospace;
            color: #475569;
            font-weight: 600;
        }

        @media print {
            body {
                background: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
                display: block !important;
            }
            .no-print-bar,
            .info-toast {
                display: none !important;
            }
            .cert-sheet {
                margin: 0 !important;
                box-shadow: none !important;
                width: {{ $isF4 ? '330mm' : '297mm' }} !important;
                height: {{ $isF4 ? '215mm' : '210mm' }} !important;
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }
        }
    </style>
</head>
<body>
    <div class="no-print-bar">
        <div class="toolbar-info">
            <strong>🏆 Piagam Penghargaan Tadarus Al-Qur'an</strong>
            <span>{{ $entry['name'] }} &bull; {{ $rank_title }} &bull; {{ $categoryAccent['badge'] }}</span>
        </div>

        <form method="GET" action="{{ route('quran.tadarus.certificate', ['user' => $entry['user_id']]) }}" class="toolbar-form">
            <input type="hidden" name="period" value="custom">
            <input type="hidden" name="paper" value="{{ $isF4 ? 'f4' : 'a4' }}">

            <div class="toolbar-field">
                <label>Dari Tanggal</label>
                <input type="date" name="start_date" value="{{ $range['start_date'] }}" class="toolbar-input" required>
            </div>
            <div class="toolbar-field">
                <label>Sampai Tanggal</label>
                <input type="date" name="end_date" value="{{ $range['end_date'] }}" class="toolbar-input" required>
            </div>
            <div class="toolbar-field">
                <label>Kategori</label>
                <select name="category" class="toolbar-input">
                    <option value="siswa" {{ $currentCat === 'siswa' ? 'selected' : '' }}>Siswa</option>
                    <option value="guru" {{ $currentCat === 'guru' ? 'selected' : '' }}>Dewan Guru</option>
                    <option value="tu" {{ $currentCat === 'tu' ? 'selected' : '' }}>Staf TU</option>
                </select>
            </div>

            @if($canSwitchWinner ?? true)
                <button type="submit" name="auto_winner" value="1" class="btn-tool btn-gold">
                    🏆 Pemenang Rentang Ini
                </button>
            @endif
            <button type="submit" class="btn-tool btn-emerald">
                Terapkan Tanggal
            </button>

            <a href="{{ request()->fullUrlWithQuery(['paper' => 'a4']) }}" class="btn-tool {{ !$isF4 ? 'btn-emerald' : 'btn-slate' }}">A4 Landscape</a>
            <a href="{{ request()->fullUrlWithQuery(['paper' => 'f4']) }}" class="btn-tool {{ $isF4 ? 'btn-emerald' : 'btn-slate' }}">F4 Landscape</a>
            <button type="button" onclick="window.print()" class="btn-tool btn-print">🖨️ Cetak Piagam</button>
        </form>
    </div>

    @if(session('info'))
        <div class="info-toast">ℹ️ {{ session('info') }}</div>
    @endif

    <div class="cert-sheet">
        <div class="bg-emerald-glow"></div>
        <div class="islamic-pattern-bg"></div>
        <div class="geo-ribbon-top-left"></div>
        <div class="geo-ribbon-bottom-right"></div>
        <div class="frame-outer"></div>
        <div class="frame-inner"></div>

        <div class="content-layer">
            <!-- Top Ceremonial Emblem & Bismillah (Tanpa Kop Surat Dinas) -->
            <div class="ceremonial-top">
                <div class="crest-bismillah-wrap">
                    <div class="crest-ring">
                        <div class="crest-inner">
                            <img src="{{ $logoUrl }}" alt="Logo {{ $schoolName }}">
                        </div>
                    </div>
                    <div class="bismillah-row">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</div>
                </div>
                <div class="program-kicker">APRESIASI GERAKAN TADARUS AL-QUR'AN &bull; {{ strtoupper($schoolName) }}</div>
            </div>

            <!-- Certificate Title & Number -->
            <div class="title-block">
                <h1 class="cert-title">PIAGAM PENGHARGAAN</h1>
                <div class="gold-divider">
                    <span class="line"></span>
                    <span class="gold-diamond"></span>
                    <span class="line"></span>
                </div>
                <div class="cert-number">Nomor: {{ $certificate_number }}</div>
                <div>
                    <div class="award-banner">
                        <span>★</span>
                        <span>{{ $rank_title }} &bull; {{ $categoryAccent['badge'] }}</span>
                        <span>★</span>
                    </div>
                </div>
            </div>

            <!-- Recipient & Achievement Statement -->
            <div class="recipient-block">
                <div class="presented-to">Diberikan dengan penuh rasa syukur dan apresiasi kepada:</div>
                <div class="recipient-name">{{ $entry['name'] }}</div>
                <div class="recipient-meta">
                    {{ $entry['subtitle'] }} &bull; ID / NISN / NIP: {{ $entry['identifier'] }}
                </div>
                <p class="citation-text">
                    Atas keaktifan, ketekunan, dan pencapaian <strong>bacaan ayat Al-Qur'an terverifikasi terbanyak</strong>
                    pada <strong>{{ $period_title }}</strong> rentang tanggal
                    <span class="period-chip">{{ $startFormatted }} s.d. {{ $endFormatted }}</span>
                    di lingkungan {{ $schoolName }}. Semoga menjadi amal jariyah, cahaya keberkahan, dan teladan mulia bagi seluruh warga sekolah.
                </p>
            </div>

            <!-- Metrics Ribbon -->
            <div class="metrics-ribbon">
                <div class="metric-card gold-top">
                    <div class="metric-value">{{ number_format($entry['total_ayahs']) }} Ayat</div>
                    <div class="metric-label">Total Ayat Terverifikasi</div>
                </div>
                <div class="metric-card">
                    <div class="metric-value">{{ $entry['surahs_count'] }} Surat</div>
                    <div class="metric-label">Surat Al-Qur'an Dibaca</div>
                </div>
                <div class="metric-card">
                    <div class="metric-value">{{ $entry['total_minutes'] }} Menit</div>
                    <div class="metric-label">Durasi Fokus Tadarus</div>
                </div>
                <div class="metric-card gold-top">
                    <div class="metric-value">{{ $entry['avg_validity'] }}%</div>
                    <div class="metric-label">Skor Keabsahan Audit</div>
                </div>
            </div>

            <!-- Official Gold Seal + Hanya Tanda Tangan Kepala Sekolah -->
            <div class="footer-grid">
                <div class="seal-verification-box">
                    <svg width="70" height="70" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg" style="flex-shrink:0;">
                        <defs>
                            <linearGradient id="goldSealGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                <stop offset="0%" stop-color="#fde68a"/>
                                <stop offset="45%" stop-color="#d4af37"/>
                                <stop offset="100%" stop-color="#9a7015"/>
                            </linearGradient>
                        </defs>
                        <circle cx="50" cy="50" r="45" fill="url(#goldSealGrad)" stroke="#78350f" stroke-width="1.8" stroke-dasharray="4 2"/>
                        <circle cx="50" cy="50" r="39" fill="#fffbeb" stroke="#c89b3c" stroke-width="1.2"/>
                        <circle cx="50" cy="50" r="34.5" fill="#043927" stroke="#f59e0b" stroke-width="1.2"/>
                        <text x="50" y="38" text-anchor="middle" fill="#fde68a" font-size="6.6" font-weight="800" font-family="sans-serif">TADARUS</text>
                        <text x="50" y="51" text-anchor="middle" fill="#ffffff" font-size="11" font-weight="800" font-family="serif">★ #{{ $entry['rank'] }} ★</text>
                        <text x="50" y="61.5" text-anchor="middle" fill="#fde68a" font-size="4.6" font-weight="800" font-family="sans-serif">SAH • TERVERIFIKASI</text>
                    </svg>
                    <div class="seal-verification-meta">
                        <span class="verify-badge">Sertifikat Resmi Tervalidasi</span>
                        <div class="meta-line">ID Piagam: {{ strtoupper(substr(md5($certificate_number), 0, 10)) }}</div>
                        <div class="meta-line">Program Tadarus Al-Qur'an Digital {{ $schoolName }}</div>
                    </div>
                </div>

                <div class="sig-box">
                    <div class="sig-date">Ditetapkan di: {{ $schoolSubdistrict }}, {{ $issued_at->translatedFormat('d F Y') }}</div>
                    <div class="sig-role">Kepala {{ $schoolName }}</div>
                    <div class="sig-space"></div>
                    <div class="sig-rule"></div>
                    <div class="sig-name">{{ $headmasterName }}</div>
                    <div class="sig-nip">NIP. {{ $headmasterNip }}</div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
