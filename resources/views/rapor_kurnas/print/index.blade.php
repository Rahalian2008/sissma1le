@extends('layouts.app')

@section('title', 'Pusat Cetak e-Rapor SMA Kurnas')

@section('content')
<div class="space-y-6">
    <!-- Sub-Navigasi Horizontal Rapor Kurnas -->
    @include('rapor_kurnas.partials.nav')

    @include('rapor_kurnas.partials.print_preferences_bar')

    <!-- Top Header -->
    <div class="flex flex-col gap-4 bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-5 shadow-xs">
        <div class="flex items-start gap-3 min-w-0">
            <div class="w-11 h-11 rounded-2xl bg-indigo-50 dark:bg-indigo-950/60 border border-indigo-200/70 dark:border-indigo-800/60 flex items-center justify-center text-2xl shrink-0">
                🖨️
            </div>
            <div class="min-w-0 flex-1">
                <h1 class="text-lg sm:text-xl lg:text-2xl font-black text-slate-800 dark:text-white leading-snug">
                    Pusat Cetak e-Rapor SMA Kurikulum Nasional 2025
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                    Pilih kelas dan siswa untuk mencetak dokumen Rapor Resmi, Sampul, Data Peserta Didik, Rapor P5, serta Leger Nilai Kelas.
                </p>
            </div>
        </div>

        <div class="pt-4 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2.5 min-w-0 flex-1">
                <form method="GET" action="{{ route('rapor_kurnas.print_hub') }}" class="flex flex-wrap items-center gap-2">
                    <label class="text-xs font-bold text-slate-500 dark:text-slate-400 shrink-0">Pilih Kelas:</label>
                    <select name="class_id" onchange="this.form.submit()" data-searchable="true" data-search-placeholder="🔍 Cari nama kelas..." class="searchable-select rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-white text-xs px-3.5 py-2 font-semibold w-full sm:w-auto min-w-[230px] cursor-pointer">
                        @foreach($classes as $cls)
                            <option value="{{ $cls->id }}" {{ (int) $selectedClassId === (int) $cls->id ? 'selected' : '' }}>
                                {{ $cls->name }} ({{ $cls->students()->count() }} Siswa)
                            </option>
                        @endforeach
                    </select>
                </form>

                @if($selectedClass)
                    <a href="{{ route('rapor_kurnas.print_leger', $selectedClass->id) }}" target="_blank" class="px-3.5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-xs shadow-xs transition inline-flex items-center gap-1.5 whitespace-nowrap">
                        <span>📑</span>
                        <span>Cetak Leger Kelas</span>
                    </a>
                    <a href="{{ route('rapor_kurnas.print_leger.export', $selectedClass->id) }}" title="Unduh file Excel (.xlsx) Leger Semester aktif" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-xs transition inline-flex items-center gap-1.5 whitespace-nowrap">
                        <span>📥</span>
                        <span>Leger Semester (.xlsx)</span>
                    </a>
                    <a href="{{ route('rapor_kurnas.print_leger.export_all', $selectedClass->id) }}" title="Unduh file Excel (.xlsx) rekap nilai seluruh semester" class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-xs transition inline-flex items-center gap-1.5 whitespace-nowrap">
                        <span>📚</span>
                        <span>Leger Semua Semester (.xlsx)</span>
                    </a>
                @endif
            </div>

            @if($isCurriculum ?? false)
                <div class="inline-flex flex-wrap items-center rounded-xl bg-slate-100 dark:bg-slate-800 p-1 gap-1 border border-slate-200 dark:border-slate-700 max-w-full">
                    <form action="{{ route('rapor_kurnas.toggle_publish') }}" method="POST" class="inline">
                        @csrf
                        <input type="hidden" name="published" value="1">
                        <button type="submit" class="px-3 py-1.5 rounded-lg font-bold text-xs transition whitespace-nowrap cursor-pointer {{ $setting->is_published_to_students ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:bg-white dark:hover:bg-slate-700' }}">
                            👁️ Tampilkan ke Siswa &amp; Ortu
                        </button>
                    </form>
                    <form action="{{ route('rapor_kurnas.toggle_publish') }}" method="POST" class="inline">
                        @csrf
                        <input type="hidden" name="published" value="0">
                        <button type="submit" class="px-3 py-1.5 rounded-lg font-bold text-xs transition whitespace-nowrap cursor-pointer {{ ! $setting->is_published_to_students ? 'bg-rose-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:bg-white dark:hover:bg-slate-700' }}">
                            🙈 Jangan Tampilkan
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </div>

    <!-- Official Format Notice -->
    <div class="bg-indigo-50/70 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-800/60 rounded-2xl p-4 text-xs text-indigo-900 dark:text-indigo-300 flex items-center gap-3">
        <span class="text-2xl">🏛️</span>
        <div>
            <strong class="font-bold">Standar Format Cetak Dinas Pendidikan Kemendikdasmen:</strong>
            <p class="mt-0.5 text-indigo-800 dark:text-indigo-400">
                Dokumen cetak rapor disusun sesuai format resmi e-Rapor SMA Versi 2025. Tanda tangan Kepala Sekolah berada di sebelah <strong>KIRI</strong> dan tanda tangan Wali Kelas berada di sebelah <strong>KANAN</strong> pada setiap lembar laporan dinas.
            </p>
        </div>
    </div>

    @if($selectedClass)
        <!-- Tabel Cetak Per Siswa -->
        <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl shadow-xs overflow-hidden">
            <div class="p-4 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-sm font-bold text-slate-800 dark:text-white">
                    Daftar Siswa Kelas {{ $selectedClass->name }} ({{ count($students) }} Siswa)
                </h2>
                <span class="text-xs text-slate-400">Klik tombol cetak untuk membuka dokumen siap cetak / simpan PDF</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 dark:bg-slate-800/60 text-slate-500 dark:text-slate-400 font-bold uppercase tracking-wider text-[11px] border-b border-slate-200/80 dark:border-slate-800">
                        <tr>
                            <th class="p-3.5 w-12 text-center">No</th>
                            <th class="p-3.5 w-28">NIS / NISN</th>
                            <th class="p-3.5">Nama Lengkap Siswa</th>
                            <th class="p-3.5 w-24 text-center">L/P</th>
                            <th class="p-3.5 text-center">Menu Cetak Dokumen Rapor e-Rapor 2025</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($students as $index => $student)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30 transition">
                                <td class="p-3.5 text-center text-slate-400 font-mono">
                                    {{ $index + 1 }}
                                </td>
                                <td class="p-3.5 font-mono text-slate-600 dark:text-slate-400">
                                    <div>{{ $student->nis ?? '-' }}</div>
                                    <div class="text-[10px] text-slate-400">{{ $student->nisn ?? '-' }}</div>
                                </td>
                                <td class="p-3.5">
                                    <div class="font-bold text-slate-800 dark:text-white">{{ $student->name }}</div>
                                </td>
                                <td class="p-3.5 text-center font-bold text-slate-600 dark:text-slate-400">
                                    {{ $student->gender === 'L' || $student->gender === 'Laki-laki' ? 'L' : 'P' }}
                                </td>
                                <td class="p-3.5 text-center">
                                    <div class="inline-flex flex-wrap items-center justify-center gap-1.5">
                                        <!-- 1. Cover -->
                                        <a href="{{ route('rapor_kurnas.print_cover', $student->id) }}" target="_blank" class="px-2.5 py-1.5 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-slate-700 dark:text-slate-300 font-bold text-[11px] transition inline-flex items-center gap-1">
                                            <span>📘</span>
                                            <span>Sampul</span>
                                        </a>

                                        <!-- 2. Identitas -->
                                        <a href="{{ route('rapor_kurnas.print_identity', $student->id) }}" target="_blank" class="px-2.5 py-1.5 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-slate-700 dark:text-slate-300 font-bold text-[11px] transition inline-flex items-center gap-1">
                                            <span>👤</span>
                                            <span>Identitas</span>
                                        </a>

                                        <!-- 3. Rapor Akademik Akhir -->
                                        <a href="{{ route('rapor_kurnas.print_academic', $student->id) }}" target="_blank" class="px-2.5 py-1.5 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 hover:bg-indigo-100 text-indigo-700 dark:text-indigo-300 font-extrabold text-[11px] border border-indigo-200 dark:border-indigo-800 transition inline-flex items-center gap-1">
                                            <span>📊</span>
                                            <span>Nilai Rapor</span>
                                        </a>

                                        @if(! $setting->usesKokurikuler2025())
                                            <!-- 4. Rapor Kokurikuler P5 (Mode Legacy) -->
                                            <a href="{{ route('rapor_kurnas.print_cocurricular', $student->id) }}" target="_blank" class="px-2.5 py-1.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 hover:bg-emerald-100 text-emerald-700 dark:text-emerald-300 font-bold text-[11px] border border-emerald-200 dark:border-emerald-800 transition inline-flex items-center gap-1">
                                                <span>💡</span>
                                                <span>Rapor P5</span>
                                            </a>
                                        @endif

                                        <!-- 5. Rapor Lengkap 1 Paket -->
                                        <a href="{{ route('rapor_kurnas.print_full', $student->id) }}" target="_blank" class="px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-black text-[11px] shadow-sm transition inline-flex items-center gap-1">
                                            <span>⭐</span>
                                            <span>Paket Lengkap</span>
                                        </a>

                                        <!-- 6. Pelengkap & Kelulusan -->
                                        <a href="{{ route('rapor_kurnas.print_transcript_rapor', $student->id) }}" target="_blank" class="px-2.5 py-1.5 rounded-xl bg-teal-50 dark:bg-teal-950/60 hover:bg-teal-100 text-teal-700 dark:text-teal-300 font-bold text-[11px] border border-teal-200 dark:border-teal-800 transition inline-flex items-center gap-1">
                                            <span>📜</span>
                                            <span>Transkrip Rapor</span>
                                        </a>
                                        <a href="{{ route('rapor_kurnas.print_buku_induk', $student->id) }}" target="_blank" class="px-2.5 py-1.5 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-slate-700 dark:text-slate-300 font-bold text-[11px] transition inline-flex items-center gap-1">
                                            <span>📖</span>
                                            <span>Buku Induk</span>
                                        </a>
                                        @if(($selectedClass->grade ?? '') === 'XII' || $setting->semester == '2')
                                            <a href="{{ route('rapor_kurnas.print_skl', $student->id) }}" target="_blank" class="px-2.5 py-1.5 rounded-xl bg-purple-50 dark:bg-purple-950/60 hover:bg-purple-100 text-purple-700 dark:text-purple-300 font-bold text-[11px] border border-purple-200 dark:border-purple-800 transition inline-flex items-center gap-1">
                                                <span>📜</span>
                                                <span>SKL</span>
                                            </a>
                                            <a href="{{ route('rapor_kurnas.print_diploma', $student->id) }}" target="_blank" class="px-2.5 py-1.5 rounded-xl bg-fuchsia-50 dark:bg-fuchsia-950/60 hover:bg-fuchsia-100 text-fuchsia-700 dark:text-fuchsia-300 font-bold text-[11px] border border-fuchsia-200 dark:border-fuchsia-800 transition inline-flex items-center gap-1">
                                                <span>🎓</span>
                                                <span>Transkrip Ijazah</span>
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="p-8 text-center text-slate-400">
                                    Tidak ada data siswa dalam kelas ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection

