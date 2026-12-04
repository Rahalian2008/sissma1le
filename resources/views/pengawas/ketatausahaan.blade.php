@extends('layouts.app')

@section('title', 'Monitoring Administrasi Ketatausahaan - Pengawas Pembina')

@section('content')
<div class="w-full max-w-7xl mx-auto space-y-6 pb-12">
    @include('pengawas.partials.header', [
        'pageTitle' => 'Monitoring Administrasi Ketatausahaan (TU)',
        'pageSubtitle' => 'Pengawasan eksekutif tata kelola kepegawaian (PTK), administrasi persuratan & buku tamu, aset sarana prasarana & gudang, serta realisasi anggaran keuangan sekolah.',
    ])

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- 1. Kepegawaian PTK -->
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
            <h2 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">👩‍🏫 Bidang Kepegawaian (Guru &amp; Staf TU)</h2>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                    <div class="text-slate-400 font-bold uppercase text-[10.5px]">Guru Aktif</div>
                    <div class="text-xl font-black text-slate-900 dark:text-white mt-0.5">{{ number_format($hrStats['teachers_active']) }}</div>
                </div>
                <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                    <div class="text-slate-400 font-bold uppercase text-[10.5px]">Tendik / Staf TU</div>
                    <div class="text-xl font-black text-slate-900 dark:text-white mt-0.5">{{ number_format($hrStats['tendik_active']) }}</div>
                </div>
                <div class="p-3 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800">
                    <div class="text-emerald-700 dark:text-emerald-300 font-bold uppercase text-[10.5px]">Tersertifikasi</div>
                    <div class="text-xl font-black text-emerald-800 dark:text-emerald-200 mt-0.5">{{ number_format($hrStats['certified_count']) }}</div>
                </div>
            </div>
            <div class="space-y-1.5 text-xs">
                <div class="text-[11px] font-bold uppercase text-slate-400">Komposisi Status Kepegawaian</div>
                <div class="flex flex-wrap gap-2">
                    @forelse($employmentBreakdown as $label => $cnt)
                        <span class="px-2.5 py-1 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-bold">
                            {{ $label }}: {{ number_format($cnt) }}
                        </span>
                    @empty
                        <span class="text-slate-400">Data master kepegawaian belum tersedia.</span>
                    @endforelse
                </div>
                <div class="text-[11px] text-slate-500 pt-1">
                    Pengajuan Cuti Pegawai: <strong>{{ $hrStats['leaves_pending'] }} menunggu</strong> • <strong>{{ $hrStats['leaves_approved'] }} disetujui</strong>
                </div>
            </div>
        </div>

        <!-- 2. Persuratan & Tamu -->
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
            <h2 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">✉️ Bidang Persuratan, Disposisi &amp; Buku Tamu</h2>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                    <div class="text-slate-400 font-bold uppercase text-[10.5px]">Surat Masuk</div>
                    <div class="text-xl font-black text-slate-900 dark:text-white mt-0.5">{{ number_format($mailStats['incoming_total']) }}</div>
                    <div class="text-[10px] text-slate-500">{{ $mailStats['incoming_month'] }} bulan ini</div>
                </div>
                <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                    <div class="text-slate-400 font-bold uppercase text-[10.5px]">Surat Keluar</div>
                    <div class="text-xl font-black text-slate-900 dark:text-white mt-0.5">{{ number_format($mailStats['outgoing_total']) }}</div>
                    <div class="text-[10px] text-slate-500">{{ $mailStats['outgoing_month'] }} bulan ini</div>
                </div>
                <div class="p-3 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800">
                    <div class="text-amber-700 dark:text-amber-300 font-bold uppercase text-[10.5px]">Disposisi Berjalan</div>
                    <div class="text-xl font-black text-amber-800 dark:text-amber-200 mt-0.5">{{ number_format($mailStats['dispositions_pending']) }}</div>
                </div>
            </div>
            <div class="grid grid-cols-3 gap-2 text-xs">
                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 text-center">
                    <div class="text-[10.5px] text-slate-400 font-bold">Notulen Rapat</div>
                    <div class="text-base font-black text-slate-900 dark:text-white">{{ number_format($mailStats['meeting_notes_total']) }}</div>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 text-center">
                    <div class="text-[10.5px] text-slate-400 font-bold">SPPD Tugas</div>
                    <div class="text-base font-black text-slate-900 dark:text-white">{{ number_format($mailStats['sppd_total']) }}</div>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 text-center">
                    <div class="text-[10.5px] text-slate-400 font-bold">Tamu (Bln / Hr)</div>
                    <div class="text-base font-black text-slate-900 dark:text-white">{{ number_format($mailStats['guests_month']) }} / {{ number_format($mailStats['guests_today']) }}</div>
                </div>
            </div>
        </div>

        <!-- 3. Sarana & Prasarana (Sarpras & Gudang) -->
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
            <h2 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">🏫 Bidang Sarana Prasarana &amp; Persediaan BHP</h2>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                    <div class="text-slate-400 font-bold uppercase text-[10.5px]">Total Aset KIB</div>
                    <div class="text-xl font-black text-slate-900 dark:text-white mt-0.5">{{ number_format($sarprasStats['assets_total']) }}</div>
                    <div class="text-[10px] text-emerald-600">{{ number_format($sarprasStats['assets_good']) }} kondisi baik</div>
                </div>
                <div class="p-3 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800">
                    <div class="text-rose-700 dark:text-rose-300 font-bold uppercase text-[10.5px]">Aset Rusak / Perlu Perbaikan</div>
                    <div class="text-xl font-black text-rose-800 dark:text-rose-200 mt-0.5">{{ number_format($sarprasStats['assets_damaged']) }}</div>
                </div>
                <div class="p-3 rounded-2xl bg-indigo-50 dark:bg-indigo-950/30 border border-indigo-200 dark:border-indigo-800">
                    <div class="text-indigo-700 dark:text-indigo-300 font-bold uppercase text-[10.5px]">Nilai Inventaris</div>
                    <div class="text-base font-black text-indigo-800 dark:text-indigo-200 mt-1">Rp {{ number_format($sarprasStats['assets_value'], 0, ',', '.') }}</div>
                </div>
            </div>
            <div class="grid grid-cols-3 gap-2 text-xs">
                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 text-center">
                    <div class="text-[10.5px] text-slate-400 font-bold">Jumlah Ruangan</div>
                    <div class="text-base font-black text-slate-900 dark:text-white">{{ number_format($sarprasStats['rooms_total']) }}</div>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 text-center">
                    <div class="text-[10.5px] text-slate-400 font-bold">Pemeliharaan</div>
                    <div class="text-base font-black text-slate-900 dark:text-white">{{ number_format($sarprasStats['maintenances_count']) }}</div>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 text-center">
                    <div class="text-[10.5px] text-slate-400 font-bold">Stok Gudang (Menipis)</div>
                    <div class="text-base font-black text-slate-900 dark:text-white">{{ number_format($sarprasStats['goods_total']) }} ({{ $sarprasStats['goods_low_stock'] }})</div>
                </div>
            </div>
        </div>

        <!-- 4. Keuangan & RKAS / BKU -->
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
            <h2 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">💰 Bidang Keuangan Sekolah (RKAS, BKU &amp; Pajak)</h2>
            <div class="grid grid-cols-2 gap-3 text-xs">
                <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                    <div class="text-slate-400 font-bold uppercase text-[10.5px]">Pagu Anggaran ({{ $financeStats['budgets_approved'] }}/{{ $financeStats['budgets_count'] }} disetujui)</div>
                    <div class="text-base font-black text-slate-900 dark:text-white mt-1">Rp {{ number_format($financeStats['budgets_total_allocation'], 0, ',', '.') }}</div>
                </div>
                <div class="p-3 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800">
                    <div class="text-emerald-700 dark:text-emerald-300 font-bold uppercase text-[10.5px]">Transaksi BKU Terverifikasi</div>
                    <div class="text-base font-black text-emerald-800 dark:text-emerald-200 mt-1">{{ number_format($financeStats['cash_verified_count']) }} / {{ number_format($financeStats['cash_transactions_count']) }}</div>
                </div>
                <div class="p-3 rounded-2xl bg-sky-50 dark:bg-sky-950/30 border border-sky-200 dark:border-sky-800">
                    <div class="text-sky-700 dark:text-sky-300 font-bold uppercase text-[10.5px]">Total Penerimaan (Debit)</div>
                    <div class="text-sm font-black text-sky-900 dark:text-sky-200 mt-1">Rp {{ number_format($financeStats['cash_debit_total'], 0, ',', '.') }}</div>
                </div>
                <div class="p-3 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800">
                    <div class="text-amber-700 dark:text-amber-300 font-bold uppercase text-[10.5px]">Total Pengeluaran (Kredit)</div>
                    <div class="text-sm font-black text-amber-900 dark:text-amber-200 mt-1">Rp {{ number_format($financeStats['cash_credit_total'], 0, ',', '.') }}</div>
                </div>
            </div>
            <div class="text-[11px] text-slate-500">
                Rekap Pajak BKU: <strong>{{ number_format($financeStats['tax_records_count']) }} transaksi pajak</strong> (Rp {{ number_format($financeStats['tax_total_amount'], 0, ',', '.') }})
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Surat Masuk Terbaru -->
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs space-y-3">
            <h2 class="text-sm font-extrabold text-slate-900 dark:text-white">📥 Surat Masuk Terbaru</h2>
            <div class="space-y-2 max-h-60 overflow-y-auto">
                @forelse($recentLetters as $ltr)
                    <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 text-xs flex items-center justify-between gap-2">
                        <div>
                            <div class="font-bold text-slate-900 dark:text-white">{{ $ltr->subject }}</div>
                            <div class="text-[11px] text-slate-500">{{ $ltr->sender }} • No: {{ $ltr->letter_number }}</div>
                        </div>
                        <span class="text-[10.5px] text-slate-400 shrink-0">{{ $ltr->received_date ? \Carbon\Carbon::parse($ltr->received_date)->format('d M Y') : '-' }}</span>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">Belum ada data surat masuk.</p>
                @endforelse
            </div>
        </div>

        <!-- Tamu Sekolah Terbaru -->
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs space-y-3">
            <h2 class="text-sm font-extrabold text-slate-900 dark:text-white">🛎️ Kunjungan Tamu Sekolah Terbaru</h2>
            <div class="space-y-2 max-h-60 overflow-y-auto">
                @forelse($recentGuests as $gst)
                    <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 text-xs flex items-center justify-between gap-2">
                        <div>
                            <div class="font-bold text-slate-900 dark:text-white">{{ $gst->name }} <span class="text-slate-500 font-normal">({{ $gst->institution ?? 'Umum' }})</span></div>
                            <div class="text-[11px] text-slate-500">{{ $gst->purpose }} • Tujuan: {{ $gst->destination_department ?? '-' }}</div>
                        </div>
                        <span class="text-[10.5px] text-slate-400 shrink-0">{{ $gst->check_in_at ? \Carbon\Carbon::parse($gst->check_in_at)->format('d M H:i') : '-' }}</span>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">Belum ada kunjungan tamu tercatat.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
