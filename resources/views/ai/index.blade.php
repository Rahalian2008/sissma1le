@extends('layouts.app')

@section('title', 'SIS-SMA1LE AI Executive Analytics - Ketatausahaan')

@section('content')
<div class="space-y-6">
    @include('tu.partials.nav')

    @if(session('error'))
        <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-xs font-semibold flex items-center gap-2.5">
            <span>⚠️</span>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white flex items-center gap-2.5">
                <span class="p-2 rounded-xl bg-gradient-to-tr from-indigo-600 to-purple-600 text-white shadow-sm shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                </span>
                <span>SIS-SMA1LE AI Executive Analytics</span>
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                Asisten kecerdasan buatan eksekutif ketatausahaan berbasis data aktual real-time dari 10 pilar operasional sekolah.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('adm_tu.index') }}" class="inline-flex items-center px-3.5 py-2 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-semibold text-xs rounded-xl border border-slate-200 dark:border-slate-700 transition">
                ← Kembali ke Pusat TU
            </a>
            <button type="button" onclick="document.getElementById('modal-ai-settings').classList.remove('hidden')" class="inline-flex items-center px-3.5 py-2 bg-indigo-50 dark:bg-indigo-950/60 hover:bg-indigo-100 dark:hover:bg-indigo-900/60 text-indigo-700 dark:text-indigo-300 font-semibold text-xs rounded-xl border border-indigo-200 dark:border-indigo-800 transition cursor-pointer">
                <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path></svg>
                Pengaturan Provider AI
            </button>
        </div>
    </div>

    <!-- Active Engine Status Banner -->
    <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-purple-950 rounded-3xl p-5 sm:p-8 text-white shadow-md relative overflow-hidden border border-indigo-700/50">
        <div class="relative z-10 max-w-3xl space-y-3">
            <div class="flex flex-wrap items-center gap-2">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 backdrop-blur-md text-xs font-semibold text-indigo-200 border border-white/15">
                    <span class="w-2.5 h-2.5 rounded-full {{ !empty($setting->getEffectiveApiKey()) ? 'bg-emerald-400' : 'bg-amber-400' }} animate-pulse"></span>
                    <span>Engine: {{ strtoupper($setting->provider) }} ({{ $setting->model ?: 'gemini-3.5-flash-lite' }})</span>
                </div>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $setting->is_active && !empty($setting->getEffectiveApiKey()) ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' : 'bg-amber-500/20 text-amber-300 border border-amber-500/30' }}">
                    {{ $setting->is_active && !empty($setting->getEffectiveApiKey()) ? '● Mode Hybrid Online + Heuristik Aktif' : '○ Mode Heuristik Lokal Cepat Siap Pakai' }}
                </span>
            </div>
            <h2 class="text-lg sm:text-2xl font-black tracking-tight">Kajian Analitik Eksekutif Ketatausahaan &amp; Sekolah</h2>
            <p class="text-xs sm:text-sm text-indigo-100/90 leading-relaxed">
                Sistem menarik data aktual terverifikasi (Buku Induk, Kehadiran, PTK/KP/KGB, Keuangan BOSP/Pajak, Persuratan/SPPD, Sarpras KIB-KIR, Gudang BHP, Arsip Digital, Buku Tamu &amp; Pengaduan, hingga Supervisi 6 Bidang &amp; Tadarus), menghitung <strong>Indeks Kesiapan Operasional (0-100)</strong>, serta menyusun ringkasan manajerial siap cetak &amp; arsip.
            </p>
        </div>
    </div>

    <!-- Generator Module Picker -->
    <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 sm:p-7 shadow-sm border border-slate-200 dark:border-slate-800 space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <h2 class="text-sm font-bold text-slate-900 dark:text-white flex items-center gap-2">
                <svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"></path></svg>
                Pilih Domain Analisis Eksekutif (10 Modul Terpadu)
            </h2>
            <span class="text-[11px] text-slate-500 dark:text-slate-400">Otomatis dilengkapi cadangan heuristik deterministik anti-gagal</span>
        </div>

        <form id="form-ai-generate" action="{{ route('ai.generate') }}" method="POST" class="space-y-5 text-xs">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-3.5">
                <label class="relative flex flex-col p-4 border-2 border-slate-200 dark:border-slate-700 rounded-2xl cursor-pointer hover:border-indigo-500 transition has-checked:border-indigo-600 has-checked:bg-indigo-50/70 dark:has-checked:bg-indigo-950/40">
                    <input type="radio" name="module" value="executive_headmaster" checked class="sr-only">
                    <span class="text-xl mb-1.5">👑</span>
                    <span class="font-bold text-slate-900 dark:text-white text-sm">Eksekutif Kepsek &amp; TU</span>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 leading-snug">Sintesis lintas seluruh bidang sekolah &amp; tata usaha untuk rakor pimpinan.</p>
                </label>

                <label class="relative flex flex-col p-4 border-2 border-slate-200 dark:border-slate-700 rounded-2xl cursor-pointer hover:border-indigo-500 transition has-checked:border-indigo-600 has-checked:bg-indigo-50/70 dark:has-checked:bg-indigo-950/40">
                    <input type="radio" name="module" value="kepegawaian" class="sr-only">
                    <span class="text-xl mb-1.5">👔</span>
                    <span class="font-bold text-slate-900 dark:text-white text-sm">Kepegawaian &amp; KP/KGB</span>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 leading-snug">Rasio guru/tendik, sertifikasi, jatuh tempo KP/KGB, PPPK &amp; cuti.</p>
                </label>

                <label class="relative flex flex-col p-4 border-2 border-slate-200 dark:border-slate-700 rounded-2xl cursor-pointer hover:border-indigo-500 transition has-checked:border-indigo-600 has-checked:bg-indigo-50/70 dark:has-checked:bg-indigo-950/40">
                    <input type="radio" name="module" value="keuangan" class="sr-only">
                    <span class="text-xl mb-1.5">💰</span>
                    <span class="font-bold text-slate-900 dark:text-white text-sm">Keuangan BOSP &amp; Pajak</span>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 leading-snug">Serapan pagu RKA, saldo kas BKU, validasi bukti &amp; pajak NTPN.</p>
                </label>

                <label class="relative flex flex-col p-4 border-2 border-slate-200 dark:border-slate-700 rounded-2xl cursor-pointer hover:border-indigo-500 transition has-checked:border-indigo-600 has-checked:bg-indigo-50/70 dark:has-checked:bg-indigo-950/40">
                    <input type="radio" name="module" value="persuratan" class="sr-only">
                    <span class="text-xl mb-1.5">✉️</span>
                    <span class="font-bold text-slate-900 dark:text-white text-sm">Persuratan &amp; Disposisi</span>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 leading-snug">Surat masuk/keluar, antrean &amp; tunggakan disposisi, SPPD &amp; notulen.</p>
                </label>

                <label class="relative flex flex-col p-4 border-2 border-slate-200 dark:border-slate-700 rounded-2xl cursor-pointer hover:border-indigo-500 transition has-checked:border-indigo-600 has-checked:bg-indigo-50/70 dark:has-checked:bg-indigo-950/40">
                    <input type="radio" name="module" value="sarpras" class="sr-only">
                    <span class="text-xl mb-1.5">🏢</span>
                    <span class="font-bold text-slate-900 dark:text-white text-sm">Sarpras &amp; KIB-KIR</span>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 leading-snug">Nilai aset BMD, rasio baik/rusak, pemeliharaan &amp; sebaran KIR ruang.</p>
                </label>

                <label class="relative flex flex-col p-4 border-2 border-slate-200 dark:border-slate-700 rounded-2xl cursor-pointer hover:border-indigo-500 transition has-checked:border-indigo-600 has-checked:bg-indigo-50/70 dark:has-checked:bg-indigo-950/40">
                    <input type="radio" name="module" value="gudang" class="sr-only">
                    <span class="text-xl mb-1.5">📦</span>
                    <span class="font-bold text-slate-900 dark:text-white text-sm">Gudang BHP &amp; Peminjaman</span>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 leading-snug">Deteksi item ATK/BHP stok kritis, peminjaman aktif &amp; stock opname.</p>
                </label>

                <label class="relative flex flex-col p-4 border-2 border-slate-200 dark:border-slate-700 rounded-2xl cursor-pointer hover:border-indigo-500 transition has-checked:border-indigo-600 has-checked:bg-indigo-50/70 dark:has-checked:bg-indigo-950/40">
                    <input type="radio" name="module" value="arsip" class="sr-only">
                    <span class="text-xl mb-1.5">🗂️</span>
                    <span class="font-bold text-slate-900 dark:text-white text-sm">Kearsipan &amp; Retensi</span>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 leading-snug">Arsip aktif/inaktif, kelengkapan PDF &amp; jadwal retensi kedaluwarsa.</p>
                </label>

                <label class="relative flex flex-col p-4 border-2 border-slate-200 dark:border-slate-700 rounded-2xl cursor-pointer hover:border-indigo-500 transition has-checked:border-indigo-600 has-checked:bg-indigo-50/70 dark:has-checked:bg-indigo-950/40">
                    <input type="radio" name="module" value="kesiswaan" class="sr-only">
                    <span class="text-xl mb-1.5">🎓</span>
                    <span class="font-bold text-slate-900 dark:text-white text-sm">Kesiswaan &amp; Kehadiran</span>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 leading-snug">Presensi hari ini, prestasi, pelanggaran, beasiswa &amp; izin gerbang.</p>
                </label>

                <label class="relative flex flex-col p-4 border-2 border-slate-200 dark:border-slate-700 rounded-2xl cursor-pointer hover:border-indigo-500 transition has-checked:border-indigo-600 has-checked:bg-indigo-50/70 dark:has-checked:bg-indigo-950/40">
                    <input type="radio" name="module" value="tamu" class="sr-only">
                    <span class="text-xl mb-1.5">🤝</span>
                    <span class="font-bold text-slate-900 dark:text-white text-sm">Buku Tamu &amp; Pengaduan</span>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 leading-snug">Tamu selfie resepsionis, check-out gerbang &amp; kanal aspirasi publik.</p>
                </label>

                <label class="relative flex flex-col p-4 border-2 border-slate-200 dark:border-slate-700 rounded-2xl cursor-pointer hover:border-indigo-500 transition has-checked:border-indigo-600 has-checked:bg-indigo-50/70 dark:has-checked:bg-indigo-950/40">
                    <input type="radio" name="module" value="akademik_layanan" class="sr-only">
                    <span class="text-xl mb-1.5">📊</span>
                    <span class="font-bold text-slate-900 dark:text-white text-sm">Supervisi, CBT &amp; Religi</span>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 leading-snug">Supervisi 6 bidang, CBT, pustaka literasi, tadarus &amp; tahfidz.</p>
                </label>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 pt-4 border-t border-slate-100 dark:border-slate-800 items-end">
                <div class="lg:col-span-4 space-y-1.5">
                    <label for="ai-period-input" class="block font-semibold text-slate-700 dark:text-slate-300">Periode Laporan Data</label>
                    <input id="ai-period-input" type="text" name="period" value="Tahun Ajaran {{ date('Y') }}/{{ date('Y') + 1 }}" class="w-full px-3.5 py-2.5 border border-slate-300 dark:border-slate-700 rounded-xl bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white">
                </div>

                <div class="lg:col-span-5 space-y-1.5">
                    <label for="ai-focus-input" class="block font-semibold text-slate-700 dark:text-slate-300">Fokus / Pertanyaan Khusus Pimpinan (Opsional)</label>
                    <input id="ai-focus-input" type="text" name="focus_prompt" placeholder="Misal: Prioritaskan evaluasi serapan BOSP, disposisi terlambat & stok ATK" class="w-full px-3.5 py-2.5 border border-slate-300 dark:border-slate-700 rounded-xl bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white">
                </div>

                <div class="lg:col-span-3">
                    <button type="submit" id="btn-submit-ai-generate" class="w-full px-5 py-2.5 bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-500 hover:to-purple-500 text-white font-bold rounded-xl shadow-sm transition cursor-pointer flex items-center justify-center gap-2">
                        <svg id="ai-submit-icon" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                        <span id="ai-submit-label">Jalankan Analisis Cerdas</span>
                    </button>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-1.5 text-[11px] text-slate-500 dark:text-slate-400">
                <span class="font-semibold mr-1">Fokus Cepat:</span>
                <button type="button" onclick="document.getElementById('ai-focus-input').value='Prioritas tindak lanjut disposisi surat masuk, pengaduan publik, dan efisiensi layanan harian TU'" class="px-2.5 py-1 rounded-full bg-slate-100 dark:bg-slate-800 hover:bg-indigo-100 dark:hover:bg-indigo-900/50 text-slate-700 dark:text-slate-300 transition cursor-pointer">Disposisi &amp; Layanan</button>
                <button type="button" onclick="document.getElementById('ai-focus-input').value='Evaluasi serapan anggaran BOSP, saldo kas berjalan, kepatuhan pajak NTPN, dan stok BHP minimum'" class="px-2.5 py-1 rounded-full bg-slate-100 dark:bg-slate-800 hover:bg-indigo-100 dark:hover:bg-indigo-900/50 text-slate-700 dark:text-slate-300 transition cursor-pointer">Audit BOSP &amp; Stok</button>
                <button type="button" onclick="document.getElementById('ai-focus-input').value='Kesiapan berkas KP/KGB pegawai, kontrak PPPK, serta pemeliharaan aset sarpras rusak'" class="px-2.5 py-1 rounded-full bg-slate-100 dark:bg-slate-800 hover:bg-indigo-100 dark:hover:bg-indigo-900/50 text-slate-700 dark:text-slate-300 transition cursor-pointer">PTK KP/KGB &amp; Sarpras</button>
            </div>
        </form>
    </div>

    <!-- History of AI Reports -->
    <div class="bg-white dark:bg-slate-900 rounded-3xl shadow-sm border border-slate-200 dark:border-slate-800 overflow-hidden">
        <div class="p-5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between gap-2">
            <h2 class="text-sm font-bold text-slate-900 dark:text-white">Riwayat Dokumen Kajian AI Eksekutif</h2>
            <span class="text-[11px] text-slate-400">{{ $reports->total() }} tersimpan</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700 dark:text-slate-300">
                <thead class="bg-slate-50 dark:bg-slate-800/70 text-slate-500 dark:text-slate-400 uppercase tracking-wider font-semibold border-b border-slate-200 dark:border-slate-800">
                    <tr>
                        <th class="px-5 py-3.5">ID &amp; Tanggal</th>
                        <th class="px-5 py-3.5">Modul &amp; Mesin AI</th>
                        <th class="px-5 py-3.5">Skor &amp; Periode</th>
                        <th class="px-5 py-3.5">Ringkasan Eksekutif</th>
                        <th class="px-5 py-3.5">Pembuat</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse ($reports as $rep)
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="font-mono font-bold text-indigo-700 dark:text-indigo-400">#AI-{{ str_pad((string) $rep->id, 4, '0', STR_PAD_LEFT) }}</span>
                                <div class="text-[11px] text-slate-400">{{ $rep->created_at?->format('d M Y H:i') }}</div>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-indigo-100 dark:bg-indigo-950/70 text-indigo-800 dark:text-indigo-300">
                                    {{ $rep->module_label }}
                                </span>
                                <div class="text-[10px] text-slate-400 mt-1 flex items-center gap-1.5">
                                    <span>{{ $rep->engine_used ?? 'Grounded Analytics' }}</span>
                                    @if(!empty($rep->latency_ms))
                                        <span>• {{ number_format($rep->latency_ms / 1000, 1) }}s</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                @if(!is_null($rep->health_score))
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-black mb-1 {{ $rep->health_score >= 80 ? 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300' : 'bg-amber-100 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300' }}">
                                        Skor {{ $rep->health_score }}/100
                                    </span>
                                @endif
                                <div class="font-semibold text-slate-800 dark:text-slate-200">{{ $rep->period }}</div>
                            </td>
                            <td class="px-5 py-3.5 max-w-sm">
                                <p class="text-slate-600 dark:text-slate-300 line-clamp-2 leading-relaxed">{{ $rep->executive_summary }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-slate-600 dark:text-slate-400 whitespace-nowrap">
                                {{ $rep->creator?->name ?? 'Sistem AI' }}
                            </td>
                            <td class="px-5 py-3.5 text-right space-x-1.5 whitespace-nowrap">
                                <a href="{{ route('ai.show', $rep) }}" class="inline-flex items-center px-2.5 py-1.5 bg-blue-50 dark:bg-blue-950/50 hover:bg-blue-100 text-blue-700 dark:text-blue-300 font-bold rounded-lg transition border border-blue-200 dark:border-blue-800">
                                    Buka Kajian
                                </a>
                                <a href="{{ route('ai.print', $rep) }}" target="_blank" class="inline-flex items-center px-2.5 py-1.5 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-slate-700 dark:text-slate-200 font-bold rounded-lg transition border border-slate-200 dark:border-slate-700">
                                    Cetak
                                </a>
                                <form action="{{ route('ai.destroy', $rep) }}" method="POST" onsubmit="return confirm('Hapus dokumen kajian AI ini?');" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex items-center px-2 py-1.5 bg-rose-50 dark:bg-rose-950/50 hover:bg-rose-100 text-rose-700 dark:text-rose-300 font-bold rounded-lg transition border border-rose-200 dark:border-rose-800 cursor-pointer" title="Hapus Laporan">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-slate-400">
                                Belum ada riwayat dokumen kajian AI. Pilih modul di atas untuk menjalankan analisis pertama.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($reports->hasPages())
            <div class="p-4 border-t border-slate-200 dark:border-slate-800">
                {{ $reports->links() }}
            </div>
        @endif
    </div>
</div>

<!-- Modal Pengaturan Provider AI -->
<div id="modal-ai-settings" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center z-50 p-4 overflow-y-auto">
    <div class="bg-white dark:bg-slate-900 rounded-3xl p-6 sm:p-8 max-w-xl w-full shadow-2xl border border-slate-200 dark:border-slate-800 my-8">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800 mb-4">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-blue-600 to-indigo-600 text-white flex items-center justify-center shadow-xs">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                </div>
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">Pengaturan Mesin AI Ketatausahaan</h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Konfigurasi Google Gemini, OpenAI, Custom Endpoint, atau mode lokal cepat.</p>
                </div>
            </div>
            <button type="button" onclick="document.getElementById('modal-ai-settings').classList.add('hidden')" class="w-8 h-8 rounded-full bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-slate-500 flex items-center justify-center transition cursor-pointer">
                ✕
            </button>
        </div>

        <form action="{{ route('ai.settings.update') }}" method="POST" class="space-y-4 text-xs">
            @csrf
            @method('PUT')

            <div>
                <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">AI Provider Engine <span class="text-rose-500">*</span></label>
                <select name="provider" id="ai-provider-select" onchange="toggleAiProviderFields(this.value)" required class="w-full px-3.5 py-2.5 border border-slate-300 dark:border-slate-700 rounded-xl font-bold bg-white dark:bg-slate-800 text-slate-800 dark:text-white focus:ring-2 focus:ring-blue-500">
                    <option value="gemini" {{ $setting->provider === 'gemini' ? 'selected' : '' }}>Google Gemini (Rekomendasi - Online &amp; Akurat)</option>
                    <option value="openai" {{ $setting->provider === 'openai' ? 'selected' : '' }}>OpenAI (GPT-4o / GPT-4o-mini)</option>
                    <option value="local_heuristic" {{ $setting->provider === 'local_heuristic' ? 'selected' : '' }}>SIS-SMA1LE Grounded Heuristic (Offline Instan)</option>
                    <option value="custom" {{ $setting->provider === 'custom' ? 'selected' : '' }}>Custom Self-Hosted LLM (Ollama / LocalAI)</option>
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Model Name <span class="text-rose-500">*</span></label>
                    <input type="text" name="model" id="ai-model-input" value="{{ $setting->model ?: 'gemini-3.5-flash-lite' }}" required class="w-full px-3 py-2 border border-slate-300 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-slate-900 dark:text-white font-mono text-xs focus:ring-2 focus:ring-blue-500">
                    <div class="flex flex-wrap gap-1.5 mt-1.5">
                        <button type="button" onclick="document.getElementById('ai-model-input').value='gemini-flash-lite-latest'" class="px-2 py-0.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 rounded text-[10px] font-semibold border border-emerald-200 cursor-pointer">Flash Lite (Tercepat)</button>
                        <button type="button" onclick="document.getElementById('ai-model-input').value='gemini-3.5-flash-lite'" class="px-2 py-0.5 bg-blue-50 hover:bg-blue-100 text-blue-700 rounded text-[10px] font-semibold border border-blue-200 cursor-pointer">3.5 Flash Lite</button>
                        <button type="button" onclick="document.getElementById('ai-model-input').value='gemini-3.5-flash'" class="px-2 py-0.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 rounded text-[10px] font-semibold border border-indigo-200 cursor-pointer">3.5 Flash</button>
                    </div>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Temperature <span class="text-rose-500">*</span></label>
                    <input type="number" step="0.1" name="temperature" value="{{ $setting->temperature }}" min="0" max="2" required class="w-full px-3 py-2 border border-slate-300 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs focus:ring-2 focus:ring-blue-500">
                    <p class="text-[10px] text-slate-400 mt-1">Nilai 0.3 - 0.5 menjaga konsistensi angka faktual.</p>
                </div>
            </div>

            <div>
                <div class="flex items-center justify-between mb-1">
                    <label class="font-semibold text-slate-700 dark:text-slate-300">API Key Provider</label>
                    <a href="https://aistudio.google.com/app/apikey" target="_blank" class="text-[11px] font-semibold text-blue-600 dark:text-blue-400 hover:underline inline-flex items-center gap-1">
                        Dapatkan Gemini API Key ↗
                    </a>
                </div>
                <div class="relative">
                    <input type="password" id="ai-api-key" name="api_key" value="{{ $setting->api_key }}" placeholder="Kosongkan untuk menggunakan GEMINI_API_KEY bawaan server" class="w-full pl-3 pr-10 py-2 border border-slate-300 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-slate-900 dark:text-white font-mono text-xs focus:ring-2 focus:ring-blue-500">
                    <button type="button" onclick="toggleApiKeyVisibility()" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 text-xs cursor-pointer">
                        👁
                    </button>
                </div>
                @if(!empty($setting->getEffectiveApiKey()))
                    <p class="text-[10px] text-emerald-600 dark:text-emerald-400 mt-1 font-medium">✓ API Key aktif terdeteksi di sistem dan siap digunakan.</p>
                @else
                    <p class="text-[10px] text-slate-500 mt-1">Jika kosong, sistem memakai mesin analitik heuristik lokal super cepat.</p>
                @endif
            </div>

            <!-- Uji Koneksi Live Button -->
            <div class="p-3 bg-blue-50/70 dark:bg-blue-950/30 border border-blue-200/80 dark:border-blue-800 rounded-2xl space-y-2">
                <div class="flex items-center justify-between">
                    <div class="font-bold text-blue-900 dark:text-blue-300 text-xs flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-blue-600"></span>
                        <span>Uji Konektivitas Online</span>
                    </div>
                    <button type="button" id="btn-test-connection" onclick="testGeminiOnlineConnection()" class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-[11px] font-bold shadow-2xs transition flex items-center gap-1.5 cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                        <span>Uji Koneksi Online</span>
                    </button>
                </div>
                <div id="test-connection-result" class="hidden text-[11px] p-2.5 rounded-xl"></div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">Max Output Tokens <span class="text-rose-500">*</span></label>
                    <input type="number" name="max_tokens" value="{{ $setting->max_tokens }}" min="256" max="8192" required class="w-full px-3 py-2 border border-slate-300 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">API Endpoint Khusus (Opsional)</label>
                    <input type="text" name="api_endpoint" value="{{ $setting->api_endpoint }}" placeholder="Default: Endpoint resmi provider" class="w-full px-3 py-2 border border-slate-300 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-slate-900 dark:text-white font-mono text-xs">
                </div>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1">System Instruction</label>
                <textarea name="system_prompt" rows="2" class="w-full px-3 py-2 border border-slate-300 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-xs">{{ $setting->system_prompt }}</textarea>
            </div>

            <div class="pt-2">
                <label class="inline-flex items-center gap-2 cursor-pointer font-bold text-slate-800 dark:text-slate-200">
                    <input type="checkbox" name="is_active" value="1" {{ $setting->is_active ? 'checked' : '' }} class="w-4 h-4 text-blue-600 rounded">
                    <span>Aktifkan Mesin AI Eksternal (dengan Fallback Lokal Otomatis)</span>
                </label>
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                <button type="button" onclick="document.getElementById('modal-ai-settings').classList.add('hidden')" class="px-4 py-2 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-slate-700 dark:text-slate-200 rounded-xl font-semibold cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-bold cursor-pointer shadow-xs">Simpan Konfigurasi</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
const aiForm = document.getElementById('form-ai-generate');
if (aiForm) {
    aiForm.addEventListener('submit', function () {
        const btn = document.getElementById('btn-submit-ai-generate');
        const label = document.getElementById('ai-submit-label');
        const icon = document.getElementById('ai-submit-icon');
        if (btn) {
            btn.disabled = true;
            btn.classList.add('opacity-75', 'cursor-wait');
        }
        if (label) {
            label.textContent = 'Menyusun Kajian AI...';
        }
        if (icon) {
            icon.classList.add('animate-spin');
        }
    });
}

function toggleApiKeyVisibility() {
    const input = document.getElementById('ai-api-key');
    input.type = input.type === 'password' ? 'text' : 'password';
}

function toggleAiProviderFields(provider) {
    const modelInput = document.getElementById('ai-model-input');
    if (provider === 'gemini' && (!modelInput.value || modelInput.value.includes('gpt') || modelInput.value.includes('heuristic'))) {
        modelInput.value = 'gemini-3.5-flash-lite';
    } else if (provider === 'openai' && (!modelInput.value || modelInput.value.includes('gemini'))) {
        modelInput.value = 'gpt-4o-mini';
    }
}

function testGeminiOnlineConnection() {
    const btn = document.getElementById('btn-test-connection');
    const resultBox = document.getElementById('test-connection-result');
    const apiKey = document.getElementById('ai-api-key').value;
    const model = document.getElementById('ai-model-input').value;

    btn.disabled = true;
    btn.innerHTML = '<span>Menguji Koneksi...</span>';

    resultBox.classList.remove('hidden', 'bg-emerald-50', 'text-emerald-800', 'border-emerald-200', 'bg-rose-50', 'text-rose-800', 'border-rose-200');
    resultBox.classList.add('bg-slate-100', 'text-slate-600', 'border', 'border-slate-200');
    resultBox.innerHTML = 'Menghubungi endpoint resmi Google Gemini...';

    fetch('{{ route('ai.test-connection') }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
        body: JSON.stringify({ api_key: apiKey, model: model })
    })
    .then(res => res.json())
    .then(data => {
        btn.disabled = false;
        btn.innerHTML = '<span>Uji Koneksi Ulang</span>';
        resultBox.classList.remove('bg-slate-100', 'text-slate-600', 'border-slate-200');

        if (data.success) {
            resultBox.classList.add('bg-emerald-50', 'text-emerald-800', 'border', 'border-emerald-200');
            resultBox.innerHTML = `<strong>✓ Online Berhasil:</strong> ${data.message}`;
        } else {
            resultBox.classList.add('bg-rose-50', 'text-rose-800', 'border', 'border-rose-200');
            resultBox.innerHTML = `<strong>✕ Koneksi Gagal:</strong> ${data.message}`;
        }
    })
    .catch(err => {
        btn.disabled = false;
        btn.innerHTML = '<span>Uji Koneksi Ulang</span>';
        resultBox.classList.remove('bg-slate-100', 'text-slate-600', 'border-slate-200');
        resultBox.classList.add('bg-rose-50', 'text-rose-800', 'border', 'border-rose-200');
        resultBox.innerHTML = `<strong>✕ Error:</strong> Gagal terhubung ke server (${err.message})`;
    });
}
</script>
@endpush
@endsection
