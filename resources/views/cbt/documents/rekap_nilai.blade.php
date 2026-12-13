<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Hasil Nilai Ujian (PDF) - {{ $exam->title }}</title>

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
<body class="p-6 max-w-5xl mx-auto">

    <!-- FLOATING ACTION BUTTONS (NO-PRINT) -->
    <div class="no-print fixed top-4 right-4 z-50 flex items-center gap-2 bg-slate-900/90 text-white p-2.5 rounded-2xl shadow-xl backdrop-blur-sm">
        <a href="{{ route('cbt.exams.results', $exam->id) }}" class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-sans font-bold transition">
            ← Kembali ke Rekap
        </a>
        <a href="{{ route('cbt.exams.export_excel', ['exam' => $exam->id, 'class_id' => $selectedClass?->id, 'room' => $selectedRoom]) }}"
           class="px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-sans font-bold transition">
            📥 Export Excel (.xlsx)
        </a>
        <button onclick="window.print()" class="px-4 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-xs font-sans font-bold flex items-center gap-1.5 transition cursor-pointer">
            🖨️ Cetak / Simpan PDF
        </button>
    </div>

    <!-- FILTER BAR (NO-PRINT) -->
    <div class="no-print mb-6 p-4 rounded-2xl bg-slate-100 border border-slate-200 flex flex-wrap items-center justify-between gap-3 text-xs font-sans">
        <div>
            <strong>Laporan Cetak Nilai Hasil Ujian (Siap PDF):</strong> Pilih filter kelas/ruang lalu klik <strong>Cetak / Simpan PDF</strong> (gunakan <em>Save as PDF</em> pada dialog cetak).
        </div>
        <form method="GET" action="{{ route('cbt.exams.print_results', $exam->id) }}" class="flex items-center gap-2 flex-wrap">
            <select name="class_id" onchange="this.form.submit()" class="text-xs rounded-xl border-slate-300 py-1.5 px-3 bg-white font-bold">
                <option value="">-- Semua Kelas / Rombel --</option>
                @foreach($exam->classes as $cls)
                    <option value="{{ $cls->id }}" {{ (int) ($selectedClass?->id) === (int) $cls->id ? 'selected' : '' }}>{{ $cls->name }}</option>
                @endforeach
            </select>

            <select name="room" onchange="this.form.submit()" class="text-xs rounded-xl border-slate-300 py-1.5 px-3 bg-white font-bold">
                <option value="">-- Semua Ruang Ujian --</option>
                @foreach($availableRooms as $r)
                    <option value="{{ $r }}" {{ ($selectedRoom === $r) ? 'selected' : '' }}>{{ $r }}</option>
                @endforeach
            </select>
        </form>
    </div>

    <!-- KOP RESMI SEKOLAH -->
    <div class="border-b-4 border-double border-black pb-3 mb-4">
        <div class="flex items-center justify-between gap-4">
            <div class="w-20 h-20 flex items-center justify-center flex-shrink-0">
                @if(!empty($school['logo_url']))
                    <img src="{{ $school['logo_url'] }}" alt="Logo" class="max-h-20 max-w-20 object-contain">
                @else
                    <div class="w-16 h-16 border-2 border-black rounded-full flex items-center justify-center font-bold text-xs text-center font-sans">
                        LOGO
                    </div>
                @endif
            </div>
            <div class="flex-1 text-center font-serif leading-tight">
                <div class="text-xs uppercase tracking-wider">Pemerintah Daerah Provinsi Jawa Barat</div>
                <div class="text-xs uppercase tracking-wider">Dinas Pendidikan - Cabang Dinas Wilayah V</div>
                <div class="text-xl font-bold uppercase tracking-wide mt-0.5">{{ $school['name'] }}</div>
                <div class="text-[11px] mt-0.5">{{ $school['address'] }} • NPSN: {{ $school['npsn'] }}</div>
                <div class="text-[10px] italic text-slate-700">Surel: sman1lengkong@gmail.com</div>
            </div>
            <div class="w-20 flex-shrink-0"></div>
        </div>
    </div>

    <!-- JUDUL DOKUMEN -->
    <div class="text-center mb-4">
        <h2 class="text-base font-bold uppercase underline tracking-wider">
            DAFTAR NILAI HASIL KEGIATAN ASESMEN UJIAN ONLINE (CBT)
        </h2>
        <div class="text-xs uppercase font-bold mt-0.5 tracking-wider">{{ $exam->title }}</div>
    </div>

    <!-- IDENTITAS KEGIATAN UJIAN -->
    <div class="grid grid-cols-2 gap-x-8 text-xs mb-3">
        <table class="w-full">
            <tr>
                <td class="w-36 py-0.5 font-bold">Mata Pelajaran</td>
                <td class="w-3">:</td>
                <td>{{ $exam->subject?->name ?? 'Umum' }} ({{ $exam->type_label }})</td>
            </tr>
            <tr>
                <td class="py-0.5 font-bold">Kelas / Rombel</td>
                <td>:</td>
                <td>{{ $selectedClass?->name ?? ($exam->classes->pluck('name')->implode(', ') ?: 'Semua Kelas') }}</td>
            </tr>
            <tr>
                <td class="py-0.5 font-bold">Guru Pengampu</td>
                <td>:</td>
                <td>{{ $exam->teacher?->name ?? '-' }}</td>
            </tr>
        </table>
        <table class="w-full">
            <tr>
                <td class="w-36 py-0.5 font-bold">Ruang / KKM</td>
                <td class="w-3">:</td>
                <td>{{ $selectedRoom ?: 'Semua Ruang' }} • KKM: <strong>{{ number_format((float) ($exam->pass_percentage ?? 75), 1) }}</strong></td>
            </tr>
            <tr>
                <td class="py-0.5 font-bold">Tanggal Pelaksanaan</td>
                <td>:</td>
                <td>{{ ($exam->start_time ?? now())->translatedFormat('l, d F Y') }}</td>
            </tr>
            <tr>
                <td class="py-0.5 font-bold">Statistik Nilai</td>
                <td>:</td>
                <td>
                    Selesai: <strong>{{ $submittedCount }}/{{ $sessions->count() }}</strong> •
                    Rata-rata: <strong>{{ number_format($avgGrade, 1) }}</strong> •
                    Tuntas: <strong>{{ $passCount }}</strong>
                </td>
            </tr>
        </table>
    </div>

    @if(!empty($classBreakdown))
        <div class="mb-3 p-2 border border-black/40 bg-slate-50 text-[11px] flex flex-wrap gap-x-4 gap-y-1">
            <span class="font-bold">Ringkasan Per Kelas:</span>
            @foreach($classBreakdown as $cb)
                <span>
                    <strong>{{ $cb['class_name'] }}:</strong>
                    Rata-rata {{ number_format($cb['avg'], 1) }} ({{ $cb['pass'] }}/{{ $cb['submitted'] }} Tuntas)
                </span>
            @endforeach
        </div>
    @endif

    <!-- TABEL DAFTAR NILAI PESERTA -->
    <table class="w-full border-collapse border border-black text-xs mb-6">
        <thead>
            <tr class="bg-slate-100 text-center font-bold">
                <th class="border border-black p-1.5 w-8">No</th>
                <th class="border border-black p-1.5 w-14">Rank</th>
                <th class="border border-black p-1.5 w-22">NIS</th>
                <th class="border border-black p-1.5">Nama Lengkap Peserta</th>
                <th class="border border-black p-1.5 w-20">Kelas</th>
                <th class="border border-black p-1.5 w-20">Ruang</th>
                <th class="border border-black p-1.5 w-22">Benar / Salah</th>
                <th class="border border-black p-1.5 w-18">Nilai Akhir</th>
                <th class="border border-black p-1.5 w-16">Predikat</th>
                <th class="border border-black p-1.5 w-22">Ket. KKM</th>
            </tr>
        </thead>
        <tbody>
            @php
                $kkm = (float) ($exam->pass_percentage ?? 75.0);
                $rank = 1;
            @endphp
            @forelse($sessions as $idx => $session)
                @php
                    $student = $session->student;
                    $isSubmitted = $session->status === 'submitted';
                    $grade = round((float) ($session->final_grade ?? 0), 1);
                    $passed = $isSubmitted && $grade >= $kkm;
                    $predicate = ! $isSubmitted ? '-' : match (true) {
                        $grade >= 90 => 'A',
                        $grade >= 80 => 'B',
                        $grade >= $kkm => 'C',
                        default => 'D',
                    };
                @endphp
                <tr>
                    <td class="border border-black p-1 text-center font-bold">{{ $idx + 1 }}</td>
                    <td class="border border-black p-1 text-center font-bold">{{ $isSubmitted ? $rank++ : '-' }}</td>
                    <td class="border border-black p-1 text-center font-mono text-[11px]">{{ $student?->nis ?? '-' }}</td>
                    <td class="border border-black p-1 font-semibold uppercase text-[11px]">{{ $student?->name ?? 'Siswa #'.$session->student_id }}</td>
                    <td class="border border-black p-1 text-center font-bold text-[11px]">{{ $student?->schoolClass?->name ?? '-' }}</td>
                    <td class="border border-black p-1 text-center text-[10px]">{{ $session->room_name ?: '-' }}</td>
                    <td class="border border-black p-1 text-center text-[11px]">
                        {{ (int) ($session->total_correct ?? 0) }} / {{ (int) ($session->total_incorrect ?? 0) }}
                    </td>
                    <td class="border border-black p-1 text-center font-bold">
                        {{ $isSubmitted ? number_format($grade, 1) : '-' }}
                    </td>
                    <td class="border border-black p-1 text-center font-bold">{{ $predicate }}</td>
                    <td class="border border-black p-1 text-center text-[10px] font-bold">
                        @if(! $isSubmitted)
                            <span class="text-slate-500 italic font-normal">Belum Selesai</span>
                        @elseif($passed)
                            <span class="text-emerald-800">TUNTAS</span>
                        @else
                            <span class="text-rose-700">REMEDIAL</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="border border-black p-6 text-center italic">Belum ada data peserta ujian pada filter ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- TANDA TANGAN RESMI -->
    <div class="flex justify-between items-start text-xs pt-4" style="page-break-inside: avoid;">
        <div class="text-center w-64">
            <div>Mengetahui,</div>
            <div class="font-bold">Kepala {{ $school['name'] }}</div>
            <div class="h-20"></div>
            <div class="font-bold underline">{{ $school['headmaster_name'] }}</div>
            <div>NIP. {{ $school['headmaster_nip'] }}</div>
        </div>
        <div class="text-center w-64">
            <div>Lengkong, {{ now()->translatedFormat('d F Y') }}</div>
            <div class="font-bold">Guru Mata Pelajaran</div>
            <div class="h-20"></div>
            <div class="font-bold underline">{{ $exam->teacher?->name ?: '(...................................................)' }}</div>
            <div>NIP. {{ $exam->teacher?->nip ?: '.................................................' }}</div>
        </div>
    </div>

</body>
</html>
