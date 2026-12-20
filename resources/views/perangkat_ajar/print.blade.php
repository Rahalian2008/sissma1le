<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $document->title }} &mdash; {{ $school->name ?: 'SMA Negeri 1 Lengkong' }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 14mm 16mm 14mm 16mm;
        }
        body {
            margin: 0;
            padding: 0;
            background: #e2e8f0;
            font-family: 'Times New Roman', Times, serif;
            color: #0f172a;
        }
        .print-toolbar {
            position: sticky;
            top: 0;
            z-index: 40;
            background: #0f172a;
            color: #f8fafc;
            padding: 12px 24px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            font-family: system-ui, -apple-system, sans-serif;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.25);
        }
        .btn-action {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            border: none;
            cursor: pointer;
        }
        .a4-paper {
            max-width: 210mm;
            min-height: 297mm;
            margin: 22px auto;
            padding: 18mm 18mm;
            background: #ffffff;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.14);
            box-sizing: border-box;
        }
        @media print {
            body {
                background: #ffffff !important;
            }
            .print-toolbar {
                display: none !important;
            }
            .a4-paper {
                max-width: none;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }
        }
    </style>
</head>
<body>
    @php
        $isKokurikulerDoc = $document->doc_type === 'kokurikuler';
        $backUrl = $isKokurikulerDoc
            ? route('kesiswaan.kokurikuler.index', ['doc' => $document->id])
            : route('lms.planning.index', ['tab' => $document->doc_type, 'doc' => $document->id]);
        $wordUrl = $isKokurikulerDoc
            ? route('perangkat_ajar.word', $document)
            : route('lms.planning.generator.word', $document);
    @endphp
    <div class="print-toolbar">
        <div>
            <div style="font-size: 14px; font-weight: 700;">{{ $document->docTypeLabel() }}</div>
            <div style="font-size: 12px; color: #94a3b8;">{{ $document->title }}</div>
        </div>
        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 8px;">
            <a href="{{ $wordUrl }}" class="btn-action" style="background: #2563eb; color: #ffffff;">
                Unduh Word (.doc)
            </a>
            <button type="button" onclick="window.print()" class="btn-action" style="background: #10b981; color: #ffffff;">
                Cetak / Simpan PDF
            </button>
            <a href="{{ $backUrl }}" class="btn-action" style="background: #334155; color: #e2e8f0;">
                Kembali
            </a>
        </div>
    </div>

    <div class="a4-paper">
        @include('perangkat_ajar.partials.document_sheet', [
            'document' => $document,
            'school' => $school,
            'setting' => $setting,
            'forWord' => false,
        ])
    </div>
</body>
</html>
