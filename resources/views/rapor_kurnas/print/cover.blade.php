<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sampul Rapor - {{ $student->name }} - {{ $identity->name ?: 'SMAN 1 Lengkong' }}</title>
    <style>
        {!! $setting->pageCss('portrait') !!}
        body {
            font-family: 'Times New Roman', Times, serif;
            color: #000;
            background: #fff;
            margin: 0;
            padding: 0;
        }
        .page {
            width: 100%;
            max-width: 185mm;
            margin: 0 auto;
        }
        @media print {
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    @include('rapor_kurnas.print.partials.print_toolbar', ['documentLabel' => 'Sampul Rapor'])

    <div class="page">
        @include('rapor_kurnas.print.partials.cover_content')
    </div>
</body>
</html>
