<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Izin Keluar Sekolah (½ A4) - {{ $firstStudent?->name ?? 'Siswa' }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 5mm 10mm 5mm 10mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 8.5pt;
            line-height: 1.2;
            color: #000;
            background: #e2e8f0;
            margin: 0;
            padding: 10px;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        .sheet-wrapper {
            width: 190mm;
            margin: 0 auto;
            background: #fff;
            padding: 4mm;
            border-radius: 6px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.12);
        }
        .no-print-bar {
            width: 190mm;
            margin: 0 auto 10px auto;
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 10px 14px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            font-family: system-ui, -apple-system, sans-serif;
            font-size: 12px;
        }
        .toolbar-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 6px;
        }
        .btn-tool {
            padding: 6px 11px;
            border-radius: 6px;
            font-weight: 700;
            font-size: 11px;
            text-decoration: none;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #334155;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .btn-tool.active {
            background: #0f766e;
            color: #fff;
            border-color: #0f766e;
        }
        .btn-print {
            background: #0d9488;
            color: #fff;
            border: none;
            padding: 7px 14px;
            border-radius: 6px;
            font-weight: 700;
            cursor: pointer;
            font-size: 12px;
        }
        .btn-print:hover { background: #0f766e; }
        .btn-close {
            background: #64748b;
            color: #fff;
            border: none;
            padding: 7px 11px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
        }
        .select-second {
            padding: 5px 8px;
            border-radius: 6px;
            border: 1px solid #cbd5e1;
            font-size: 11px;
            max-width: 230px;
            background: #fff;
        }
        .permit-slip-half-a4 {
            width: 100%;
            max-height: 138mm;
            padding: 3mm 4mm;
            border: 1px solid #cbd5e1;
            border-radius: 3px;
            overflow: hidden;
            page-break-inside: avoid !important;
            break-inside: avoid !important;
        }
        .half-a4-kop .header-kop-banner {
            margin-bottom: 5px !important;
            padding-bottom: 3px !important;
            border-bottom: 2px double #000 !important;
        }
        .half-a4-kop .header-kop-banner img {
            max-height: 112px !important;
            min-height: 68px !important;
            width: 100% !important;
            height: auto !important;
            object-fit: contain !important;
            display: block !important;
            margin: 0 auto !important;
        }
        .half-a4-kop .header-kop {
            margin-bottom: 5px !important;
            padding-bottom: 3px !important;
            border-bottom: 2px double #000 !important;
        }
        .half-a4-kop .header-kop img {
            width: 66px !important;
            height: 66px !important;
            max-width: 66px !important;
            max-height: 68px !important;
        }
        .half-a4-kop .header-kop td:first-child,
        .half-a4-kop .header-kop td:last-child {
            width: 76px !important;
        }
        .half-a4-kop .header-kop p {
            font-size: 8.3pt !important;
            line-height: 1.18 !important;
            margin: 0 !important;
        }
        .half-a4-kop .header-kop h2 {
            font-size: 12.5pt !important;
            line-height: 1.18 !important;
            margin: 1px 0 !important;
        }
        .title-block {
            text-align: center;
            margin: 4px 0 6px 0;
        }
        .title-block h3 {
            margin: 0;
            font-size: 11pt;
            font-weight: bold;
            text-decoration: underline;
            letter-spacing: 0.4px;
            text-transform: uppercase;
        }
        .table-students {
            width: 100%;
            border-collapse: collapse;
            margin: 3px 0 5px 0;
            font-size: 8.5pt;
        }
        .table-students th, .table-students td {
            border: 1px solid #333;
            padding: 2.5px 5px;
        }
        .table-students th {
            background: #f8fafc;
            font-weight: bold;
            text-align: center;
        }
        .info-box {
            border: 1px solid #444;
            background: #fafafa;
            border-radius: 3px;
            padding: 5px 8px;
            margin: 5px 0;
            font-size: 8.5pt;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
        }
        .meta-table td {
            padding: 1.5px 4px;
            vertical-align: top;
            line-height: 1.24;
        }
        .meta-table td.label {
            width: 21%;
            font-weight: 500;
            white-space: nowrap;
        }
        .meta-table td.colon {
            width: 2%;
            text-align: center;
        }
        .signatures {
            width: 100%;
            border-collapse: collapse;
            margin-top: 7px;
        }
        .signatures td {
            text-align: center;
            vertical-align: top;
            width: 33.33%;
            padding: 0 3px;
            font-size: 8.3pt;
            line-height: 1.2;
        }
        .sig-space {
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .sig-name {
            font-weight: bold;
            text-decoration: underline;
            font-size: 8.5pt;
            line-height: 1.2;
        }
        .sig-title {
            font-size: 7.4pt;
            color: #222;
            line-height: 1.15;
        }
        .watermark-valid {
            display: inline-block;
            border: 1px solid #059669;
            color: #059669;
            padding: 1px 5px;
            font-size: 7pt;
            font-weight: bold;
            border-radius: 2px;
            text-transform: uppercase;
        }
        .pos-security-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 7px;
            font-size: 7.5pt;
            line-height: 1.2;
        }
        .pos-security-table th, .pos-security-table td {
            border: 1px dashed #64748b;
            padding: 2.5px 5px;
            text-align: center;
        }
        .pos-security-table th {
            background: #f1f5f9;
            font-weight: bold;
        }
        .cut-line {
            margin: 3.5mm 0 2.5mm 0;
            border-top: 1px dashed #64748b;
            text-align: center;
            font-family: system-ui, sans-serif;
            font-size: 7pt;
            color: #475569;
            letter-spacing: 0.4px;
            height: 2px;
        }
        .cut-line span {
            background: #fff;
            padding: 0 8px;
            position: relative;
            top: -7px;
        }
        @media print {
            body {
                background: #fff !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .no-print-bar { display: none !important; }
            .sheet-wrapper {
                width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                box-shadow: none !important;
                border-radius: 0 !important;
            }
            .permit-slip-half-a4 {
                border-color: #94a3b8 !important;
            }
            .info-box, .table-students th, .pos-security-table th {
                background: transparent !important;
            }
        }
    </style>
</head>
<body>
    <!-- Toolbar Cetak (Non-Print) -->
    <div class="no-print-bar">
        <div>
            <strong>Format Cetak ½ Kertas A4 (Hemat Kertas):</strong> Surat Izin Keluar Lingkungan Sekolah
        </div>
        <div class="toolbar-actions">
            <a href="{{ route('attendance.school-pass.print', ['permit' => $permit->id, 'layout' => 'half']) }}"
               class="btn-tool {{ $layout === 'half' ? 'active' : '' }}">
                1 Surat (½ A4)
            </a>
            <a href="{{ route('attendance.school-pass.print', ['permit' => $permit->id, 'layout' => 'double']) }}"
               class="btn-tool {{ $layout === 'double' && !$secondId ? 'active' : '' }}">
                2 Salinan (1 Lembar A4)
            </a>
            @if($otherPermits->isNotEmpty())
                <select class="select-second" onchange="if(this.value) { window.location.href='{{ route('attendance.school-pass.print', $permit->id) }}?second_id=' + this.value; }">
                    <option value="">+ Gabung Surat ke-2 (1 A4)...</option>
                    @foreach($otherPermits as $other)
                        <option value="{{ $other->id }}" {{ (int) $secondId === (int) $other->id ? 'selected' : '' }}>
                            {{ $other->students->first()?->name ?? 'Siswa' }} ({{ $other->students->first()?->schoolClass?->name ?? '-' }} &bull; {{ $other->out_time }})
                        </option>
                    @endforeach
                </select>
            @endif
            <button type="button" onclick="window.print()" class="btn-print">
                🖨️ Cetak ({{ $layout === 'double' ? '2 Surat / 1 A4' : '1 Surat / ½ A4' }})
            </button>
            <button type="button" onclick="window.close()" class="btn-close">
                Tutup
            </button>
        </div>
    </div>

    <div class="sheet-wrapper">
        @foreach($slips as $idx => $slip)
            @include('attendance.school_pass._slip', ['slip' => $slip, 'school' => $school])
            @if($idx === 0)
                <div class="cut-line">
                    <span>✂️ &mdash; BATAS POTONG ½ KERTAS A4 ({{ $layout === 'double' ? '2 Surat dalam 1 Lembar A4' : 'Separuh bawah dapat diisi surat ke-2 / dipotong' }}) &mdash;</span>
                </div>
            @endif
        @endforeach
    </div>
</body>
</html>
