<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rapor Lengkap - {{ $student->name }}</title>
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
        .page-break {
            page-break-before: always;
            break-before: page;
        }
        @media screen {
            .page-break {
                margin-top: 28px;
                padding-top: 20px;
                border-top: 2px dashed #cbd5e1;
            }
        }
        @media print {
            .no-print { display: none !important; }
            .page-break {
                border-top: none;
                margin-top: 0;
                padding-top: 0;
            }
        }
    </style>
</head>
<body>
    @include('rapor_kurnas.print.partials.print_toolbar', ['documentLabel' => 'Rapor Paket Lengkap (e-Rapor SMA)'])

    <div class="page">
        <!-- 1. Sampul Depan -->
        @include('rapor_kurnas.print.partials.cover_content')

        <!-- 2. Pelengkap Rapor (Identitas Sekolah & 17 Butir Identitas Peserta Didik) -->
        <div class="page-break"></div>
        @include('rapor_kurnas.print.partials.identity_content')

        <!-- 3. Laporan Hasil Belajar (Intrakurikuler, Kokurikuler PPA 2025, Ekstrakurikuler, Kehadiran & Catatan) -->
        <div class="page-break"></div>
        @include('rapor_kurnas.print.academic_content')

        @if(! $setting->usesKokurikuler2025())
            <!-- 3b. Lampiran P5 Legacy jika Sekolah Memilih Mode P5 -->
            <div class="page-break"></div>
            @include('rapor_kurnas.print.cocurricular_content')
        @endif

        <!-- 4. Keterangan Pindah Sekolah (Keluar & Masuk) -->
        <div class="page-break"></div>
        @include('rapor_kurnas.print.partials.transfer_content')
    </div>
</body>
</html>
