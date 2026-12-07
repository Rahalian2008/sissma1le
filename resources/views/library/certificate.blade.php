<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Piagam Penghargaan Duta Literasi - {{ $member->name }} | {{ $schoolName }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800;900&family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        @page {
            size: A4 landscape;
            margin: 0;
        }

        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        body {
            margin: 0;
            padding: 20px 14px 30px 14px;
            background: radial-gradient(circle at top, #0f172a, #020617);
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            color: #0f172a;
            display: flex;
            flex-direction: column;
            align-items: center;
            min-height: 100vh;
        }

        /* Toolbar Kontrol Non-Print */
        .no-print-toolbar {
            width: 100%;
            max-width: 297mm;
            background: rgba(15, 23, 42, 0.96);
            border: 1px solid rgba(212, 175, 55, 0.3);
            border-radius: 14px;
            padding: 12px 18px;
            margin-bottom: 16px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.45);
            color: #fff;
            backdrop-filter: blur(10px);
        }

        .btn-back {
            background: #1e293b;
            color: #e2e8f0;
            text-decoration: none;
            padding: 7px 14px;
            border-radius: 9px;
            font-size: 11.5px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border: 1px solid #334155;
            transition: all 0.2s;
            cursor: pointer;
        }
        .btn-back:hover { background: #334155; color: #fff; }

        .btn-winner {
            background: linear-gradient(135deg, #0284c7, #0369a1);
            color: #fff;
            border: none;
            padding: 7px 14px;
            border-radius: 9px;
            font-size: 11.5px;
            font-weight: 700;
            cursor: pointer;
        }

        .btn-apply {
            background: #475569;
            color: #fff;
            border: none;
            padding: 7px 14px;
            border-radius: 9px;
            font-size: 11.5px;
            font-weight: 700;
            cursor: pointer;
        }

        .btn-print-gold {
            background: linear-gradient(135deg, #f59e0b, #d97706);
            color: #0f172a;
            border: none;
            padding: 8px 18px;
            border-radius: 9px;
            font-size: 12px;
            font-weight: 800;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            box-shadow: 0 4px 14px rgba(245, 158, 11, 0.35);
            transition: all 0.2s;
        }
        .btn-print-gold:hover { transform: translateY(-1px); }

        /* Lembar Piagam Modern A4 Landscape (297mm x 210mm) */
        .certificate-sheet {
            width: 297mm;
            height: 210mm;
            max-width: 297mm;
            max-height: 210mm;
            background: #fffdf8;
            position: relative;
            overflow: hidden;
            box-shadow: 0 28px 65px rgba(0, 0, 0, 0.72);
            display: flex;
            flex-direction: column;
        }

        /* Architectural Geometric Accent Ribbons (Compact 42mm agar bebas tumpang tindih teks) */
        .geo-ribbon-top-left {
            position: absolute;
            top: 0;
            left: 0;
            width: 42mm;
            height: 42mm;
            background: linear-gradient(135deg, #0b1e3b 0%, #0b1e3b 48%, #d4af37 48%, #d4af37 51%, transparent 51%);
            z-index: 5;
            pointer-events: none;
        }

        .geo-ribbon-bottom-right {
            position: absolute;
            bottom: 0;
            right: 0;
            width: 42mm;
            height: 42mm;
            background: linear-gradient(315deg, #0b1e3b 0%, #0b1e3b 48%, #d4af37 48%, #d4af37 51%, transparent 51%);
            z-index: 5;
            pointer-events: none;
        }

        .bg-pearl-gradient {
            position: absolute;
            inset: 0;
            background:
                radial-gradient(circle at 20% 20%, rgba(212, 175, 55, 0.08), transparent 45%),
                radial-gradient(circle at 80% 80%, rgba(11, 30, 59, 0.06), transparent 45%),
                linear-gradient(180deg, #ffffff 0%, #fdfaf1 100%);
            z-index: 1;
            pointer-events: none;
        }

        .bg-micro-grid {
            position: absolute;
            inset: 0;
            opacity: 0.032;
            background-image: url("data:image/svg+xml,%3Csvg width='40' height='40' viewBox='0 0 40 40' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M20 0L40 20L20 40L0 20Z' fill='none' stroke='%230b1e3b' stroke-width='0.7'/%3E%3C/svg%3E");
            background-size: 32px 32px;
            z-index: 2;
            pointer-events: none;
        }

        /* Elegant Thin Double Architectural Border */
        .frame-outer {
            position: absolute;
            inset: 7mm;
            border: 1.5px solid #b48a28;
            z-index: 8;
            pointer-events: none;
        }

        .frame-inner {
            position: absolute;
            inset: 9.5mm;
            border: 0.75px solid rgba(11, 30, 59, 0.25);
            z-index: 9;
            pointer-events: none;
        }

        .watermark-emblem {
            position: absolute;
            top: 52%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 240px;
            height: 240px;
            opacity: 0.035;
            z-index: 3;
            pointer-events: none;
        }

        /* Content Container */
        .cert-content {
            position: relative;
            z-index: 20;
            height: 100%;
            width: 100%;
            padding: 13mm 26mm 12mm 26mm;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            text-align: center;
        }

        /* Ceremonial Badge Header (Tanpa Kop Dinas / Surat Resmi) */
        .ceremonial-header {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
        }

        .crest-ring {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            padding: 3px;
            background: linear-gradient(135deg, #f6e27a, #b48a28);
            box-shadow: 0 3px 10px rgba(180, 138, 40, 0.25);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .crest-inner {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            padding: 3px;
        }
        .crest-inner img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .award-kicker {
            font-size: 7.5pt;
            font-weight: 800;
            letter-spacing: 0.28em;
            text-transform: uppercase;
            color: #9a7015;
            margin-top: 2px;
        }

        /* Judul Piagam */
        .title-block {
            margin: 0;
        }
        .cert-main-title {
            font-family: 'Cinzel', Georgia, serif;
            font-size: 27pt;
            font-weight: 800;
            letter-spacing: 0.16em;
            color: #0b1e3b;
            margin: 0;
            line-height: 1.05;
            text-transform: uppercase;
        }
        .gold-accent-bar {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            max-width: 120mm;
            margin: 4px auto 3px auto;
        }
        .gold-accent-bar span.line {
            flex: 1;
            height: 1.5px;
            background: linear-gradient(90deg, transparent, #c89b3c, transparent);
        }
        .gold-accent-bar span.diamond {
            width: 6px;
            height: 6px;
            background: #c89b3c;
            transform: rotate(45deg);
        }
        .cert-sub-title {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 9pt;
            font-style: italic;
            color: #64748b;
            margin: 0;
        }
        .cert-reg-number {
            display: inline-block;
            margin-top: 3px;
            padding: 2px 12px;
            border-radius: 999px;
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            font-size: 7.8pt;
            font-weight: 700;
            color: #334155;
            letter-spacing: 0.04em;
        }

        /* Penerima Penghargaan */
        .recipient-section {
            margin: 2px 0;
        }
        .awarded-to {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 9.5pt;
            font-style: italic;
            color: #475569;
            margin: 0 0 2px 0;
        }
        .recipient-name {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 25pt;
            font-weight: 800;
            color: #0b1e3b;
            line-height: 1.12;
            margin: 0 auto;
            display: inline-block;
            padding: 0 26px 4px 26px;
            border-bottom: 2px solid #c89b3c;
        }
        .recipient-meta {
            font-size: 8.8pt;
            font-weight: 700;
            color: #475569;
            margin-top: 4px;
            letter-spacing: 0.03em;
        }

        .predicate-ribbon {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 4px 20px;
            border-radius: 999px;
            background: linear-gradient(135deg, #0b1e3b 0%, #163360 100%);
            border: 1.5px solid #d4af37;
            color: #fef3c7;
            margin: 6px auto 5px auto;
            box-shadow: 0 4px 12px rgba(11, 30, 59, 0.16);
        }
        .predicate-text {
            font-family: 'Cinzel', serif;
            font-size: 9.2pt;
            font-weight: 800;
            letter-spacing: 0.1em;
            text-transform: uppercase;
        }

        .citation-text {
            font-size: 9.4pt;
            line-height: 1.48;
            color: #1e293b;
            max-width: 205mm;
            margin: 0 auto 6px auto;
        }
        .period-pill {
            display: inline-block;
            padding: 1px 8px;
            border-radius: 5px;
            background: #fef3c7;
            border: 1px solid #d97706;
            color: #78350f;
            font-weight: 800;
        }

        /* Kartu Statistik Literasi Modern */
        .metrics-strip {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
            max-width: 175mm;
            margin: 0 auto;
            width: 100%;
        }
        .metric-card {
            background: #ffffff;
            border: 1px solid rgba(11, 30, 59, 0.14);
            border-top: 3px solid #c89b3c;
            border-radius: 10px;
            padding: 5px 10px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05);
        }
        .metric-card strong {
            display: block;
            font-size: 11.5pt;
            font-weight: 800;
            color: #0b1e3b;
        }
        .metric-card span {
            font-size: 7.2pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
        }

        /* Footer Tanda Tangan & Segel Resmi */
        .signatures-row {
            display: grid;
            grid-template-columns: 1fr 120px 1fr;
            align-items: end;
            gap: 12px;
            margin-top: 4px;
            padding: 0 10px;
        }
        .sig-block {
            text-align: center;
            line-height: 1.25;
        }
        .sig-location-date {
            font-size: 7.8pt;
            color: #475569;
            margin: 0 0 1px 0;
        }
        .sig-role-title {
            font-size: 8.6pt;
            font-weight: 800;
            color: #0b1e3b;
            margin: 0;
        }
        .sig-space {
            height: 40px;
        }
        .sig-rule {
            width: 175px;
            height: 1px;
            background: #334155;
            margin: 0 auto 3px auto;
        }
        .sig-name {
            font-size: 8.8pt;
            font-weight: 800;
            color: #0b1e3b;
        }
        .sig-nip {
            font-family: monospace;
            font-size: 7.6pt;
            color: #475569;
        }

        .seal-wrapper {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        .seal-cert-code {
            font-size: 6.5pt;
            font-family: monospace;
            color: #64748b;
            margin-top: 2px;
            letter-spacing: 0.04em;
        }

        @media print {
            .no-print-toolbar {
                display: none !important;
            }
            body {
                background: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
                display: block !important;
            }
            .certificate-sheet {
                box-shadow: none !important;
                margin: 0 !important;
                width: 297mm !important;
                height: 210mm !important;
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }
        }
    </style>
</head>
<body>

    <!-- TOP TOOLBAR (NON-PRINT) -->
    <div class="no-print-toolbar">
        <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
            <a href="{{ route('library.leaderboard', array_filter(['period' => $periodKey ?? 'month', 'start_date' => $startDateValue ?? null, 'end_date' => $endDateValue ?? null, 'type' => $typeFilter ?? 'all'])) }}" class="btn-back">
                <span>&larr;</span>
                <span>Kembali ke Leaderboard</span>
            </a>
            <div>
                <div style="font-size: 13px; font-weight: 800; color: #fcd34d;">Piagam Duta Literasi Perpustakaan Digital</div>
                <div style="font-size: 11px; color: #cbd5e1;">
                    Penerima: <strong style="color: #fff;">{{ $member->name }}</strong> ({{ $member->member_class_or_title }})
                    &bull; <span>{{ $period }}</span>
                </div>
            </div>
        </div>

        <form method="GET" action="{{ route('library.certificate', $member->id) }}" style="display: flex; align-items: flex-end; gap: 8px; flex-wrap: wrap;">
            <input type="hidden" name="period" value="custom">
            <input type="hidden" name="type" value="{{ $typeFilter ?? 'all' }}">
            <div>
                <label style="display:block; font-size:9.5px; font-weight:800; text-transform:uppercase; color:#94a3b8; margin-bottom:2px;">Dari Tanggal</label>
                <input type="date" name="start_date" value="{{ $startDateValue ?? '' }}" style="background:#0f172a; color:#f8fafc; border:1px solid #475569; border-radius:8px; padding:5px 8px; font-size:11px; font-weight:700;">
            </div>
            <div>
                <label style="display:block; font-size:9.5px; font-weight:800; text-transform:uppercase; color:#94a3b8; margin-bottom:2px;">Sampai Tanggal</label>
                <input type="date" name="end_date" value="{{ $endDateValue ?? '' }}" style="background:#0f172a; color:#f8fafc; border:1px solid #475569; border-radius:8px; padding:5px 8px; font-size:11px; font-weight:700;">
            </div>
            <button type="submit" name="auto_winner" value="1" class="btn-winner">
                <span>🏆 Pemenang Rentang Ini</span>
            </button>
            <button type="submit" class="btn-apply">
                <span>Terapkan Tanggal</span>
            </button>
            <button type="button" onclick="window.print()" class="btn-print-gold">
                <svg width="15" height="15" fill="currentColor" viewBox="0 0 24 24"><path d="M19 8H5c-1.66 0-3 1.34-3 3v6h4v4h12v-4h4v-6c0-1.66-1.34-3-3-3zm-3 11H8v-5h8v5zm3-7c-.55 0-1-.45-1-1s.45-1 1-1 1 .45 1 1-.45 1-1 1zm-1-9H6v4h12V3z"/></svg>
                <span>Cetak Piagam (A4 / PDF)</span>
            </button>
        </form>
    </div>

    @if(session('info'))
        <div class="no-print-toolbar" style="background:#78350f; border-color:#f59e0b; color:#fef3c7; font-size:12px; font-weight:700;">
            ℹ️ {{ session('info') }}
        </div>
    @endif

    <!-- CERTIFICATE SHEET (A4 LANDSCAPE: 297mm x 210mm) -->
    <div class="certificate-sheet">
        <div class="bg-pearl-gradient"></div>
        <div class="bg-micro-grid"></div>
        <div class="geo-ribbon-top-left"></div>
        <div class="geo-ribbon-bottom-right"></div>
        <div class="frame-outer"></div>
        <div class="frame-inner"></div>

        <!-- Subtle Watermark Crest -->
        <svg class="watermark-emblem" viewBox="0 0 24 24" fill="#0b1e3b">
            <path d="M12 3L1 9l11 6 9-4.91V17h2V9L12 3zM3.45 9L12 4.34 20.55 9 12 13.66 3.45 9zM5 12.2v4.8C5 19.2 8.13 21 12 21s7-1.8 7-4V12.2l-7 3.82-7-3.82z"/>
        </svg>

        <div class="cert-content">
            <!-- 1. CEREMONIAL LOGO CREST (TANPA KOP SURAT DINAS) -->
            <div class="ceremonial-header">
                @if(!empty($schoolLogo))
                    <div class="crest-ring">
                        <div class="crest-inner">
                            <img src="{{ $schoolLogo }}" alt="Logo {{ $schoolName }}">
                        </div>
                    </div>
                @endif
                <div class="award-kicker">GERAKAN LITERASI SEKOLAH &bull; PERPUSTAKAAN {{ strtoupper($schoolName) }}</div>
            </div>

            <!-- 2. JUDUL PIAGAM -->
            <div class="title-block">
                <h1 class="cert-main-title">PIAGAM PENGHARGAAN</h1>
                <div class="gold-accent-bar">
                    <span class="line"></span>
                    <span class="diamond"></span>
                    <span class="line"></span>
                </div>
                <div class="cert-sub-title">Certificate of Literacy Excellence &amp; Exemplary Reading Culture</div>
                <div class="cert-reg-number">Nomor: {{ $certNumber }}</div>
            </div>

            <!-- 3. PENERIMA & PREDIKAT -->
            <div class="recipient-section">
                <p class="awarded-to">Dengan bangga dan penuh penghargaan dianugerahkan kepada:</p>
                <div class="recipient-name">{{ $member->name }}</div>
                <div class="recipient-meta">{{ $member->member_identity }} &bull; {{ $member->member_class_or_title }}</div>

                <div class="predicate-ribbon">
                    <span>★</span>
                    <span class="predicate-text">{{ $predicate }}</span>
                    <span>★</span>
                </div>

                <div class="citation-text">
                    Atas dedikasi, keaktifan luar biasa, serta keteladanan dalam membudayakan minat baca dan berkontribusi aktif pada
                    <strong>Gerakan Literasi Sekolah (GLS)</strong> di Perpustakaan {{ $schoolName }} pada
                    <span class="period-pill">{{ $period }}</span>.
                </div>

                <div class="metrics-strip">
                    <div class="metric-card">
                        <strong>{{ $offlineCount }}x Kunjungan Fisik</strong>
                        <span>Presensi Ruang Pustaka</span>
                    </div>
                    <div class="metric-card">
                        <strong>{{ $onlineCount }}x Akses E-Book</strong>
                        <span>Membaca Koleksi Digital</span>
                    </div>
                    <div class="metric-card">
                        <strong>{{ $loanCount }} Buku Dipinjam</strong>
                        <span>Sirkulasi Bacaan Aktif</span>
                    </div>
                </div>
            </div>

            <!-- 4. PENANDATANGAN RESMI & MEDALI -->
            <div class="signatures-row">
                <div class="sig-block">
                    <p class="sig-location-date">&nbsp;</p>
                    <p class="sig-role-title">Mengetahui,<br>Kepala {{ $schoolName }}</p>
                    <div class="sig-space"></div>
                    <div class="sig-rule"></div>
                    <div class="sig-name">{{ $headmasterName }}</div>
                    <div class="sig-nip">NIP. {{ $headmasterNip }}</div>
                </div>

                <div class="seal-wrapper">
                    <svg width="68" height="68" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
                        <defs>
                            <linearGradient id="navyGoldSeal" x1="0%" y1="0%" x2="100%" y2="100%">
                                <stop offset="0%" stop-color="#fde68a"/>
                                <stop offset="50%" stop-color="#d4af37"/>
                                <stop offset="100%" stop-color="#9a7015"/>
                            </linearGradient>
                        </defs>
                        <circle cx="50" cy="50" r="44" fill="url(#navyGoldSeal)" stroke="#78350f" stroke-width="1.8" stroke-dasharray="4 2"/>
                        <circle cx="50" cy="50" r="38" fill="#fffbeb" stroke="#b48a28" stroke-width="1.2"/>
                        <circle cx="50" cy="50" r="34" fill="#0b1e3b" stroke="#d4af37" stroke-width="1.2"/>
                        <text x="50" y="38" text-anchor="middle" fill="#fde68a" font-size="6.5" font-weight="800" font-family="sans-serif">LITERASI</text>
                        <text x="50" y="51" text-anchor="middle" fill="#ffffff" font-size="11" font-weight="800" font-family="serif">★ DUTA ★</text>
                        <text x="50" y="62" text-anchor="middle" fill="#fde68a" font-size="4.8" font-weight="800" font-family="sans-serif">TERVERIFIKASI</text>
                    </svg>
                    <div class="seal-cert-code">ID: GLS-{{ strtoupper(substr(md5($certNumber), 0, 8)) }}</div>
                </div>

                <div class="sig-block">
                    <p class="sig-location-date">Ditetapkan di: {{ \App\Models\SchoolSetting::get('school_subdistrict', 'Lengkong') }}, {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}</p>
                    <p class="sig-role-title">Kepala Perpustakaan<br>&nbsp;</p>
                    <div class="sig-space"></div>
                    <div class="sig-rule"></div>
                    <div class="sig-name">{{ $librarianName }}</div>
                    <div class="sig-nip">NIP. {{ $librarianNip }}</div>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
