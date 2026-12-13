<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Hadir Ujian - {{ $exam->title }} - {{ $selectedRoom ?: 'Semua Ruang' }}</title>
    
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,600,700,900&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css'])

    <!-- KaTeX with mhchem Extension -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/katex.min.css">
    <script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/katex.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/contrib/mhchem.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/contrib/auto-render.min.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            if (typeof renderMathInElement === 'function') {
                renderMathInElement(document.body, {
                    delimiters: [
                        {left: '$$', right: '$$', display: true},
                        {left: '$', right: '$', display: false},
                        {left: '\\(', right: '\\)', display: false},
                        {left: '\\[', right: '\\]', display: true}
                    ],
                    throwOnError: false
                });
            }
        });
    </script>

    <style>
        body {
            font-family: 'Times New Roman', Times, serif;
            color: #000;
            background: #fff;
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
        <a href="{{ route('cbt.exams.show', $exam->id) }}" class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-sans font-bold transition">
            ← Kembali
        </a>
        <button onclick="window.print()" class="px-4 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-xs font-sans font-bold flex items-center gap-1.5 transition cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
            Cetak Daftar Hadir
        </button>
    </div>

    <!-- FILTER BAR: RUANG, KELAS & FORMAT MANUAL (NO-PRINT) -->
    <div class="no-print mb-6 p-4 rounded-2xl bg-slate-100 border border-slate-200 flex flex-wrap items-center justify-between gap-3 text-xs font-sans">
        <div>
            <strong>Daftar Hadir Per Mata Pelajaran:</strong> Validasi otomatis per ruang &amp; per kelas saat siswa menandatangani daftar hadir masuk ujian.
        </div>
        <form method="GET" action="{{ route('cbt.documents.daftar_hadir', $exam->id) }}" class="flex items-center gap-2 flex-wrap">
            <select name="room" onchange="this.form.submit()" class="text-xs rounded-xl border-slate-300 py-1.5 px-3 bg-white font-bold">
                <option value="">-- Semua Ruang --</option>
                @foreach($availableRooms as $r)
                    <option value="{{ $r }}" {{ ($selectedRoom === $r) ? 'selected' : '' }}>{{ $r }}</option>
                @endforeach
            </select>

            <select name="class_id" onchange="this.form.submit()" class="text-xs rounded-xl border-slate-300 py-1.5 px-3 bg-white font-bold">
                <option value="">-- Semua Kelas (Per Mapel) --</option>
                @foreach($exam->classes as $c)
                    <option value="{{ $c->id }}" {{ request('class_id') == $c->id ? 'selected' : '' }}>Per Kelas: {{ $c->name }}</option>
                @endforeach
            </select>

            <select name="is_manual" onchange="this.form.submit()" class="text-xs rounded-xl border-slate-300 py-1.5 px-3 bg-white font-bold {{ $is_manual ? 'text-amber-700 border-amber-400' : 'text-slate-800' }}">
                <option value="0" {{ ! $is_manual ? 'selected' : '' }}>Format Otomatis (Tervalidasi)</option>
                <option value="1" {{ $is_manual ? 'selected' : '' }}>Format Manual / Blanko Kosong</option>
            </select>

            <a href="{{ route('cbt.rooms.daftar_hadir') }}" class="px-3 py-1.5 rounded-xl bg-indigo-600 text-white font-bold">
                🏛️ Buka Versi Per Ruangan
            </a>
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
            DAFTAR HADIR PESERTA ASESMEN UJIAN ONLINE (CBT)
            @if($is_manual)
                <span class="no-print text-amber-700 text-xs block font-sans lowercase mt-0.5">(Format Blanko Manual Tulis Tangan)</span>
            @endif
        </h2>
        <div class="text-xs uppercase font-bold mt-0.5 tracking-wider">{{ $exam->title }}</div>
    </div>

    <!-- IDENTITAS UJIAN & RUANG -->
    <div class="grid grid-cols-2 gap-x-8 text-xs mb-3">
        <table class="w-full">
            <tr>
                <td class="w-32 py-0.5 font-bold">Mata Pelajaran</td>
                <td class="w-3">:</td>
                <td>{{ $exam->subject?->name ?? 'Umum' }}</td>
            </tr>
            <tr>
                <td class="py-0.5 font-bold">Kelas / Rombel</td>
                <td>:</td>
                <td>{{ $selectedClass?->name ?? $exam->classes->pluck('name')->implode(', ') }}</td>
            </tr>
            <tr>
                <td class="py-0.5 font-bold">Hari, Tanggal</td>
                <td>:</td>
                <td>{{ $exam->start_time ? $exam->start_time->translatedFormat('l, d F Y') : now()->translatedFormat('l, d F Y') }}</td>
            </tr>
        </table>
        <table class="w-full">
            <tr>
                <td class="w-32 py-0.5 font-bold">Waktu / Durasi</td>
                <td class="w-3">:</td>
                <td>{{ $exam->duration_minutes }} Menit</td>
            </tr>
            <tr>
                <td class="py-0.5 font-bold">Ruang Ujian</td>
                <td>:</td>
                <td class="font-bold uppercase">{{ $selectedRoom ?: 'Semua Ruang' }}</td>
            </tr>
            <tr>
                <td class="py-0.5 font-bold">Rekap Kehadiran</td>
                <td>:</td>
                @if($is_manual)
                    <td>.......... Hadir / .......... Siswa (.......... Tidak Hadir)</td>
                @else
                    <td><strong>{{ $stats['present'] }} Hadir</strong> / {{ $stats['total'] }} Siswa ({{ $stats['absent'] }} Tidak Hadir • {{ $stats['signed'] ?? 0 }} TTD Digital)</td>
                @endif
            </tr>
        </table>
    </div>

    @if(! $is_manual && ! empty($class_breakdown))
        <div class="mb-3 p-2 border border-black/40 bg-slate-50 text-[11px] flex flex-wrap gap-x-4 gap-y-1">
            <span class="font-bold">Validasi Per Kelas:</span>
            @foreach($class_breakdown as $cb)
                <span><strong>{{ $cb['class_name'] }}:</strong> {{ $cb['present'] }}/{{ $cb['total'] }} Hadir</span>
            @endforeach
        </div>
    @endif

    <!-- TABEL DAFTAR HADIR -->
    <table class="w-full border-collapse border border-black text-xs mb-6">
        <thead>
            <tr class="bg-slate-100 text-center font-bold">
                <th class="border border-black p-2 w-8">No</th>
                <th class="border border-black p-2 w-28">No. Peserta</th>
                <th class="border border-black p-2 w-20">NIS</th>
                <th class="border border-black p-2">Nama Lengkap Peserta</th>
                <th class="border border-black p-2 w-20">Kelas</th>
                <th class="border border-black p-2 w-32 text-center" colspan="2">Tanda Tangan</th>
                <th class="border border-black p-2 w-20">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                @php 
                    $student = $row['student'] ?? null; 
                    $no = $row['no'];
                @endphp
                <tr class="h-9">
                    <td class="border border-black p-1 text-center font-bold">{{ $no }}</td>
                    <td class="border border-black p-1 text-center font-mono text-[11px]">{{ $row['participant_number'] }}</td>
                    <td class="border border-black p-1 text-center font-mono text-[11px]">{{ $student?->nis ?? ($row['nis'] ?? '') }}</td>
                    <td class="border border-black p-1 font-semibold uppercase text-[11px]">
                        {{ $student?->name ?? ($row['name'] ?? '') }}
                    </td>
                    <td class="border border-black p-1 text-center font-medium text-[11px]">
                        {{ $row['class_name'] ?? ($student?->schoolClass?->name ?? '-') }}
                    </td>
                    
                    <!-- KOLOM TANDA TANGAN ZIG-ZAG / TTD DIGITAL -->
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
                            <span class="text-slate-400 italic">Belum Hadir</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="border border-black p-6 text-center italic">Tidak ada siswa terdaftar pada ruang / rombel ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- TANDA TANGAN PENGAWAS RUANG -->
    <div class="flex justify-between items-start text-xs pt-4" style="page-break-inside: avoid;">
        <div class="text-center w-64">
            <div>Mengetahui,</div>
            <div class="font-bold">Kepala SMA Negeri 1 Lengkong</div>
            <div class="h-20"></div>
            <div class="font-bold underline">{{ $school['headmaster_name'] }}</div>
            <div>NIP. {{ $school['headmaster_nip'] }}</div>
        </div>
        <div class="text-center w-64">
            <div>Lengkong, {{ now()->translatedFormat('d F Y') }}</div>
            <div class="font-bold">Pengawas Ruang Ujian ({{ $selectedRoom ?: 'Ruang 01' }})</div>
            <div class="h-20"></div>
            <div class="font-bold underline">(...................................................)</div>
            <div>NIP. .................................................</div>
        </div>
    </div>

</body>
</html>
