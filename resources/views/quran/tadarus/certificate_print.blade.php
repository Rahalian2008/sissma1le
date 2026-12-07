<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Piagam Penghargaan Tadarus Al-Qur'an - {{ $entry['name'] }}</title>
    @php
        $isF4 = strtolower((string) request('paper', 'a4')) === 'f4';
        $schoolName = $school['school_name'] ?? 'SMA Negeri 1 Lengkong';
        $schoolRegency = $school['school_regency'] ?? 'Sukabumi';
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
            'guru' => ['bg' => '#eff6ff', 'border' => '#1d4ed8', 'text' => '#1e3a8a', 'badge' => 'KATEGORI DEWAN GURU'],
            'tu' => ['bg' => '#fffbeb', 'border' => '#b45309', 'text' => '#78350f', 'badge' => 'KATEGORI STAF TATA USAHA (TU)'],
            default => ['bg' => '#ecfdf5', 'border' => '#047857', 'text' => '#064e3b', 'badge' => 'KATEGORI PESERTA DIDIK (SISWA)'],
        };
    @endphp
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Cinzel:wght@600;700;800&family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,600&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <style>
        @page {
            size: {{ $isF4 ? '330mm 215mm' : '297mm 210mm' }};
            margin: 6mm;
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
            padding: 0 0 28px 0;
        }
        .no-print-bar {
            background: rgba(15, 23, 42, 0.96);
            border-bottom: 1px solid rgba(245, 158, 11, 0.3);
            color: #f8fafc;
            padding: 10px 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            position: sticky;
            top: 0;
            z-index: 50;
            backdrop-filter: blur(10px);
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
            transition: transform 0.15s ease, opacity 0.15s ease;
        }
        .btn-tool:hover { opacity: 0.92; }
        .btn-gold { background: linear-gradient(135deg, #f59e0b, #d97706); color: #0f172a; }
        .btn-emerald { background: #059669; color: #fff; }
        .btn-slate { background: #334155; color: #e2e8f0; }
        .btn-print { background: linear-gradient(135deg, #fbbf24, #f59e0b); color: #0f172a; box-shadow: 0 2px 10px rgba(245, 158, 11, 0.35); }
        .info-toast {
            max-width: {{ $isF4 ? '316mm' : '285mm' }};
            margin: 12px auto 0 auto;
            padding: 9px 14px;
            border-radius: 10px;
            background: rgba(16, 185, 129, 0.15);
            border: 1px solid rgba(52, 211, 153, 0.45);
            color: #a7f3d0;
            font-size: 12px;
            font-weight: 700;
        }

        .cert-sheet {
            width: {{ $isF4 ? '316mm' : '285mm' }};
            height: {{ $isF4 ? '201mm' : '196mm' }};
            margin: 16px auto;
            background: linear-gradient(135deg, #064e3b 0%, #022c22 50%, #064e3b 100%);
            padding: 4.5mm;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.55);
            position: relative;
            overflow: hidden;
        }
        .frame-gold-outer {
            border: 2px solid #f59e0b;
            padding: 2mm;
            height: 100%;
            width: 100%;
            background: #fefcf6;
            position: relative;
        }
        .frame-emerald-mid {
            border: 3px double #065f46;
            padding: 1.8mm;
            height: 100%;
            width: 100%;
            position: relative;
        }
        .frame-gold-inner {
            border: 1.5px solid #d97706;
            height: 100%;
            width: 100%;
            padding: {{ $isF4 ? '7mm 15mm 6mm 15mm' : '6mm 13mm 5.5mm 13mm' }};
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            text-align: center;
            background:
                radial-gradient(circle at 12% 15%, rgba(16, 185, 129, 0.06), transparent 42%),
                radial-gradient(circle at 88% 85%, rgba(217, 119, 6, 0.08), transparent 44%),
                linear-gradient(180deg, #fffef9 0%, #faf6ea 100%);
            overflow: hidden;
        }
        .islamic-pattern-bg {
            position: absolute;
            inset: 0;
            opacity: 0.045;
            pointer-events: none;
            background-image: url("data:image/svg+xml,%3Csvg width='64' height='64' viewBox='0 0 64 64' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' stroke='%23065f46' stroke-width='1'%3E%3Cpolygon points='32,4 40,24 60,32 40,40 32,60 24,40 4,32 24,24'/%3E%3Crect x='14' y='14' width='36' height='36' transform='rotate(45 32 32)'/%3E%3C/g%3E%3C/svg%3E");
            background-size: 48px 48px;
        }
        .corner-ornament {
            position: absolute;
            width: 44px;
            height: 44px;
            pointer-events: none;
            z-index: 2;
        }
        .corner-tl { top: 4px; left: 4px; }
        .corner-tr { top: 4px; right: 4px; transform: scaleX(-1); }
        .corner-bl { bottom: 4px; left: 4px; transform: scaleY(-1); }
        .corner-br { bottom: 4px; right: 4px; transform: scale(-1, -1); }

        .content-layer {
            position: relative;
            z-index: 3;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .bismillah-row {
            font-family: 'Amiri', Georgia, serif;
            font-size: {{ $isF4 ? '16pt' : '15pt' }};
            font-weight: 700;
            color: #065f46;
            line-height: 1.1;
            margin-bottom: 2px;
        }
        .header-band {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            padding-bottom: 4px;
            border-bottom: 1.5px solid rgba(217, 119, 6, 0.35);
            max-width: 215mm;
            margin: 0 auto;
        }
        .header-band img {
            width: 44px;
            height: 44px;
            object-fit: contain;
        }
        .gov-line {
            font-size: 7.5pt;
            font-weight: 800;
            letter-spacing: 0.16em;
            color: #047857;
            text-transform: uppercase;
        }
        .school-line {
            font-family: 'Cinzel', Georgia, serif;
            font-size: 11.5pt;
            font-weight: 800;
            letter-spacing: 0.08em;
            color: #0f172a;
            text-transform: uppercase;
        }

        .title-block {
            margin: 2px 0;
        }
        .cert-title {
            font-family: 'Cinzel', Georgia, serif;
            font-size: {{ $isF4 ? '28pt' : '25pt' }};
            font-weight: 800;
            letter-spacing: 0.14em;
            color: #064e3b;
            margin: 0;
            line-height: 1.08;
            text-transform: uppercase;
            text-shadow: 0 1px 0 rgba(217, 119, 6, 0.25);
        }
        .gold-divider {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin: 3px auto 2px auto;
            max-width: 140mm;
        }
        .gold-divider span {
            height: 1.5px;
            flex: 1;
            background: linear-gradient(90deg, transparent, #d97706, transparent);
        }
        .gold-diamond {
            width: 7px;
            height: 7px;
            background: #d97706;
            transform: rotate(45deg);
            flex: 0 0 auto !important;
        }
        .cert-number {
            font-size: 8.5pt;
            font-weight: 700;
            color: #475569;
            letter-spacing: 0.05em;
        }

        .award-banner {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 3.5px 18px;
            border-radius: 999px;
            background: {{ $categoryAccent['bg'] }};
            border: 1.5px solid {{ $categoryAccent['border'] }};
            color: {{ $categoryAccent['text'] }};
            font-size: 8.8pt;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            margin: 4px auto 2px auto;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.06);
        }

        .recipient-block {
            margin: 2px 0;
        }
        .presented-to {
            font-size: 9pt;
            font-weight: 600;
            color: #475569;
            letter-spacing: 0.02em;
        }
        .recipient-name {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: {{ $isF4 ? '24pt' : '21.5pt' }};
            font-weight: 800;
            color: #0f172a;
            line-height: 1.15;
            padding: 2px 30px 4px 30px;
            margin: 2px auto 3px auto;
            display: inline-block;
            border-bottom: 2px solid #d97706;
        }
        .recipient-meta {
            font-size: 8.8pt;
            font-weight: 700;
            color: #065f46;
            margin-bottom: 4px;
        }
        .citation-text {
            font-size: {{ $isF4 ? '10.2pt' : '9.6pt' }};
            line-height: 1.48;
            color: #1e293b;
            max-width: {{ $isF4 ? '245mm' : '228mm' }};
            margin: 0 auto 4px auto;
        }
        .period-chip {
            display: inline-block;
            padding: 1px 8px;
            border-radius: 5px;
            background: #fef3c7;
            border: 1px solid #f59e0b;
            color: #92400e;
            font-weight: 800;
            font-size: 9pt;
        }

        .metrics-ribbon {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
            max-width: 215mm;
            margin: 4px auto;
            width: 100%;
        }
        .metric-card {
            background: #ffffff;
            border: 1.5px solid rgba(5, 150, 105, 0.35);
            border-top: 3px solid #059669;
            border-radius: 10px;
            padding: 5px 8px;
            box-shadow: 0 2px 8px rgba(6, 78, 59, 0.06);
        }
        .metric-card.gold-top {
            border-color: rgba(217, 119, 6, 0.45);
            border-top-color: #d97706;
            background: linear-gradient(180deg, #fffdf5, #ffffff);
        }
        .metric-value {
            font-size: {{ $isF4 ? '13pt' : '12pt' }};
            font-weight: 800;
            color: #064e3b;
            line-height: 1.15;
        }
        .metric-card.gold-top .metric-value {
            color: #b45309;
        }
        .metric-label {
            font-size: 7.2pt;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
            margin-top: 1px;
        }

        .footer-grid {
            display: grid;
            grid-template-columns: 1fr auto 1fr;
            align-items: end;
            gap: 18px;
            margin-top: 4px;
            font-size: 9pt;
            color: #1e293b;
        }
        .sig-box {
            text-align: center;
            line-height: 1.3;
        }
        .sig-role {
            font-weight: 800;
            color: #064e3b;
            font-size: 9pt;
        }
        .sig-space {
            height: {{ $isF4 ? '42px' : '38px' }};
        }
        .sig-name {
            font-weight: 800;
            color: #0f172a;
            text-decoration: underline;
            font-size: 9.2pt;
        }
        .sig-nip {
            font-size: 8pt;
            color: #475569;
            font-weight: 600;
        }
        .seal-wrap {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding-bottom: 2px;
        }

        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .no-print-bar,
            .info-toast {
                display: none !important;
            }
            .cert-sheet {
                margin: 0;
                box-shadow: none;
                width: 100%;
                height: {{ $isF4 ? '202mm' : '196mm' }};
            }
        }
    </style>
</head>
<body>
    <div class="no-print-bar">
        <div class="toolbar-info">
            <strong>🏆 Piagam Penghargaan Tadarus Al-Qur'an</strong>
            <span>{{ $entry['name'] }} • {{ $rank_title }} • {{ $categoryAccent['badge'] }}</span>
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
                <button type="submit" name="auto_winner" value="1" class="btn-tool btn-gold" title="Otomatis tampilkan peraih peringkat #1 pada rentang tanggal & kategori terpilih">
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
        <div class="frame-gold-outer">
            <div class="frame-emerald-mid">
                <div class="frame-gold-inner">
                    <div class="islamic-pattern-bg"></div>

                    <!-- Corner Arabesque SVG Ornaments -->
                    @foreach(['corner-tl', 'corner-tr', 'corner-bl', 'corner-br'] as $cornerClass)
                        <svg class="corner-ornament {{ $cornerClass }}" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M4 4H46C34 10 28 16 24 24C16 28 10 34 4 46V4Z" fill="#d97706" fill-opacity="0.14"/>
                            <path d="M4 4H54M4 4V54M11 11H40C30 16 22 24 17 34V11H11ZM4 24C12 20 20 12 24 4" stroke="#b45309" stroke-width="1.8" stroke-linecap="round"/>
                            <circle cx="15" cy="15" r="2.6" fill="#065f46"/>
                        </svg>
                    @endforeach

                    <div class="content-layer">
                        <!-- Top Header -->
                        <div>
                            <div class="bismillah-row">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</div>
                            <div class="header-band">
                                <img src="{{ $logoUrl }}" alt="Logo {{ $schoolName }}">
                                <div style="text-align:left;">
                                    <div class="gov-line">PEMERINTAH PROVINSI JAWA BARAT • DINAS PENDIDIKAN</div>
                                    <div class="school-line">{{ strtoupper($schoolName) }}</div>
                                </div>
                            </div>
                        </div>

                        <!-- Certificate Heading & Rank Ribbon -->
                        <div class="title-block">
                            <h1 class="cert-title">PIAGAM PENGHARGAAN</h1>
                            <div class="gold-divider">
                                <span></span>
                                <span class="gold-diamond"></span>
                                <span></span>
                            </div>
                            <div class="cert-number">Nomor: {{ $certificate_number }}</div>
                            <div class="award-banner">
                                <span>★</span>
                                <span>{{ $rank_title }} • {{ $categoryAccent['badge'] }}</span>
                                <span>★</span>
                            </div>
                        </div>

                        <!-- Recipient & Achievement Statement -->
                        <div class="recipient-block">
                            <div class="presented-to">Diberikan dengan penuh rasa syukur dan apresiasi kepada:</div>
                            <div class="recipient-name">{{ $entry['name'] }}</div>
                            <div class="recipient-meta">
                                {{ $entry['subtitle'] }} • ID / NISN / NIP: {{ $entry['identifier'] }}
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

                        <!-- Signatures + Official Gold Seal -->
                        <div class="footer-grid">
                            <div class="sig-box">
                                <div>Mengetahui,</div>
                                <div class="sig-role">Koordinator Program Keagamaan</div>
                                <div class="sig-space"></div>
                                <div class="sig-name">{{ $coordinatorName }}</div>
                                <div class="sig-nip">NIP. {{ $coordinatorNip }}</div>
                            </div>

                            <div class="seal-wrap">
                                <svg width="72" height="72" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
                                    <defs>
                                        <linearGradient id="goldSealGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                            <stop offset="0%" stop-color="#fde68a"/>
                                            <stop offset="45%" stop-color="#f59e0b"/>
                                            <stop offset="100%" stop-color="#b45309"/>
                                        </linearGradient>
                                    </defs>
                                    <circle cx="50" cy="50" r="45" fill="url(#goldSealGrad)" stroke="#92400e" stroke-width="2" stroke-dasharray="4 2"/>
                                    <circle cx="50" cy="50" r="38" fill="#fffbeb" stroke="#d97706" stroke-width="1.5"/>
                                    <circle cx="50" cy="50" r="33" fill="#065f46" stroke="#f59e0b" stroke-width="1.5"/>
                                    <text x="50" y="38" text-anchor="middle" fill="#fde68a" font-size="7.2" font-weight="800" font-family="sans-serif">TADARUS</text>
                                    <text x="50" y="51" text-anchor="middle" fill="#ffffff" font-size="12" font-weight="800" font-family="serif">★ #{{ $entry['rank'] }} ★</text>
                                    <text x="50" y="63" text-anchor="middle" fill="#fde68a" font-size="5.6" font-weight="800" font-family="sans-serif">SAH • TERVERIFIKASI</text>
                                </svg>
                            </div>

                            <div class="sig-box">
                                <div>Lengkong, {{ $issued_at->translatedFormat('d F Y') }}</div>
                                <div class="sig-role">Kepala {{ $schoolName }}</div>
                                <div class="sig-space"></div>
                                <div class="sig-name">{{ $headmasterName }}</div>
                                <div class="sig-nip">NIP. {{ $headmasterNip }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
