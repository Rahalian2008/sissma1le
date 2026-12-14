<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Hadir Ruangan - {{ $selectedRoom?->name ?? 'Ruang Ujian' }}</title>

    @vite(['resources/css/app.css'])

    <style>
        body {
            font-family: 'Times New Roman', Times, serif;
            color: #000;
            background: #fff;
        }
        table {
            border-collapse: collapse;
        }
        @media print {
            @page {
                size: A4 portrait;
                margin: 10mm 14mm;
            }
            .no-print {
                display: none !important;
            }
            body {
                background: #fff !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body class="p-6 max-w-4xl mx-auto">

    <!-- FLOATING ACTION BUTTONS (NO-PRINT) -->
    <div class="no-print fixed top-4 right-4 z-50 flex items-center gap-2 bg-slate-900/90 text-white p-2.5 rounded-2xl shadow-xl backdrop-blur-sm">
        <a href="{{ route('cbt.rooms.index') }}" class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-sans font-bold transition">
            ← Kembali ke Ruang
        </a>
        <a href="{{ route('cbt.rooms.berita_acara', array_filter(['room_id' => $selectedRoom?->id, 'exam_id' => $selectedExamId, 'is_manual' => $is_manual ? 1 : 0, 'proctor_id' => $selectedProctorId, 'proctor_name' => $selectedProctorId ? null : request('proctor_name')])) }}"
           class="px-3 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-sans font-bold transition">
            📜 Berita Acara Ruang
        </a>
        <button onclick="window.print()" class="px-4 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-xs font-sans font-bold flex items-center gap-1.5 transition cursor-pointer">
            🖨️ Cetak Daftar Hadir Ruang
        </button>
    </div>

    <!-- FILTER BAR PER RUANGAN (NO-PRINT) -->
    <div class="no-print mb-6 p-4 rounded-2xl bg-slate-100 border border-slate-200 flex flex-wrap items-center justify-between gap-3 text-xs font-sans">
        <div>
            <strong>Daftar Hadir Peserta Berbasis Ruangan:</strong> Menampilkan seluruh peserta dalam ruangan (termasuk campuran beberapa kelas &amp; mapel).
        </div>
        <form method="GET" action="{{ route('cbt.rooms.daftar_hadir') }}" class="flex items-center gap-2 flex-wrap">
            <select name="room_id" onchange="this.form.submit()" class="text-xs rounded-xl border-slate-300 py-1.5 px-3 bg-white font-bold">
                @forelse($rooms as $r)
                    <option value="{{ $r->id }}" {{ ($selectedRoom?->id === $r->id) ? 'selected' : '' }}>
                        {{ $r->name }} {{ $r->code ? "({$r->code})" : '' }}
                    </option>
                @empty
                    <option value="">Belum Ada Ruang</option>
                @endforelse
            </select>

            <select name="exam_id" onchange="this.form.submit()" class="text-xs rounded-xl border-slate-300 py-1.5 px-3 bg-white font-bold">
                <option value="">-- Semua Mapel Aktif di Ruang Ini --</option>
                @foreach($exams as $ex)
                    <option value="{{ $ex->id }}" {{ (int) $selectedExamId === (int) $ex->id ? 'selected' : '' }}>
                        {{ $ex->subject?->name ?? 'Mapel' }} — {{ $ex->title }}
                    </option>
                @endforeach
            </select>

            <select name="is_manual" onchange="this.form.submit()" class="text-xs rounded-xl border-slate-300 py-1.5 px-3 bg-white font-bold {{ $is_manual ? 'text-amber-700 border-amber-400' : 'text-slate-800' }}">
                <option value="0" {{ ! $is_manual ? 'selected' : '' }}>Format Otomatis (TTD Tervalidasi)</option>
                <option value="1" {{ $is_manual ? 'selected' : '' }}>Format Manual / Blanko Kosong</option>
            </select>

            <select name="proctor_id" onchange="this.form.submit()" class="text-xs rounded-xl border-slate-300 py-1.5 px-3 bg-white font-bold text-indigo-800">
                <option value="">-- Pilih Pengawas ({{ $selectedRoom?->proctor_name ? 'Default: '.$selectedRoom->proctor_name : 'Guru' }}) --</option>
                @foreach($proctors ?? [] as $p)
                    <option value="{{ $p->id }}" {{ (int) ($selectedProctorId ?? 0) === (int) $p->id ? 'selected' : '' }}>
                        Pengawas: {{ $p->name }}
                    </option>
                @endforeach
            </select>

            <div class="flex items-center gap-1">
                <input type="text" name="proctor_name" value="{{ $selectedProctorId ? '' : request('proctor_name', '') }}"
                       placeholder="Atau ketik nama pengawas..."
                       class="text-xs rounded-xl border-slate-300 py-1.5 px-3 bg-white w-44">
                <button type="submit" class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold cursor-pointer">
                    Terapkan
                </button>
            </div>
        </form>
    </div>

    <!-- KOP RESMI SEKOLAH (MASTER DATA LOGO & KOP SEKOLAH) -->
    <x-print-kop :school="$school" />

    <!-- JUDUL DOKUMEN -->
    <div class="text-center mb-4">
        <h2 class="text-base font-bold uppercase underline tracking-wider">
            DAFTAR HADIR PESERTA UJIAN BERBASIS KOMPUTER (CBT) — PER RUANGAN
            @if($is_manual)
                <span class="no-print text-amber-700 text-xs block font-sans lowercase mt-0.5">(Format Blanko Manual Tulis Tangan)</span>
            @endif
        </h2>
        <div class="text-xs uppercase font-bold mt-0.5 tracking-wider">
            {{ $selectedRoom?->name ?? 'Ruang Ujian' }} {{ $selectedRoom?->location ? '• '.$selectedRoom->location : '' }}
        </div>
    </div>

    <!-- IDENTITAS RUANGAN & REKAP -->
    <div class="grid grid-cols-2 gap-x-8 text-xs mb-3">
        <table class="w-full">
            <tr>
                <td class="w-32 py-0.5 font-bold">Ruang / Lokasi</td>
                <td class="w-3">:</td>
                <td class="font-bold uppercase">{{ $selectedRoom?->name ?? '-' }} {{ $selectedRoom?->code ? "({$selectedRoom->code})" : '' }}</td>
            </tr>
            <tr>
                <td class="py-0.5 font-bold">Cakupan Kelas</td>
                <td>:</td>
                <td>
                    @if(! $is_manual && ! empty($class_breakdown))
                        {{ collect($class_breakdown)->pluck('class_name')->implode(', ') }}
                    @else
                        Campuran Lintas Kelas / Tingkat
                    @endif
                </td>
            </tr>
            <tr>
                <td class="py-0.5 font-bold">Mata Uji di Ruang</td>
                <td>:</td>
                <td>
                    @if($selectedExam)
                        {{ $selectedExam->subject?->name ?? $selectedExam->title }}
                    @elseif(! empty($subjects_in_room))
                        {{ implode(', ', $subjects_in_room) }}
                    @else
                        Semua Mata Pelajaran Aktif
                    @endif
                </td>
            </tr>
        </table>
        <table class="w-full">
            <tr>
                <td class="w-32 py-0.5 font-bold">Hari, Tanggal</td>
                <td class="w-3">:</td>
                <td>{{ $targetDate->translatedFormat('l, d F Y') }}</td>
            </tr>
            <tr>
                <td class="py-0.5 font-bold">Pengawas Ruang</td>
                <td>:</td>
                <td class="font-bold">{{ ($selectedProctorName ?? $selectedRoom?->proctor_name) ?: '........................................' }}</td>
            </tr>
            <tr>
                <td class="py-0.5 font-bold">Rekap Kehadiran</td>
                <td>:</td>
                @if($is_manual)
                    <td>.......... Hadir / {{ $stats['total'] }} Kursi (.......... Tidak Hadir)</td>
                @else
                    <td><strong>{{ $stats['present'] }} Hadir</strong> / {{ $stats['total'] }} Peserta ({{ $stats['absent'] }} Tidak Hadir • {{ $stats['signed'] }} TTD Digital)</td>
                @endif
            </tr>
        </table>
    </div>

    @if(! $is_manual && ! empty($class_breakdown))
        <div class="mb-3 p-2 border border-black/40 bg-slate-50 text-[11px] flex flex-wrap gap-x-4 gap-y-1">
            <span class="font-bold">Validasi Per Kelas di Ruang Ini:</span>
            @foreach($class_breakdown as $cb)
                <span><strong>{{ $cb['class_name'] }}:</strong> {{ $cb['present'] }}/{{ $cb['total'] }} Hadir</span>
            @endforeach
        </div>
    @endif

    <!-- TABEL DAFTAR HADIR PER RUANGAN -->
    <table class="w-full border-collapse border border-black text-xs mb-6">
        <thead>
            <tr class="bg-slate-100 text-center font-bold">
                <th class="border border-black p-1.5 w-8">No</th>
                <th class="border border-black p-1.5 w-16">Kursi</th>
                <th class="border border-black p-1.5 w-20">NIS</th>
                <th class="border border-black p-1.5">Nama Lengkap Peserta</th>
                <th class="border border-black p-1.5 w-20">Kelas</th>
                <th class="border border-black p-1.5 w-28">Mata Pelajaran</th>
                <th class="border border-black p-1.5 w-32 text-center" colspan="2">Tanda Tangan</th>
                <th class="border border-black p-1.5 w-22">Validasi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                @php
                    $student = $row['student'] ?? null;
                    $no = $row['no'];
                @endphp
                <tr class="h-10">
                    <td class="border border-black p-1 text-center font-bold">{{ $no }}</td>
                    <td class="border border-black p-1 text-center font-mono text-[11px]">{{ $row['seat_number'] }}</td>
                    <td class="border border-black p-1 text-center font-mono text-[11px]">{{ $student?->nis ?? ($row['nis'] ?? '') }}</td>
                    <td class="border border-black p-1 font-semibold uppercase text-[11px]">
                        {{ $student?->name ?? ($row['name'] ?? '') }}
                    </td>
                    <td class="border border-black p-1 text-center font-bold text-[11px]">
                        {{ $row['class_name'] }}
                    </td>
                    <td class="border border-black p-1 text-center text-[10px]">
                        {{ $row['subject_name'] }}
                    </td>

                    <!-- KOLOM TANDA TANGAN ZIG-ZAG / DIGITAL -->
                    @if($no % 2 !== 0)
                        <td class="border border-black p-1 text-left align-top w-16 text-[10px]">
                            <span class="font-bold">{{ $no }}.</span>
                            @if(!empty($row['signature_data']))
                                <img src="{{ $row['signature_data'] }}" alt="TTD {{ $no }}" class="h-7 max-w-[58px] mx-auto object-contain">
                            @endif
                        </td>
                        <td class="border border-black p-1 w-16"></td>
                    @else
                        <td class="border border-black p-1 w-16"></td>
                        <td class="border border-black p-1 text-left align-top w-16 text-[10px]">
                            <span class="font-bold">{{ $no }}.</span>
                            @if(!empty($row['signature_data']))
                                <img src="{{ $row['signature_data'] }}" alt="TTD {{ $no }}" class="h-7 max-w-[58px] mx-auto object-contain">
                            @endif
                        </td>
                    @endif

                    <td class="border border-black p-1 text-center text-[10px]">
                        @if($is_manual)
                            <span class="text-slate-400">..........</span>
                        @elseif(!empty($row['is_signed']))
                            <span class="font-bold text-emerald-800 block">TERVALIDASI</span>
                            @if(!empty($row['signed_at']))
                                <span class="text-[9px] text-slate-600 font-mono">{{ $row['signed_at'] }}</span>
                            @endif
                        @elseif($row['has_attended'])
                            <span class="font-bold text-emerald-800">HADIR</span>
                        @else
                            <span class="text-slate-400 italic">Tidak Hadir</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="border border-black p-6 text-center italic">Belum ada peserta terdaftar di ruang ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- TANDA TANGAN KEPALA SEKOLAH & PENGAWAS RUANG -->
    <div class="flex justify-between items-start text-xs pt-4" style="page-break-inside: avoid;">
        <div class="text-center w-64">
            <div>Mengetahui,</div>
            <div class="font-bold">Kepala {{ $school['name'] }}</div>
            <div class="h-20"></div>
            <div class="font-bold underline">{{ $school['headmaster_name'] }}</div>
            <div>NIP. {{ $school['headmaster_nip'] }}</div>
        </div>
        <div class="text-center w-64">
            <div>{{ $school['sign_city'] ?? 'Lengkong' }}, {{ $targetDate->translatedFormat('d F Y') }}</div>
            <div class="font-bold">Pengawas Ruang ({{ $selectedRoom?->name ?? 'Ruang 01' }})</div>
            <div class="h-20"></div>
            <div class="font-bold underline">{{ ($selectedProctorName ?? $selectedRoom?->proctor_name) ?: '(...................................................)' }}</div>
            <div>NIP. {{ !empty($selectedProctorNip) ? $selectedProctorNip : '.................................................' }}</div>
        </div>
    </div>

</body>
</html>
