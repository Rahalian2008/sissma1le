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
            <h2>DAFTAR HADIR &amp; DAFTAR PEMILIH TETAP (DPT / DPTb)</h2>
            <div style="font-weight:bold;margin-top:2px;">{{ strtoupper($election->title) }}</div>
            <div style="font-size:9pt;">
                Filter Kelas: <strong>{{ $selectedClass ? $selectedClass->name : 'Semua Kelas' }}</strong> &bull;
                DPT Siswa: <strong>{{ $students->count() }} Siswa</strong>@if(isset($ptkTeachers) && $ptkTeachers->isNotEmpty()) &bull; DPT GTK: <strong>{{ $ptkTeachers->count() }} Orang</strong>@endif &bull; DPTb Tambahan: <strong>{{ $additionalVoters->count() }} Pemilih</strong> &bull;
                Dicetak: {{ $nowJakarta->translatedFormat('d F Y H:i') }} WIB
            </div>
            <div style="font-size:8.5pt;color:#334155;margin-top:2px;">
                <em>Status Kehadiran otomatis tercatat sebagai <strong>Hadir / Terverifikasi</strong> apabila pemilih telah login / masuk bilik suara dan memberikan pilihan secara sah.</em>
            </div>
        </div>

        @if(! $selectedClass)
            <div style="font-weight:bold; margin:8px 0 4px;">A. DAFTAR HADIR PESERTA DIDIK (DPT SISWA):</div>
        @endif

        <table class="dpt-table">
            <thead>
                <tr>
                    <th style="width:32px;">No</th>
                    <th>Nama Peserta Didik</th>
                    <th style="width:90px;">NIS / NISN</th>
                    <th style="width:32px;">L/P</th>
                    <th style="width:95px;">Kelas</th>
                    <th style="width:135px;">Status Kehadiran</th>
                    <th style="width:130px;">Waktu &amp; Bukti / Paraf</th>
                </tr>
            </thead>
            <tbody>
                @forelse($students as $idx => $s)
                    @php
                        $part = $participations->get($s->id)
                            ?? (isset($participationsByUser) && $s->user_id ? $participationsByUser->get($s->user_id) : null);
                    @endphp
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td><strong>{{ $s->name }}</strong></td>
                        <td class="text-center">{{ $s->nisn ?: $s->nis }}</td>
                        <td class="text-center">{{ $s->gender }}</td>
                        <td class="text-center">{{ $s->schoolClass?->name ?? $s->current_rombel ?? '-' }}</td>
                        <td class="text-center">
                            @if($part)
                                <strong>✓ Hadir / Terverifikasi</strong><br>
                                <span style="font-size:7.5pt;color:#475569;">{{ $part->method_label }}</span>
                            @else
                                Belum Hadir
                            @endif
                        </td>
                        <td class="text-center" style="font-family:monospace;font-size:8pt;">
                            @if($part)
                                {{ $part->voted_at->timezone('Asia/Jakarta')->format('d/m H:i') }}<br>{{ $part->receipt_code }}
                            @else
                                {{ ($idx + 1).'. ................' }}
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center">Tidak ada data pemilih siswa.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @php $nextSecLetter = 'B'; @endphp
        @if(isset($ptkTeachers) && $ptkTeachers->isNotEmpty())
            <div style="font-weight:bold; margin:18px 0 4px;">{{ $nextSecLetter }}. DAFTAR HADIR KEPALA SEKOLAH, GURU &amp; STAF TU (DPT GTK):</div>
            @php $nextSecLetter = 'C'; @endphp
            <table class="dpt-table">
                <thead>
                    <tr>
                        <th style="width:32px;">No</th>
                        <th>Nama Lengkap</th>
                        <th style="width:110px;">NIP</th>
                        <th style="width:140px;">Jabatan / Unsur</th>
                        <th style="width:135px;">Status Kehadiran</th>
                        <th style="width:130px;">Waktu &amp; Bukti / Paraf</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($ptkTeachers as $tIdx => $t)
                        @php
                            $tPart = $ptkParticipationsByTeacher->get($t->id)
                                ?? ($t->user_id ? $ptkParticipationsByUser->get($t->user_id) : null);
                        @endphp
                        <tr>
                            <td class="text-center">{{ $tIdx + 1 }}</td>
                            <td><strong>{{ $t->formatted_name ?: $t->name }}</strong></td>
                            <td class="text-center" style="font-family:monospace;">{{ $t->nip ?: '-' }}</td>
                            <td>{{ $t->position ?: ($t->employment_type ?: 'GTK') }}</td>
                            <td class="text-center">
                                @if($tPart)
                                    <strong>✓ Hadir / Terverifikasi</strong><br>
                                    <span style="font-size:7.5pt;color:#475569;">{{ $tPart->method_label }}</span>
                                @else
                                    Belum Hadir
                                @endif
                            </td>
                            <td class="text-center" style="font-family:monospace;font-size:8pt;">
                                @if($tPart)
                                    {{ $tPart->voted_at->timezone('Asia/Jakarta')->format('d/m H:i') }}<br>{{ $tPart->receipt_code }}
                                @else
                                    {{ ($tIdx + 1).'. ................' }}
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <div style="font-weight:bold; margin:18px 0 4px;">{{ $nextSecLetter }}. DAFTAR HADIR PEMILIH TAMBAHAN (DPTb — SISWA / GURU / TU / PIHAK LUAR):</div>
        <div style="font-size:8.5pt; margin-bottom:4px;">Total Pemilih Tambahan (DPTb) Terdaftar: <strong>{{ $additionalVoters->count() }} Pemilih</strong></div>

        <table class="dpt-table">
            <thead>
                <tr>
                    <th style="width:28px;">No</th>
                    <th>Nama Lengkap</th>
                    <th style="width:105px;">Kategori DPTb</th>
                    <th style="width:95px;">No. Identitas</th>
                    <th style="width:32px;">L/P</th>
                    <th>Unit / Asal &amp; Dasar Hak Pilih</th>
                    <th style="width:130px;">Status Kehadiran</th>
                    <th style="width:125px;">Waktu &amp; Bukti / Paraf</th>
                </tr>
            </thead>
            <tbody>
                @forelse($additionalVoters as $addIdx => $add)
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
                        <td class="text-center">
                            @if($addPart)
                                <strong>✓ Hadir / Terverifikasi</strong><br>
                                <span style="font-size:7.5pt;color:#475569;">{{ $addPart->method_label }}</span>
                            @else
                                Belum Hadir
                            @endif
                        </td>
                        <td class="text-center" style="font-family:monospace;font-size:8pt;">
                            @if($addPart)
                                {{ $addPart->voted_at->timezone('Asia/Jakarta')->format('d/m H:i') }}<br>{{ $addPart->receipt_code }}
                            @else
                                Tiket: {{ $add->voter_code }}<br>.... ..............
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center">Belum ada pemilih tambahan (DPTb) yang didaftarkan pada agenda pemilihan ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</body>
</html>
