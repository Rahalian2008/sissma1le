<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Berita Acara Ruangan (BAP) - {{ $selectedRoom?->name ?? 'Ruang Ujian' }}</title>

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
                margin: 12mm 16mm;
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
<body class="p-8 max-w-4xl mx-auto text-sm leading-relaxed">

    <!-- FLOATING ACTION BUTTONS (NO-PRINT) -->
    <div class="no-print fixed top-4 right-4 z-50 flex items-center gap-2 bg-slate-900/90 text-white p-2.5 rounded-2xl shadow-xl backdrop-blur-sm">
        <a href="{{ route('cbt.rooms.index') }}" class="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-sans font-bold transition">
            ← Kembali ke Ruang
        </a>
        <a href="{{ route('cbt.rooms.daftar_hadir', array_filter(['room_id' => $selectedRoom?->id, 'exam_id' => $selectedExamId, 'is_manual' => $is_manual ? 1 : 0, 'proctor_id' => $selectedProctorId, 'proctor_name' => $selectedProctorId ? null : request('proctor_name')])) }}"
           class="px-3 py-1.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-sans font-bold transition">
            📋 Daftar Hadir Ruang
        </a>
        <button onclick="window.print()" class="px-4 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-xs font-sans font-bold flex items-center gap-1.5 transition cursor-pointer">
            🖨️ Cetak Berita Acara Ruang
        </button>
    </div>

    <!-- FILTER PER RUANGAN (NO-PRINT) -->
    <div class="no-print mb-6 p-4 rounded-2xl bg-slate-100 border border-slate-200 flex flex-wrap items-center justify-between gap-3 text-xs font-sans">
        <div>
            <strong>Berita Acara Pelaksanaan (BAP) Berbasis Ruangan:</strong> Merangkum peserta lintas kelas &amp; mata pelajaran di dalam ruangan terpilih.
        </div>
        <form method="GET" action="{{ route('cbt.rooms.berita_acara') }}" class="flex items-center gap-2 flex-wrap">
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
                <option value="0" {{ ! $is_manual ? 'selected' : '' }}>Format Otomatis (Tervalidasi)</option>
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
    <div class="text-center mb-6">
        <h2 class="text-base font-bold uppercase underline tracking-wider">
            BERITA ACARA PELAKSANAAN ASESMEN UJIAN ONLINE (CBT) — PER RUANGAN
            @if($is_manual)
                <span class="no-print text-amber-700 text-xs block font-sans lowercase mt-0.5">(Format Blanko Manual Tulis Tangan)</span>
            @endif
        </h2>
        <div class="text-xs uppercase font-bold mt-0.5 tracking-wider">{{ $selectedRoom?->name ?? 'Ruang Ujian' }}</div>
    </div>

    <p class="mb-4 text-justify">
        Pada hari ini <strong>{{ $targetDate->translatedFormat('l') }}</strong>, tanggal <strong>{{ $targetDate->translatedFormat('d') }}</strong> bulan <strong>{{ $targetDate->translatedFormat('F') }}</strong> tahun <strong>{{ $targetDate->translatedFormat('Y') }}</strong>, di {{ $school['name'] }} telah diselenggarakan Asesmen Ujian Berbasis Komputer (CBT) pada ruangan tersebut dengan rincian data pelaksanaan sebagai berikut:
    </p>

    <table class="w-full mb-5 text-xs">
        <tr>
            <td class="w-52 py-1 font-bold">1. Satuan Pendidikan</td>
            <td class="w-3">:</td>
            <td>{{ $school['name'] }}</td>
        </tr>
        <tr>
            <td class="py-1 font-bold">2. Ruang Ujian / Lokasi</td>
            <td>:</td>
            <td class="font-bold uppercase">{{ $selectedRoom?->name ?? 'Ruang 01' }} {{ $selectedRoom?->location ? '('.$selectedRoom->location.')' : '' }}</td>
        </tr>
        <tr>
            <td class="py-1 font-bold">3. Rombel / Kelas Di dalam Ruang</td>
            <td>:</td>
            <td>{{ ! empty($class_breakdown) ? collect($class_breakdown)->pluck('class_name')->implode(', ') : 'Campuran Lintas Kelas / Tingkat' }}</td>
        </tr>
        <tr>
            <td class="py-1 font-bold">4. Mata Pelajaran Diujikan</td>
            <td>:</td>
            <td>
                @if($selectedExam)
                    {{ $selectedExam->subject?->name ?? $selectedExam->title }}
                @elseif(! empty($subjects_in_room))
                    {{ implode(', ', $subjects_in_room) }}
                @else
                    Semua Mata Pelajaran Aktif pada Ruang Ini
                @endif
            </td>
        </tr>
        <tr>
            <td class="py-1 font-bold">5. Jumlah Peserta Terdaftar</td>
            <td>:</td>
            <td><strong>{{ $is_manual ? '......' : $stats['total'] }}</strong> orang</td>
        </tr>
        <tr>
            <td class="py-1 font-bold">6. Jumlah Peserta Hadir (TTD Valid)</td>
            <td>:</td>
            <td><strong>{{ $is_manual ? '......' : $stats['present'] }}</strong> orang</td>
        </tr>
        <tr>
            <td class="py-1 font-bold">7. Jumlah Peserta Tidak Hadir</td>
            <td>:</td>
            <td><strong>{{ $is_manual ? '......' : $stats['absent'] }}</strong> orang</td>
        </tr>
        <tr>
            <td class="py-1 font-bold">8. Pengawas Ruang Ujian</td>
            <td>:</td>
            <td class="font-bold">{{ ($selectedProctorName ?? $selectedRoom?->proctor_name) ?: '........................................' }}</td>
        </tr>
    </table>

    @if(! $is_manual && ! empty($class_breakdown))
        <div class="mb-4">
            <div class="font-bold text-xs mb-1">Rekapitulasi Kehadiran Per Kelas dalam {{ $selectedRoom?->name ?? 'Ruang' }}:</div>
            <table class="w-full border-collapse border border-black text-xs">
                <thead>
                    <tr class="bg-slate-100 text-center font-bold">
                        <th class="border border-black p-1 w-10">No</th>
                        <th class="border border-black p-1">Kelas / Rombel</th>
                        <th class="border border-black p-1 w-24">Terdaftar</th>
                        <th class="border border-black p-1 w-24">Hadir</th>
                        <th class="border border-black p-1 w-28">Tidak Hadir</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($class_breakdown as $cIdx => $cb)
                        <tr>
                            <td class="border border-black p-1 text-center">{{ $cIdx + 1 }}</td>
                            <td class="border border-black p-1 font-bold">{{ $cb['class_name'] }}</td>
                            <td class="border border-black p-1 text-center">{{ $cb['total'] }}</td>
                            <td class="border border-black p-1 text-center font-bold text-emerald-800">{{ $cb['present'] }}</td>
                            <td class="border border-black p-1 text-center">{{ $cb['absent'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if(! $is_manual && ! empty($absent_students))
        <div class="mb-4">
            <div class="font-bold text-xs mb-1">Rincian Peserta Tidak Hadir di Ruang Ini:</div>
            <table class="w-full border-collapse border border-black text-xs">
                <thead>
                    <tr class="bg-slate-100 text-center font-bold">
                        <th class="border border-black p-1 w-10">No</th>
                        <th class="border border-black p-1 w-16">Kursi</th>
                        <th class="border border-black p-1 w-24">NIS</th>
                        <th class="border border-black p-1">Nama Peserta</th>
                        <th class="border border-black p-1 w-24">Kelas</th>
                        <th class="border border-black p-1 w-32">Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($absent_students as $idx => $abs)
                        <tr>
                            <td class="border border-black p-1 text-center">{{ $idx + 1 }}</td>
                            <td class="border border-black p-1 text-center font-mono">{{ $abs['seat_number'] }}</td>
                            <td class="border border-black p-1 text-center font-mono">{{ $abs['student']->nis }}</td>
                            <td class="border border-black p-1 uppercase">{{ $abs['student']->name }}</td>
                            <td class="border border-black p-1 text-center font-bold">{{ $abs['class_name'] }}</td>
                            <td class="border border-black p-1 italic text-slate-600 text-center">Belum Hadir / TTD</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @elseif($is_manual)
        <div class="mb-4">
            <div class="font-bold text-xs mb-1">Rincian Peserta Tidak Hadir (Diisi Pengawas Ruang):</div>
            <table class="w-full border-collapse border border-black text-xs">
                <thead>
                    <tr class="bg-slate-100 text-center font-bold">
                        <th class="border border-black p-1 w-10">No</th>
                        <th class="border border-black p-1 w-24">NIS / Kursi</th>
                        <th class="border border-black p-1">Nama Peserta &amp; Kelas</th>
                        <th class="border border-black p-1 w-36">Alasan / Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @for($m = 1; $m <= 4; $m++)
                        <tr class="h-7">
                            <td class="border border-black p-1 text-center">{{ $m }}</td>
                            <td class="border border-black p-1"></td>
                            <td class="border border-black p-1"></td>
                            <td class="border border-black p-1"></td>
                        </tr>
                    @endfor
                </tbody>
            </table>
        </div>
    @endif

    <!-- CATATAN KHUSUS -->
    <div class="border border-black p-3 mb-6">
        <div class="font-bold underline text-xs mb-2">CATATAN KHUSUS SELAMA UJIAN BERLANGSUNG DI RUANGAN:</div>
        @if($is_manual)
            <div class="min-h-[70px] space-y-4 pt-1">
                <div class="border-b border-dotted border-black/40 h-4"></div>
                <div class="border-b border-dotted border-black/40 h-4"></div>
                <div class="border-b border-dotted border-black/40 h-4"></div>
            </div>
        @else
            <p class="text-xs leading-relaxed text-slate-800 min-h-[45px]">
                Pelaksanaan asesmen ujian berbasis komputer (CBT) di {{ $selectedRoom?->name ?? 'Ruang Ujian' }} berlangsung tertib, aman, dan terkendali. Daftar hadir digital peserta telah tervalidasi otomatis ke ruang serta masing-masing kelas.
            </p>
        @endif
    </div>

    <p class="mb-6 text-xs text-justify">
        Demikian Berita Acara Pelaksanaan Ujian Berbasis Komputer (CBT) Per Ruangan ini dibuat dengan sesungguhnya untuk dipergunakan sebagaimana mestinya.
    </p>

    <div class="flex justify-between items-start text-xs pt-2" style="page-break-inside: avoid;">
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
