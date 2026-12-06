<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rapor Kokurikuler - {{ $student->name }} - {{ $identity->name ?: 'SMAN 1 Lengkong' }}</title>
    <style>
        {!! $setting->pageCss('portrait') !!}
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 10pt;
            color: #000;
            background: #fff;
            margin: 0;
            padding: 0;
            line-height: 1.3;
        }
        .page {
            width: 100%;
            max-width: 185mm;
            margin: 0 auto;
        }
        @media print {
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <div class="no-print" style="position: fixed; top: 15px; right: 15px; z-index: 9999; display: flex; gap: 8px; background: rgba(255,255,255,0.95); padding: 8px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.15);">
        <button type="button" onclick="window.print()" style="background: #4f46e5; color: #fff; border: none; padding: 10px 18px; border-radius: 6px; font-weight: bold; cursor: pointer; box-shadow: 0 2px 6px rgba(79,70,229,0.3); font-size: 13px;">
            🖨️ Cetak Rapor Kokurikuler
        </button>
        <button type="button" onclick="window.close()" style="background: #e2e8f0; color: #1e293b; border: none; padding: 10px 14px; border-radius: 6px; font-weight: bold; cursor: pointer; font-size: 13px;">
            ✕ Tutup
        </button>
    </div>

    <div class="page">
        @include('rapor_kurnas.print.cocurricular_content', ['cocurricularScores' => $scores])
    </div>

    <script>
        document.addEventListener('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && (e.key === 'p' || e.key === 'P')) {
                e.preventDefault();
                window.print();
            }
        });
    </script>
</body>
</html>
