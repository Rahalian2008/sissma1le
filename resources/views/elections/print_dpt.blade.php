<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Pemilih Tetap (DPT) - {{ $election->title }}</title>
    @php
        $isF4 = strtolower(request('paper', 'a4')) === 'f4';
        $nowJakarta = \Carbon\Carbon::now('Asia/Jakarta');
    @endphp
    <style>
        @page {
            size: {{ $isF4 ? '215mm 330mm' : 'A4' }} portrait;
            margin: 1cm 1.4cm;
        }
        body { font-family: 'Times New Roman', Times, serif; color: #111; font-size: 9.5pt; line-height: 1.3; margin: 0; padding: 0; }
        .no-print-bar {
            background: #0f172a; color: #fff; padding: 10px 18px; font-family: system-ui, sans-serif;
            font-size: 12px; display: flex; align-items: center; justify-content: space-between;
            position: sticky; top: 0; z-index: 50; gap: 10px;
        }
        .btn { padding: 6px 14px; border-radius: 6px; font-weight: bold; text-decoration: none; cursor: pointer; border: none; font-size: 12px; }
        .btn-print { background: #059669; color: #fff; }
        .btn-back { background: #475569; color: #fff; }
        .doc-container { max-width: {{ $isF4 ? '215mm' : '210mm' }}; margin: 0 auto; padding: 12px 20px; }
        .kop-table { width: 100%; border-bottom: 3px double #000; padding-bottom: 8px; margin-bottom: 12px; }
        .title-block { text-align: center; margin-bottom: 12px; }
        .title-block h2 { margin: 0; font-size: 12pt; text-transform: uppercase; text-decoration: underline; }
        table.dpt-table { width: 100%; border-collapse: collapse; font-size: 9pt; }
        table.dpt-table th, table.dpt-table td { border: 1px solid #222; padding: 4px 6px; }
        table.dpt-table th { background: #f1f5f9; text-align: center; font-weight: bold; }
        .text-center { text-align: center; }
        @media print { .no-print-bar { display: none !important; } .doc-container { padding: 0; } }
    </style>
</head>
<body>
    <div class="no-print-bar">
        <div style="display:flex;align-items:center;gap:10px;">
            <a href="{{ route('elections.show', ['election' => $election, 'tab' => 'dpt']) }}" class="btn btn-back">← Kembali</a>
            <span>Daftar Pemilih Tetap (DPT) {{ $selectedClass ? '- '.$selectedClass->name : '- Seluruh Pemilih' }} ({{ $students->count() }} Siswa)</span>
        </div>
        <button onclick="window.print()" class="btn btn-print">🖨️ Cetak DPT</button>
    </div>

    <div class="doc-container">
        @if($school->has_header_image)
            <div style="margin-bottom:10px;">
                <img src="{{ $school->header_image_url }}" alt="Kop Sekolah" style="width:100%;max-height:120px;object-fit:contain;">
            </div>
        @else
            <table class="kop-table">
                <tr>
                    <td style="width:65px;text-align:center;">
                        @if($school->has_logo)
                            <img src="{{ $school->logo_url }}" alt="Logo" style="width:56px;height:56px;object-fit:contain;">
                        @endif
                    </td>
                    <td style="text-align:center;">
                        <div style="font-size:10pt;font-weight:bold;">PEMERINTAH DAERAH PROVINSI JAWA BARAT &bull; DINAS PENDIDIKAN</div>
                        <div style="font-size:13pt;font-weight:bold;">{{ strtoupper($school->name) }}</div>
                        <div style="font-size:8.5pt;">{{ $school->address }}</div>
                    </td>
                    <td style="width:65px;"></td>
                </tr>
            </table>
        @endif

        <div class="title-block">
            <h2>DAFTAR PEMILIH TETAP (DPT) &amp; DAFTAR HADIR</h2>
            <div style="font-weight:bold;margin-top:2px;">{{ strtoupper($election->title) }}</div>
            <div style="font-size:9pt;">
                Filter Kelas: <strong>{{ $selectedClass ? $selectedClass->name : 'Semua Kelas' }}</strong> &bull;
                DPT Siswa: <strong>{{ $students->count() }} Siswa</strong>@if(isset($additionalVoters) && $additionalVoters->isNotEmpty()) &bull; DPTb Tambahan: <strong>{{ $additionalVoters->count() }} Pemilih</strong>@endif &bull;
                Dicetak: {{ $nowJakarta->translatedFormat('d F Y H:i') }} WIB
            </div>
        </div>

        <table class="dpt-table">
            <thead>
                <tr>
                    <th style="width:32px;">No</th>
                    <th>Nama Peserta Didik</th>
                    <th style="width:90px;">NIS / NISN</th>
                    <th style="width:32px;">L/P</th>
                    <th style="width:95px;">Kelas</th>
                    <th style="width:120px;">Status Partisipasi</th>
                    <th style="width:110px;">Kode Bukti / Paraf</th>
                </tr>
            </thead>
            <tbody>
                @forelse($students as $idx => $s)
                    @php $part = $participations->get($s->id); @endphp
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td><strong>{{ $s->name }}</strong></td>
                        <td class="text-center">{{ $s->nisn ?: $s->nis }}</td>
                        <td class="text-center">{{ $s->gender }}</td>
                        <td class="text-center">{{ $s->schoolClass?->name ?? $s->current_rombel ?? '-' }}</td>
                        <td class="text-center">
                            {{ $part ? 'Sudah Memilih' : 'Belum Memilih' }}
                        </td>
                        <td class="text-center" style="font-family:monospace;font-size:8pt;">
                            {{ $part ? $part->receipt_code : ($idx + 1).'. ................' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center">Tidak ada data pemilih.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if(isset($additionalVoters) && $additionalVoters->isNotEmpty())
            <div class="title-block" style="margin-top:20px;">
                <h2 style="font-size:11.5pt;">DAFTAR PEMILIH TAMBAHAN (DPTb) — SISWA / GURU / TU / PIHAK LUAR</h2>
                <div style="font-size:8.5pt;">Total DPTb Terdaftar: <strong>{{ $additionalVoters->count() }} Pemilih</strong></div>
            </div>

            <table class="dpt-table">
                <thead>
                    <tr>
                        <th style="width:28px;">No</th>
                        <th>Nama Lengkap</th>
                        <th style="width:105px;">Kategori DPTb</th>
                        <th style="width:95px;">No. Identitas</th>
                        <th style="width:32px;">L/P</th>
                        <th>Unit / Asal &amp; Dasar Hak Pilih</th>
                        <th style="width:100px;">Status Partisipasi</th>
                        <th style="width:105px;">Kode Bukti / Tiket</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($additionalVoters as $addIdx => $add)
                        @php $addPart = $add->participation; @endphp
                        <tr>
                            <td class="text-center">{{ $addIdx + 1 }}</td>
                            <td><strong>{{ $add->full_name }}</strong></td>
                            <td class="text-center">{{ $add->category_label }}</td>
                            <td class="text-center" style="font-family:monospace;">{{ $add->identity_number }}</td>
                            <td class="text-center">{{ $add->gender }}</td>
                            <td>
                                <strong>{{ $add->unit_or_origin }}</strong><br>
                                <span style="font-size:8pt;color:#475569;">{{ $add->reason }}</span>
                            </td>
                            <td class="text-center">{{ $addPart ? 'Sudah Memilih' : 'Belum Memilih' }}</td>
                            <td class="text-center" style="font-family:monospace;font-size:8pt;">
                                {{ $addPart ? $addPart->receipt_code : $add->voter_code }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</body>
</html>
