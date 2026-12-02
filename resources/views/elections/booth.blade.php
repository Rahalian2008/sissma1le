@extends('layouts.app')

@section('title', 'Mode Bilik Suara TPS - ' . $election->title)

@section('content')
<div class="max-w-6xl mx-auto space-y-5"
     x-data="votingBooth({
         lookupUrl: '{{ route('elections.booth.lookup', $election) }}',
         voteUrl: '{{ route('elections.booth.vote', $election) }}',
         csrfToken: '{{ csrf_token() }}',
         initialParticipations: {{ $analytics['participations_count'] }},
         dptCount: {{ $analytics['dpt_count'] }},
         turnoutPct: {{ $analytics['turnout_pct'] }},
         isVotingOpen: {{ $election->isVotingOpen() ? 'true' : 'false' }}
     })">

    <!-- Top Booth Header Bar -->
    <div class="rounded-3xl bg-gradient-to-r from-slate-950 via-indigo-950 to-slate-900 text-white p-5 sm:p-6 shadow-xl border border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="space-y-1">
            <div class="flex items-center gap-2 flex-wrap">
                <a href="{{ route('elections.show', $election) }}"
                   class="px-3 py-1 rounded-lg bg-white/10 hover:bg-white/20 text-xs font-bold text-slate-200 transition">
                    ← Kembali ke Panel
                </a>
                <span class="px-2.5 py-1 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-400/30 text-[10px] font-black uppercase tracking-wider flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    MODE BILIK SUARA TPS
                </span>
            </div>
            <h1 class="text-lg sm:text-2xl font-black tracking-tight">{{ $election->title }}</h1>
            <p class="text-xs text-slate-300">
                Pemilih cukup menempelkan <strong>Kartu RFID</strong> atau memasukkan <strong>NISN / NIS</strong> untuk membuka surat suara sekali pakai.
            </p>
        </div>

        <div class="bg-white/10 border border-white/15 rounded-2xl px-4 py-3 text-center shrink-0">
            <div class="text-[10px] uppercase font-bold text-slate-300">Partisipasi DPT</div>
            <div class="text-xl sm:text-2xl font-black text-emerald-300 tabular-nums">
                <span x-text="participationsCount"></span> / <span x-text="dptCount"></span>
                <span class="text-xs font-bold">(<span x-text="turnoutPct"></span>%)</span>
            </div>
        </div>
    </div>

    @if(! $election->isVotingOpen())
        <div class="rounded-2xl bg-rose-50 dark:bg-rose-950/60 border border-rose-300 dark:border-rose-800 p-5 text-center space-y-2">
            <div class="text-2xl">🔒</div>
            <h3 class="text-base font-black text-rose-900 dark:text-rose-200">Bilik Suara Belum Dapat Digunakan</h3>
            <p class="text-xs text-rose-700 dark:text-rose-300">
                Status pemilihan saat ini: <strong>{{ $election->status_label }}</strong>. Panitia harus menekan tombol <strong>"Buka Pemungutan Suara"</strong> terlebih dahulu.
            </p>
        </div>
    @else
        <!-- ======================================================= -->
        <!-- STEP 1: VERIFIKASI IDENTITAS PEMILIH (RFID / NISN / NIS) -->
        <!-- ======================================================= -->
        <div x-show="step === 'lookup'" x-cloak
             class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 p-6 sm:p-10 shadow-lg text-center space-y-6">
            <div class="w-20 h-20 mx-auto rounded-3xl bg-gradient-to-tr from-indigo-600 to-teal-500 text-white flex items-center justify-center text-4xl shadow-lg shadow-indigo-500/25">
                💳
            </div>
            <div class="max-w-md mx-auto space-y-1.5">
                <h2 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white">Verifikasi Pemilih Tetap (DPT / DPTb)</h2>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                    Tap Kartu Pelajar RFID pada mesin reader atau ketikkan <strong>NISN / NIS / NIP / Kode DPTb / NIK</strong> lalu tekan Enter.
                </p>
            </div>

            <form @submit.prevent="lookupStudent()" class="max-w-lg mx-auto space-y-3">
                <div class="flex flex-col sm:flex-row gap-2.5">
                    <input type="text"
                           x-ref="identifierInput"
                           x-model="identifier"
                           autofocus
                           autocomplete="off"
                           placeholder="Scan RFID / NISN Siswa / NIP GTK / Kode DPTb..."
                           class="flex-1 px-4 py-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800 border-2 border-indigo-200 dark:border-slate-700 focus:border-indigo-500 text-base font-mono font-bold text-slate-900 dark:text-white outline-none text-center sm:text-left">
                    <button type="submit"
                            :disabled="loading || !identifier.trim()"
                            class="px-6 py-3.5 rounded-2xl bg-indigo-600 hover:bg-indigo-500 disabled:opacity-50 text-white font-black text-sm shadow-lg shadow-indigo-600/25 cursor-pointer transition">
                        <span x-show="!loading">Periksa Hak Pilih →</span>
                        <span x-show="loading">Memeriksa...</span>
                    </button>
                </div>

                <!-- Pesan Error / Ditolak -->
                <div x-show="errorMessage" x-cloak
                     class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/60 border border-rose-300 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-xs sm:text-sm font-bold">
                    <div x-text="errorMessage"></div>
                    <template x-if="deniedStudent && deniedStudent.receipt_code">
                        <div class="mt-1.5 text-xs font-mono text-rose-700 dark:text-rose-300">
                            Pemilih: <span x-text="deniedStudent.name"></span> (<span x-text="deniedStudent.class_name"></span>) &bull; Bukti: <span x-text="deniedStudent.receipt_code"></span>
                        </div>
                    </template>
                </div>
            </form>
        </div>

        <!-- ======================================================= -->
        <!-- STEP 2: SURAT SUARA BILIK PENCOBLOSAN                   -->
        <!-- ======================================================= -->
        <div x-show="step === 'ballot'" x-cloak class="space-y-5">
            <!-- Banner Sapaan Pemilih -->
            <div class="rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-300 dark:border-emerald-700 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3.5">
                    <div class="w-12 h-12 rounded-2xl bg-emerald-600 text-white font-black text-lg flex items-center justify-center shrink-0"
                         x-text="verifiedStudent?.initials || 'S'"></div>
                    <div>
                        <div class="text-[10px] font-black uppercase tracking-wider text-emerald-700 dark:text-emerald-300">Pemilih Sah Terverifikasi</div>
                        <h3 class="text-base sm:text-lg font-black text-slate-900 dark:text-white" x-text="verifiedStudent?.name"></h3>
                        <p class="text-xs text-slate-600 dark:text-slate-300">
                            <span x-text="verifiedStudent?.voter_type === 'ptk' ? 'Unit / Jabatan:' : (verifiedStudent?.voter_type === 'additional' ? 'Asal / Kategori:' : 'Kelas:')"></span>
                            <strong x-text="verifiedStudent?.class_name"></strong>
                            &bull;
                            <span x-text="verifiedStudent?.voter_type === 'ptk' ? 'NIP:' : (verifiedStudent?.voter_type === 'additional' ? 'Identitas DPTb:' : 'NISN:')"></span>
                            <span class="font-mono" x-text="verifiedStudent?.nisn"></span>
                        </p>
                    </div>
                </div>

                <button type="button" @click="resetBooth()"
                        class="px-4 py-2 rounded-xl bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-bold text-xs cursor-pointer self-start sm:self-center">
                    ✕ Batalkan / Ganti Pemilih
                </button>
            </div>

            <!-- Grid Kandidat Bilik -->
            <div class="grid grid-cols-1 sm:grid-cols-2 {{ $election->candidates->count() >= 3 ? 'lg:grid-cols-3' : '' }} gap-5">
                @foreach($election->candidates as $cand)
                <div class="bg-white dark:bg-slate-900 rounded-3xl border-2 border-slate-200 dark:border-slate-800 hover:border-emerald-500 shadow-md overflow-hidden flex flex-col justify-between transition">
                    <div class="bg-slate-900 px-5 py-3 flex items-center justify-between text-white">
                        <span class="text-xs font-bold uppercase tracking-wider text-indigo-300">Nomor Urut</span>
                        <span class="px-3 py-1 rounded-xl bg-emerald-400 text-slate-950 font-black text-lg">{{ $cand->formatted_number }}</span>
                    </div>

                    <div class="p-5 text-center space-y-3 flex-1">
                        @if($cand->photo_url)
                            <img src="{{ $cand->photo_url }}" alt="{{ $cand->display_name }}"
                                 class="w-36 h-40 mx-auto rounded-2xl object-cover border-2 border-indigo-200 dark:border-indigo-800 shadow-sm">
                        @else
                            <div class="w-28 h-28 mx-auto rounded-3xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-300 font-black text-3xl flex items-center justify-center">
                                {{ $cand->formatted_number }}
                            </div>
                        @endif

                        <div>
                            <h4 class="text-lg font-black text-slate-900 dark:text-white">{{ $cand->primary_name }}</h4>
                            @if($cand->primary_class)
                                <div class="text-xs font-bold text-indigo-600 dark:text-indigo-400">{{ $cand->primary_class }}</div>
                            @endif
                            @if($cand->secondary_name)
                                <div class="text-sm font-extrabold text-slate-700 dark:text-slate-200 mt-1">&amp; {{ $cand->secondary_name }}</div>
                                @if($cand->secondary_class)
                                    <div class="text-[11px] text-teal-600 dark:text-teal-400 font-bold">{{ $cand->secondary_class }}</div>
                                @endif
                            @endif
                        </div>

                        @if($cand->tagline)
                            <p class="text-xs italic text-slate-500 dark:text-slate-400">“{{ $cand->tagline }}”</p>
                        @endif
                    </div>

                    <div class="p-4 bg-slate-50 dark:bg-slate-800/60 border-t border-slate-100 dark:border-slate-800">
                        <button type="button"
                                @click="openConfirm({ id: {{ $cand->id }}, number: '{{ $cand->formatted_number }}', name: @js($cand->display_name) })"
                                class="w-full py-3.5 rounded-2xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white font-black text-sm shadow-lg shadow-emerald-600/25 cursor-pointer transition active:scale-95">
                            🗳️ PILIH NO. {{ $cand->formatted_number }}
                        </button>
                    </div>
                </div>
                @endforeach
            </div>
        </div>

        <!-- ======================================================= -->
        <!-- STEP 3: KONFIRMASI SUARA SAH & AUTO-RESET (4 DETIK)      -->
        <!-- ======================================================= -->
        <div x-show="step === 'receipt'" x-cloak
             class="bg-gradient-to-br from-emerald-600 via-teal-600 to-emerald-700 rounded-3xl p-8 sm:p-12 text-center text-white shadow-2xl space-y-5">
            <div class="w-20 h-20 mx-auto rounded-full bg-white text-emerald-600 flex items-center justify-center text-4xl font-black shadow-xl">
                ✓
            </div>
            <div>
                <div class="text-xs font-black uppercase tracking-widest text-emerald-100">Suara Sah Diterima Kotak Suara</div>
                <h2 class="text-2xl sm:text-3xl font-black mt-1">Terima Kasih, <span x-text="receipt?.student_name"></span>!</h2>
                <p class="text-sm text-emerald-50 mt-1">Hak pilih Anda telah tercatat secara rahasia pada <span x-text="receipt?.voted_at"></span>.</p>
            </div>
            <div class="inline-block px-6 py-3 rounded-2xl bg-slate-950/35 border border-white/25 font-mono text-xl font-black tracking-widest"
                 x-text="receipt?.receipt_code"></div>
            <div class="text-xs text-emerald-100 font-semibold">
                Layar bilik suara akan reset otomatis untuk pemilih berikutnya dalam <span class="font-black text-white" x-text="resetCountdown"></span> detik...
            </div>
            <div>
                <button type="button" @click="resetBooth()"
                        class="px-5 py-2.5 rounded-xl bg-white text-emerald-800 font-black text-xs shadow-md cursor-pointer">
                    Lanjut Pemilih Berikutnya Sekarang →
                </button>
            </div>
        </div>

        <!-- MODAL KONFIRMASI COBLOS DI BILIK TPS -->
        <div x-show="confirmModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-xs">
            <div @click.away="confirmModalOpen = false"
                 class="w-full max-w-md bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 p-6 text-center space-y-4 shadow-2xl">
                <div class="text-4xl">🗳️</div>
                <div>
                    <div class="text-xs font-black uppercase text-emerald-600">Konfirmasi Pilihan Bilik TPS</div>
                    <h3 class="text-xl font-black text-slate-900 dark:text-white mt-1">No. Urut <span x-text="pendingCandidate?.number"></span></h3>
                    <p class="text-sm font-bold text-indigo-600 dark:text-indigo-400" x-text="pendingCandidate?.name"></p>
                </div>
                <div class="flex gap-2.5 pt-2">
                    <button type="button" @click="confirmModalOpen = false"
                            class="flex-1 py-3 rounded-xl bg-slate-100 dark:bg-slate-800 font-bold text-xs cursor-pointer">
                        Batal
                    </button>
                    <button type="button" @click="submitBoothVote()" :disabled="submittingVote"
                            class="flex-1 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-black text-xs cursor-pointer">
                        <span x-show="!submittingVote">✓ SAHKAN PILIHAN</span>
                        <span x-show="submittingVote">Menyimpan...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>

