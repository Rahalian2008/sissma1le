<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Berita Acara Stok Opname Persediaan Gudang</title>
    <style>
        body { font-family: "Times New Roman", Times, serif; font-size: 10.5pt; line-height: 1.4; color: #000; margin: 0; padding: 0; }
        .doc-title { text-align: center; margin: 12px 0 16px 0; }
        .doc-title h4 { margin: 0; font-size: 13pt; text-decoration: underline; text-transform: uppercase; font-weight: bold; }
        .doc-title p { margin: 3px 0; font-size: 10pt; }
        table.data-table { width: 100%; border-collapse: collapse; margin: 12px 0; }
        table.data-table th, table.data-table td { border: 1px solid #000; padding: 5px 7px; font-size: 9.5pt; vertical-align: top; }
        table.data-table th { background-color: #f2f2f2; text-align: center; font-weight: bold; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .signatures { margin-top: 32px; width: 100%; page-break-inside: avoid; }
        .sig-box { width: 260px; text-align: center; font-size: 10pt; }
        .float-left { float: left; }
        .float-right { float: right; }
        .clear { clear: both; }
        @media print {
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <x-print-toolbar title="Berita Acara Stok Opname Gudang" orientation="landscape" defaultPaper="f4" />

    <div class="printable-sheet landscape-sheet" style="padding: 20px;">
        <x-print-kop :school="$school" />

        <div class="doc-title">
            <h4>BERITA ACARA &amp; LAPORAN STOK OPNAME PERSEDIAAN GUDANG</h4>
            <p>Tanggal Cetak: {{ now()->translatedFormat('d F Y') }}</p>
        </div>

        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 32px;">No.</th>
                    <th style="width: 82px;">Tanggal</th>
                    <th style="width: 145px;">No. Berita Acara</th>
                    <th style="width: 95px;">Kode Barang</th>
                    <th>Nama Barang</th>
                    <th style="width: 68px;">Stok Sistem</th>
                    <th style="width: 68px;">Stok Fisik</th>
                    <th style="width: 60px;">Selisih</th>
                    <th style="width: 130px;">Petugas Pemeriksa</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($opnames as $idx => $op)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td class="text-center">{{ $op->opname_date?->format('d/m/Y') ?? '-' }}</td>
                        <td style="font-family: monospace;">{{ $op->official_report_number ?? '-' }}</td>
                        <td class="text-center" style="font-family: monospace;">{{ $op->good?->code ?? '-' }}</td>
                        <td><strong>{{ $op->good?->name ?? 'Barang Gudang' }}</strong></td>
                        <td class="text-center">{{ $op->system_stock }}</td>
                        <td class="text-center">{{ $op->physical_stock }}</td>
                        <td class="text-center">{{ $op->difference > 0 ? '+' : '' }}{{ $op->difference }}</td>
                        <td>{{ $op->inspector_name ?? '-' }}</td>
                        <td>{{ $op->explanation ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="text-center" style="padding: 18px;">Belum ada catatan stok opname persediaan gudang.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @php
            $headmaster = $headmaster ?? \App\Models\Teacher::getHeadmaster();
            $sarprasManager = $sarprasManager ?? \App\Models\Teacher::getSarprasManager();
        @endphp
        <div class="signatures">
            <div class="sig-box float-left">
                <p>Mengetahui,<br>Kepala {{ $school->name ?? 'Sekolah' }},</p>
                <br><br><br>
                <p><strong><u>{{ $headmaster['name'] ?? 'Kepala Sekolah' }}</u></strong><br>
                NIP. {{ !empty($headmaster['nip']) && $headmaster['nip'] !== '-' ? $headmaster['nip'] : '-' }}</p>
            </div>
            <div class="sig-box float-right">
                <p>{{ $school->city ?? 'Kabupaten Sukabumi' }}, {{ now()->translatedFormat('d F Y') }}<br>Pengelola Sarana &amp; Prasarana,</p>
                <br><br><br>
                <p><strong><u>{{ $sarprasManager['name'] ?? 'Pengelola Sarpras' }}</u></strong><br>
                NIP. {{ !empty($sarprasManager['nip']) && $sarprasManager['nip'] !== '-' ? $sarprasManager['nip'] : '-' }}</p>
            </div>
            <div class="clear"></div>
        </div>
    </div>
</body>
</html>
