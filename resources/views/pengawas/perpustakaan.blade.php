@extends('layouts.app')

@section('title', 'Monitoring Perpustakaan - Pengawas Pembina')

@section('content')
<div class="w-full max-w-7xl mx-auto space-y-6 pb-12">
    @include('pengawas.partials.header', [
        'pageTitle' => 'Monitoring Perpustakaan & Gerakan Literasi Sekolah',
        'pageSubtitle' => 'Pemantauan koleksi buku cetak & digital (flipbook), keanggotaan aktif, tren pengunjung perpustakaan, serta sirkulasi peminjaman buku.',
    ])

    <div class="flex flex-wrap gap-2">
        <a href="{{ route('library.reports.visitors') }}" class="px-3.5 py-2 rounded-xl bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-bold transition">📈 Laporan Pengunjung Lengkap</a>
        <a href="{{ route('library.reports.index') }}" class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition">📚 Inventaris Pustaka</a>
        <a href="{{ route('library.reports.loans') }}" class="px-3.5 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold transition">🔄 Laporan Sirkulasi Peminjaman</a>
    </div>

    <!-- KPI Perpustakaan -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="text-[11px] font-bold text-slate-400 uppercase">Judul Buku Aktif</div>
            <div class="text-2xl font-black text-slate-900 dark:text-white mt-1">{{ number_format($libraryStats['total_titles']) }}</div>
            <div class="text-[10.5px] text-slate-500">{{ number_format($libraryStats['total_copies']) }} eksemplar</div>
        </div>
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="text-[11px] font-bold text-slate-400 uppercase">Koleksi E-Book / Flip</div>
            <div class="text-2xl font-black text-indigo-600 dark:text-indigo-400 mt-1">{{ number_format($libraryStats['digital_ebooks']) }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="text-[11px] font-bold text-slate-400 uppercase">Anggota Terdaftar</div>
            <div class="text-2xl font-black text-emerald-600 dark:text-emerald-400 mt-1">{{ number_format($libraryStats['total_members']) }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-cyan-50 dark:bg-cyan-950/30 border border-cyan-200 dark:border-cyan-800">
            <div class="text-[11px] font-bold text-cyan-700 dark:text-cyan-300 uppercase">Pengunjung Bulan Ini</div>
            <div class="text-2xl font-black text-cyan-800 dark:text-cyan-200 mt-1">{{ number_format($libraryStats['visitors_month']) }}</div>
            <div class="text-[10.5px] text-cyan-700 dark:text-cyan-400">{{ number_format($libraryStats['visitors_today']) }} hari ini</div>
        </div>
        <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800">
            <div class="text-[11px] font-bold text-amber-700 dark:text-amber-300 uppercase">Sedang Dipinjam</div>
            <div class="text-2xl font-black text-amber-800 dark:text-amber-200 mt-1">{{ number_format($libraryStats['active_loans']) }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800">
            <div class="text-[11px] font-bold text-rose-700 dark:text-rose-300 uppercase">Jatuh Tempo Terlambat</div>
            <div class="text-2xl font-black text-rose-800 dark:text-rose-200 mt-1">{{ number_format($libraryStats['overdue_loans']) }}</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Kategori Pustaka -->
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs space-y-3">
            <h2 class="text-sm font-extrabold text-slate-900 dark:text-white">🗂️ Sebaran Kategori Koleksi (DDC)</h2>
            <div class="space-y-2 max-h-80 overflow-y-auto">
                @forelse($categories as $cat)
                    <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 text-xs">
                        <span class="font-bold text-slate-800 dark:text-slate-200">{{ $cat->ddc_code ? ($cat->ddc_code . ' - ') : '' }}{{ $cat->name }}</span>
                        <span class="px-2 py-0.5 rounded bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 font-black">{{ $cat->books_count }} judul</span>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">Belum ada kategori perpustakaan.</p>
                @endforelse
            </div>
        </div>

        <!-- Buku Terpopuler -->
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs space-y-3">
            <h2 class="text-sm font-extrabold text-slate-900 dark:text-white">⭐ Koleksi Paling Diminati</h2>
            <div class="space-y-2 max-h-80 overflow-y-auto">
                @forelse($popularBooks as $bk)
                    <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 text-xs">
                        <div class="font-bold text-slate-900 dark:text-white">{{ $bk->title }}</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">{{ $bk->author ?? '-' }} • {{ $bk->category->name ?? 'Umum' }}</div>
                        <div class="text-[10.5px] font-bold text-indigo-600 dark:text-indigo-400 mt-1">
                            Dipinjam: {{ number_format((int) $bk->loans_count) }}x • Dibaca: {{ number_format((int) $bk->views_count) }}x
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">Belum ada data koleksi buku.</p>
                @endforelse
            </div>
        </div>

        <!-- Sirkulasi Peminjaman Terbaru -->
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs space-y-3">
            <h2 class="text-sm font-extrabold text-slate-900 dark:text-white">🔄 Sirkulasi Peminjaman Terbaru</h2>
            <div class="space-y-2 max-h-80 overflow-y-auto">
                @forelse($recentLoans as $loan)
                    <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-slate-900 dark:text-white truncate">{{ $loan->book->title ?? 'Buku' }}</span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-200 uppercase shrink-0">{{ $loan->status }}</span>
                        </div>
                        <div class="text-[11px] text-slate-500 mt-0.5">
                            Peminjam: {{ $loan->member->name ?? $loan->borrower_name ?? '-' }}
                            @if($loan->due_date)
                                • Tempo: {{ \Carbon\Carbon::parse($loan->due_date)->format('d M Y') }}
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">Belum ada transaksi peminjaman.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