<script>
    function votingBooth(config) {
        return {
            step: 'lookup',
            identifier: '',
            loading: false,
            submittingVote: false,
            errorMessage: '',
            deniedStudent: null,
            verifiedStudent: null,
            castMethod: 'booth_nisn',
            confirmModalOpen: false,
            pendingCandidate: null,
            receipt: null,
            resetCountdown: 4,
            resetTimer: null,
            participationsCount: config.initialParticipations,
            dptCount: config.dptCount,
            turnoutPct: config.turnoutPct,

            async lookupStudent() {
                if (!this.identifier.trim()) return;
                this.loading = true;
                this.errorMessage = '';
                this.deniedStudent = null;

                try {
                    const res = await fetch(config.lookupUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': config.csrfToken
                        },
                        body: JSON.stringify({ identifier: this.identifier.trim() })
                    });

                    const data = await res.json();
                    if (!res.ok || !data.ok) {
                        this.errorMessage = data.message || 'Gagal memverifikasi pemilih.';
                        this.deniedStudent = data.student || null;
                        this.identifier = '';
                        this.$nextTick(() => this.$refs.identifierInput?.focus());
                        return;
                    }

                    this.verifiedStudent = data.student;
                    this.castMethod = data.cast_method || 'booth_nisn';
                    this.step = 'ballot';
                } catch (e) {
                    this.errorMessage = 'Terjadi kesalahan jaringan saat memeriksa data DPT.';
                } finally {
                    this.loading = false;
                }
            },

            openConfirm(candidate) {
                this.pendingCandidate = candidate;
                this.confirmModalOpen = true;
            },

            async submitBoothVote() {
                if (!this.verifiedStudent || !this.pendingCandidate) return;
                this.submittingVote = true;

                try {
                    const res = await fetch(config.voteUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': config.csrfToken
                        },
                        body: JSON.stringify({
                            voter_type: this.verifiedStudent.voter_type || 'student',
                            student_id: this.verifiedStudent.id,
                            candidate_id: this.pendingCandidate.id,
                            cast_method: this.castMethod
                        })
                    });

                    const data = await res.json();
                    this.confirmModalOpen = false;

                    if (!res.ok || !data.ok) {
                        this.errorMessage = data.message || 'Gagal mencatat suara.';
                        this.step = 'lookup';
                        return;
                    }

                    this.receipt = data;
                    if (data.analytics) {
                        this.participationsCount = data.analytics.participations_count;
                        this.dptCount = data.analytics.dpt_count;
                        this.turnoutPct = data.analytics.turnout_pct;
                    }
                    this.step = 'receipt';
                    this.startResetCountdown();
                } catch (e) {
                    this.errorMessage = 'Gagal mengirim suara ke server.';
                    this.confirmModalOpen = false;
                } finally {
                    this.submittingVote = false;
                }
            },

            startResetCountdown() {
                if (this.resetTimer) clearInterval(this.resetTimer);
                this.resetCountdown = 4;
                this.resetTimer = setInterval(() => {
                    this.resetCountdown--;
                    if (this.resetCountdown <= 0) {
                        this.resetBooth();
                    }
                }, 1000);
            },

            resetBooth() {
                if (this.resetTimer) {
                    clearInterval(this.resetTimer);
                    this.resetTimer = null;
                }
                this.step = 'lookup';
                this.identifier = '';
                this.errorMessage = '';
                this.deniedStudent = null;
                this.verifiedStudent = null;
                this.pendingCandidate = null;
                this.receipt = null;
                this.confirmModalOpen = false;
                this.$nextTick(() => this.$refs.identifierInput?.focus());
            }
        };
    }
</script>
@endsection
