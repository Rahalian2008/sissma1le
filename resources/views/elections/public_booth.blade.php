<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-950 text-slate-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bilik Suara Mandiri E-Voting - {{ $voter ? $voter->name . ' | ' : '' }}{{ $schoolName }}</title>
    @php
        $boothLogoUrl = $schoolLogoUrl ?? ($school?->logo_url ?? asset('images/logo.png'));
        $boothFaviconUrl = $schoolFaviconUrl ?? $boothLogoUrl;
    @endphp
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="{{ $boothFaviconUrl }}">
    <link rel="shortcut icon" href="{{ $boothFaviconUrl }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="{{ asset('js/alpine.min.js') }}"></script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="min-h-full overflow-x-hidden flex flex-col bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 text-slate-100"
      x-data="{
          confirmOpen: false,
          submitting: false,
          modalTitle: '',
          modalAction: '',
          modalCandidateId: '',
          modalCandidateNumber: '',
          modalCandidateName: '',
          modalCastMethod: 'booth_nisn',
          modalVoterType: '{{ $voterType ?? 'student' }}',
          modalVoterId: '{{ $voter?->id ?? '' }}',
          openVoteConfirm(data) {
              this.submitting = false;
              this.modalTitle = data.electionTitle;
              this.modalAction = data.action;
              this.modalCandidateId = data.candidateId;
              this.modalCandidateNumber = data.candidateNumber;
              this.modalCandidateName = data.candidateName;
              this.modalCastMethod = data.castMethod;
              this.modalVoterType = data.voterType || '{{ $voterType ?? 'student' }}';
              this.modalVoterId = data.voterId || '{{ $voter?->id ?? '' }}';
              this.confirmOpen = true;
          }
      }">

    <!-- Top Navigation Bar (Fleksibel dengan Fitur Auto) -->
    <header class="border-b border-slate-800/80 bg-slate-900/75 backdrop-blur-xl sticky top-0 z-40">
        <div class="max-w-[1600px] mx-auto px-3 sm:px-6 min-h-16 h-auto py-2 flex flex-wrap items-center justify-between gap-2 sm:gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-indigo-500 to-emerald-400 p-0.5 shadow-md shadow-indigo-500/20 shrink-0">
                    <div class="w-full h-full bg-slate-950 rounded-[10px] flex items-center justify-center text-white font-black text-sm overflow-hidden">
                        @if(!empty($boothLogoUrl))
                            <img src="{{ $boothLogoUrl }}" alt="Logo {{ $schoolName }}" class="w-full h-full object-contain p-0.5 rounded-[10px]">
                        @else
                            1LE
                        @endif
                    </div>
                </div>
                <div class="min-w-0">
                    <h1 class="text-sm font-extrabold text-white tracking-tight flex items-center gap-1.5 flex-wrap">
                        <span>Bilik Suara E-Voting</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">
                            Tanpa Login
                        </span>
                    </h1>
                    <p class="text-[11px] text-slate-400 truncate max-w-xs sm:max-w-md">{{ $schoolName }}</p>
                </div>
            </div>

            <div class="flex items-center gap-1.5 sm:gap-2 shrink-0 flex-wrap justify-end">
                <x-display-auto-scaler mode="responsive" variant="dark" accent="emerald" storage-key="voting_booth_zoom_mode" />

                @if($activeMonitorElection)
                <a href="{{ route('public.elections.monitor', $activeMonitorElection) }}" target="_blank"
                   class="px-2.5 sm:px-3 py-1.5 rounded-xl bg-emerald-500/15 hover:bg-emerald-500/25 text-emerald-300 text-xs font-bold border border-emerald-500/30 flex items-center gap-1.5 transition whitespace-nowrap">
                    <span>📺</span>
                    <span class="hidden sm:inline">Monitor Real-Time</span>
                </a>
                @endif
                <a href="{{ route('portal.select') }}"
                   class="px-2.5 sm:px-3 py-1.5 rounded-xl bg-slate-800/80 hover:bg-slate-700/80 text-slate-200 text-xs font-bold border border-slate-700 flex items-center gap-1.5 transition whitespace-nowrap">
                    <span>Portal Sekolah</span>
                    <span class="text-slate-400">→</span>
                </a>
            </div>
        </div>
    </header>

    <main class="flex-1 max-w-[1600px] w-full mx-auto px-4 sm:px-6 py-5 sm:py-8 space-y-6">
        <!-- Flash Notifications -->
        @if(session('vote_completed'))
            @php $vc = session('vote_completed'); @endphp
            <div x-data="{ show: true, sec: 6 }"
                 x-init="let t = setInterval(() => { sec--; if (sec <= 0) { show = false; clearInterval(t); } }, 1000)"
                 x-show="show" x-transition
                 class="rounded-3xl bg-gradient-to-r from-emerald-600 via-teal-600 to-emerald-700 border border-emerald-300/40 p-5 sm:p-6 text-white shadow-2xl flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex items-start sm:items-center gap-4">
                    <div class="w-12 h-12 rounded-2xl bg-white/20 flex items-center justify-center text-2xl shrink-0">✓</div>
                    <div>
                        <div class="text-[11px] font-black uppercase tracking-widest text-emerald-100">
                            Pencoblosan Otomatis Selesai &bull; Hak Pilih Terkunci
                        </div>
                        <h3 class="text-lg sm:text-xl font-black mt-0.5">Terima Kasih, {{ $vc['voter_name'] }}!</h3>
                        <p class="text-xs sm:text-sm text-emerald-50 mt-0.5">
                            Suara Anda pada <strong>{{ $vc['election_title'] }}</strong> sah tercatat pada {{ $vc['voted_at'] }} dan tidak dapat memilih ulang.
                        </p>
                    </div>
                </div>

                <div class="flex flex-col sm:items-end gap-2 shrink-0">
                    <div class="px-4 py-2 rounded-xl bg-slate-950/35 border border-white/20 font-mono text-sm font-black tracking-wider">
                        {{ $vc['receipt_code'] }}
                    </div>
                    <button type="button" @click="show = false"
                            class="text-[11px] font-bold text-emerald-100 hover:text-white underline cursor-pointer">
                        Tutup Sekarang (otomatis dalam <span x-text="sec"></span>s)
                    </button>
                </div>
            </div>
        @endif

        @if(session('success'))
            <div class="p-4 sm:p-5 rounded-2xl bg-emerald-500/15 border border-emerald-400/40 text-emerald-200 text-xs sm:text-sm font-bold flex items-start gap-3 shadow-lg">
                <span class="text-xl shrink-0">✅</span>
                <div class="flex-1">{{ session('success') }}</div>
            </div>
        @endif

        @if(session('error'))
            <div class="p-4 rounded-2xl bg-rose-500/15 border border-rose-400/40 text-rose-200 text-xs sm:text-sm font-bold flex items-start gap-3">
                <span class="text-xl shrink-0">⚠️</span>
                <div class="flex-1">{{ session('error') }}</div>
            </div>
        @endif

        <!-- Search Bar Section (Gaya Portal Orang Tua) -->
        <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-5 sm:p-7 shadow-2xl backdrop-blur-xl">
            <div class="max-w-2xl mx-auto text-center mb-5">
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-indigo-500/20 text-indigo-300 border border-indigo-500/30 inline-flex items-center gap-1.5 mb-2">
                    <span>🗳️</span> Bilik Suara Digital Tanpa Handphone &bull; LUBER &amp; JURDIL
                </span>
                <h2 class="text-xl sm:text-2xl font-black text-white">Gunakan Hak Pilih di Bilik Suara</h2>
                <p class="text-xs sm:text-sm text-slate-400 mt-1">
                    Masukkan nomor <strong>NISN</strong> (Peserta Didik), <strong>NIP</strong> (Kepala Sekolah, Guru &amp; TU), <strong>Kode Tiket / No. Identitas DPTb</strong> (Pemilih Tambahan / Pihak Luar), atau tap Kartu RFID.
                </p>
            </div>

            <form action="{{ $election ? route('public.elections.booth', $election) : route('public.elections.booth') }}" method="GET" class="max-w-xl mx-auto">
                <div class="flex flex-col sm:flex-row items-center gap-2.5">
                    <div class="relative w-full">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2" />
                            </svg>
                        </div>
                        <input type="text" name="nisn" value="{{ $identifier }}" required autofocus autocomplete="off"
                            placeholder="Ketik NISN / NIP / Kode DPTb (DPTB-...) / NIK / RFID"
                            class="w-full pl-11 pr-4 py-3.5 bg-slate-950/80 border border-slate-700 rounded-2xl text-sm sm:text-base font-bold text-white placeholder-slate-500 focus:outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/30 transition tracking-wide">
                    </div>
                    <button type="submit"
                        class="w-full sm:w-auto px-6 py-3.5 bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 text-slate-950 font-black rounded-2xl shadow-lg shadow-emerald-500/25 transition shrink-0 flex items-center justify-center gap-2 text-sm cursor-pointer">
                        <span>🗳️ Buka Surat Suara</span>
                    </button>
                </div>
                <div class="flex items-center justify-center gap-4 mt-2.5 text-[11px] text-slate-400">
                    <span>💡 Siswa: NISN &bull; Kepsek/Guru/TU: NIP &bull; Pemilih Tambahan (DPTb): Kode Tiket / NIK</span>
                </div>
            </form>
        </div>

        @if($errorMessage)
            <div class="p-4 bg-rose-500/10 border border-rose-500/30 rounded-2xl text-rose-300 text-xs sm:text-sm flex items-start gap-3">
                <span class="text-lg">⚠️</span>
                <div class="flex-1">
                    <div class="font-bold">Data Pemilih Tidak Ditemukan</div>
                    <div class="mt-0.5 text-rose-300/90">{{ $errorMessage }}</div>
                </div>
            </div>
        @endif

        @if($voter)
            @php
                $isStudentVoter = $voterType === 'student';
                $isAdditionalVoter = $voterType === 'additional';
                $voterDisplayName = $isAdditionalVoter ? $voter->full_name : $voter->name;
                $detectedMethod = $isAdditionalVoter
                    ? 'booth_dptb'
                    : ($isStudentVoter
                        ? ((! empty($voter->rfid_uid) && trim($identifier) === trim($voter->rfid_uid)) ? 'booth_rfid' : 'booth_nisn')
                        : 'booth_nip');
            @endphp

            <!-- Voter Header Profile Card (Identik Gaya Portal Orang Tua) -->
            <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 rounded-3xl p-6 sm:p-7 border border-indigo-900/50 shadow-xl flex flex-col md:flex-row md:items-center justify-between gap-5">
                <div class="flex items-start sm:items-center gap-4 min-w-0">
                    <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-gradient-to-tr from-emerald-500 to-indigo-500 p-1 shrink-0 shadow-lg shadow-emerald-500/20">
                        <div class="w-full h-full bg-slate-900 rounded-[12px] flex items-center justify-center font-black text-xl sm:text-2xl text-white">
                            {{ strtoupper(substr($voterDisplayName, 0, 2)) }}
                        </div>
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            @if($isAdditionalVoter)
                                <span class="px-2.5 py-0.5 rounded-full bg-teal-500/20 text-teal-300 text-[11px] font-bold border border-teal-500/30">
                                    {{ $voter->unit_or_origin }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full bg-amber-500/20 text-amber-300 text-[11px] font-semibold border border-amber-500/30">
                                    ● {{ $voter->category_label }}
                                </span>
                            @elseif($isStudentVoter)
                                <span class="px-2.5 py-0.5 rounded-full bg-indigo-500/20 text-indigo-300 text-[11px] font-bold border border-indigo-500/30">
                                    Kelas {{ $voter->schoolClass?->name ?? $voter->current_rombel ?? 'Umum' }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 text-[11px] font-semibold border border-emerald-500/30">
                                    ● DPT Siswa Aktif
                                </span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full bg-amber-500/20 text-amber-300 text-[11px] font-bold border border-amber-500/30">
                                    {{ $voter->position ?: $voter->employment_type }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 text-[11px] font-semibold border border-emerald-500/30">
                                    ● DPT Kepala Sekolah / Guru / TU
                                </span>
                            @endif
                        </div>
                        <h2 class="text-xl sm:text-2xl font-black text-white mt-1 truncate">{{ $voterDisplayName }}</h2>
                        <div class="flex items-center gap-3 text-xs text-slate-300 mt-1 flex-wrap">
                            @if($isAdditionalVoter)
                                <span>No. Identitas: <strong class="font-mono">{{ $voter->identity_number }}</strong></span>
                                <span>•</span>
                                <span>Tiket DPTb: <strong class="font-mono text-teal-300">{{ $voter->voter_code }}</strong></span>
                                <span>•</span>
                                <span>Dasar: <strong>{{ \Illuminate\Support\Str::limit($voter->reason, 60) }}</strong></span>
                            @elseif($isStudentVoter)
                                <span>NISN: <strong class="font-mono">{{ $voter->nisn }}</strong></span>
                                <span>•</span>
                                <span>NIS: <strong class="font-mono">{{ $voter->nis }}</strong></span>
                            @else
                                <span>NIP: <strong class="font-mono">{{ $voter->nip }}</strong></span>
                                <span>•</span>
                                <span>Unsur: <strong>{{ $voter->employment_type }}</strong></span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2 self-start md:self-auto shrink-0">
                    <a href="{{ $election ? route('public.elections.booth', $election) : route('public.elections.booth') }}"
                       class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-black shadow-md transition flex items-center gap-1.5">
                        <span>✓ Selesai / Pemilih Berikutnya</span>
                    </a>
                </div>
            </div>

            <!-- DAFTAR SURAT SUARA AKTIF UNTUK PEMILIH INI -->
            @if($ballots->isEmpty())
                <div class="rounded-3xl bg-slate-900/90 border border-slate-800 p-8 text-center space-y-2">
                    <div class="text-4xl">🗳️</div>
                    <h3 class="text-base font-black text-white">Tidak Ada Pemilihan Aktif untuk Profil Anda</h3>
                    <p class="text-xs text-slate-400">Saat ini tidak ada pemungutan suara aktif yang dibuka untuk kategori pemilih Anda, atau panitia belum mengaktifkan status pemilihan.</p>
                </div>
            @else
                <div class="space-y-6">
                    @foreach($ballots as $item)
                        @php
                            $el = $item['election'];
                            $st = $item['status'];
                        @endphp
                        <div class="rounded-3xl bg-slate-900/90 border border-slate-800 p-5 sm:p-6 shadow-xl space-y-5">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-4 border-b border-slate-800">
                                <div>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-indigo-500/20 text-indigo-300 border border-indigo-400/30">
                                            {{ $el->category_label }}
                                        </span>
                                        <span class="text-[11px] font-bold text-slate-400">Periode {{ $el->period_label }}</span>
                                    </div>
                                    <h3 class="text-lg sm:text-xl font-black text-white mt-1">{{ $el->title }}</h3>
                                </div>

                                @if($st['has_voted'])
                                    <span class="px-3 py-1.5 rounded-xl bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 text-xs font-black self-start sm:self-center">
                                        ✓ SUDAH MEMILIH &bull; {{ $st['participation']?->receipt_code }}
                                    </span>
                                @elseif($st['eligible'])
                                    <span class="px-3 py-1.5 rounded-xl bg-amber-500/20 text-amber-300 border border-amber-500/30 text-xs font-black self-start sm:self-center animate-pulse">
                                        🗳️ SILAKAN PILIH KANDIDAT
                                    </span>
                                @else
                                    <span class="px-3 py-1.5 rounded-xl bg-slate-800 text-slate-400 text-xs font-bold self-start sm:self-center">
                                        🔒 {{ $st['reason'] }}
                                    </span>
                                @endif
                            </div>

                            @if($st['has_voted'])
                                <div class="p-4 rounded-2xl bg-emerald-950/50 border border-emerald-500/30 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="text-xs text-emerald-200">
                                        Suara Anda pada pemilihan ini telah sah tersimpan secara rahasia pada <strong>{{ $st['participation']?->voted_at?->timezone('Asia/Jakarta')->format('d M Y H:i:s') }} WIB</strong>.
                                    </div>
                                    <div class="font-mono text-sm font-black text-white bg-emerald-600/40 px-3 py-1.5 rounded-xl border border-emerald-400/30 shrink-0">
                                        {{ $st['participation']?->receipt_code }}
                                    </div>
                                </div>
                            @elseif($st['eligible'])
                                <div class="grid grid-cols-1 sm:grid-cols-2 {{ $el->candidates->count() >= 3 ? 'lg:grid-cols-3' : '' }} {{ $el->candidates->count() >= 4 ? 'xl:grid-cols-4' : '' }} gap-4">
                                    @foreach($el->candidates as $cand)
                                    <div class="rounded-2xl bg-slate-950/70 border border-slate-800 hover:border-emerald-400/70 transition overflow-hidden flex flex-col justify-between">
                                        <div class="px-4 py-3 bg-slate-900 border-b border-slate-800 flex items-center justify-between">
                                            <span class="text-[11px] font-bold uppercase text-indigo-300">Nomor Urut</span>
                                            <span class="px-3 py-1 rounded-xl bg-emerald-400 text-slate-950 font-black text-base">{{ $cand->formatted_number }}</span>
                                        </div>

                                        <div class="p-4 text-center space-y-3 flex-1">
                                            @if($cand->photo_url)
                                                <img src="{{ $cand->photo_url }}" alt="{{ $cand->display_name }}"
                                                     class="w-32 h-36 mx-auto rounded-2xl object-cover border-2 border-indigo-500/30 shadow-md">
                                            @else
                                                <div class="w-24 h-24 mx-auto rounded-2xl bg-indigo-500/15 border border-indigo-500/30 text-indigo-300 font-black text-2xl flex items-center justify-center">
                                                    {{ $cand->formatted_number }}
                                                </div>
                                            @endif

                                            <div>
                                                <h4 class="text-base font-black text-white">{{ $cand->primary_name }}</h4>
                                                @if($cand->primary_class)
                                                    <div class="text-xs font-bold text-indigo-300">{{ $cand->primary_class }}</div>
                                                @endif
                                                @if($cand->secondary_name)
                                                    <div class="text-sm font-bold text-slate-200 mt-1">&amp; {{ $cand->secondary_name }}</div>
                                                    @if($cand->secondary_class)
                                                        <div class="text-[11px] text-teal-300 font-semibold">{{ $cand->secondary_class }}</div>
                                                    @endif
                                                @endif
                                            </div>

                                            @if($cand->tagline)
                                                <p class="text-[11px] italic text-slate-400">“{{ $cand->tagline }}”</p>
                                            @endif

                                            @if($cand->vision)
                                                <div class="text-left p-2.5 rounded-xl bg-slate-900/90 border border-slate-800 text-[11px] text-slate-300">
                                                    <strong class="text-indigo-300 block mb-0.5">Visi:</strong>
                                                    {{ $cand->vision }}
                                                </div>
                                            @endif
                                        </div>

                                        <div class="p-3.5 bg-slate-900/80 border-t border-slate-800">
                                            <button type="button"
                                                    @click="openVoteConfirm({
                                                        electionTitle: @js($el->title),
                                                        action: '{{ route('public.elections.booth.vote', $el) }}',
                                                        candidateId: '{{ $cand->id }}',
                                                        candidateNumber: '{{ $cand->formatted_number }}',
                                                        candidateName: @js($cand->display_name),
                                                        castMethod: '{{ $item['cast_method'] ?? $detectedMethod }}',
                                                        voterType: '{{ $item['voter_type'] ?? $voterType }}',
                                                        voterId: '{{ $item['voter_id'] ?? $voter?->id }}'
                                                    })"
                                                    class="w-full py-3 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 text-slate-950 font-black text-xs sm:text-sm shadow-lg shadow-emerald-500/20 cursor-pointer transition active:scale-95">
                                                🗳️ COBLOS NO. {{ $cand->formatted_number }}
                                            </button>
                                        </div>
                                    </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        @endif
    </main>

    <!-- MODAL KONFIRMASI COBLOS BILIK SUARA PUBLIK -->
    <div x-show="confirmOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/85 backdrop-blur-xs">
        <div @click.away="confirmOpen = false"
             class="w-full max-w-md bg-slate-900 border border-slate-700 rounded-3xl p-6 text-center space-y-4 shadow-2xl">
            <div class="text-4xl">🗳️</div>
            <div>
                <div class="text-[11px] font-black uppercase tracking-widest text-emerald-400" x-text="modalTitle"></div>
                <h3 class="text-xl font-black text-white mt-1">Konfirmasi Nomor Urut <span x-text="modalCandidateNumber"></span></h3>
                <p class="text-sm font-bold text-indigo-300 mt-0.5" x-text="modalCandidateName"></p>
                <p class="text-xs text-slate-400 mt-2">
                    Pilihan Anda bersifat rahasia dan hanya dapat diberikan 1 kali.
                </p>
            </div>

            <form :action="modalAction" method="POST" @submit="submitting = true" class="flex gap-2.5 pt-2">
                @csrf
                <input type="hidden" name="identifier" value="{{ $identifier }}">
                <input type="hidden" name="voter_type" :value="modalVoterType">
                <input type="hidden" name="voter_id" :value="modalVoterId">
                <input type="hidden" name="candidate_id" :value="modalCandidateId">
                <input type="hidden" name="cast_method" :value="modalCastMethod">
                <input type="hidden" name="single_election" value="{{ $election ? '1' : '0' }}">

                <button type="button" @click="confirmOpen = false" :disabled="submitting"
                        class="flex-1 py-3 rounded-xl bg-slate-800 hover:bg-slate-700 disabled:opacity-50 text-slate-200 font-bold text-xs cursor-pointer">
                    Batal
                </button>
                <button type="submit" :disabled="submitting"
                        class="flex-1 py-3 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 disabled:opacity-60 text-slate-950 font-black text-xs shadow-lg cursor-pointer">
                    <span x-show="!submitting">✓ YA, SAHKAN PILIHAN</span>
                    <span x-show="submitting" x-cloak>Menyimpan Suara...</span>
                </button>
            </form>
        </div>
    </div>
</body>
</html>
