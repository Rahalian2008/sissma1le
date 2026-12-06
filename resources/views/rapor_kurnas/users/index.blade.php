@extends('layouts.app')

@section('title', 'Data Pengguna - e-Rapor SMA Kurnas')

@section('content')
<div class="space-y-6">
    <!-- Sub-Navigasi Horizontal Rapor Kurnas -->
    @include('rapor_kurnas.partials.nav')

    <!-- Hero Header -->
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-slate-900 via-blue-950 to-indigo-950 border border-blue-900/40 p-6 sm:p-8 shadow-xl text-white">
        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold bg-blue-500/20 text-blue-300 border border-blue-500/30 mb-3">
                    <svg class="w-4 h-4 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    <span>Standar Manajemen Akun e-Rapor SMA Resmi</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-black tracking-tight text-white">Data Pengguna Aplikasi</h1>
                <p class="text-sm text-slate-300 mt-1 max-w-2xl leading-relaxed">
                    Kelola hak akses akun pengguna e-Rapor SMA yang terintegrasi langsung dengan Master Data GTK dan Siswa SMAN 1 Lengkong.
                </p>
            </div>

            <div class="flex items-center gap-3">
                <a href="{{ route('rapor_kurnas.references', ['tab' => 'guru']) }}" 
                   class="px-4 py-2.5 rounded-xl text-xs font-bold bg-white/10 hover:bg-white/20 border border-white/20 text-white transition flex items-center gap-2 shadow-xs">
                    <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                    <span>Lihat Referensi GTK</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Statistik Kartu Pengguna -->
    <div class="grid grid-cols-1 xs:grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-3.5">
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-xs">
            <span class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Akun</span>
            <p class="text-2xl font-black text-slate-800 dark:text-white mt-1">{{ number_format($stats['total']) }}</p>
            <span class="text-[11px] font-semibold text-slate-400">Terdaftar di sistem</span>
        </div>
        <div class="bg-white dark:bg-slate-900 border border-indigo-200/80 dark:border-indigo-900/50 rounded-2xl p-4 shadow-xs">
            <span class="text-xs font-medium text-indigo-600 dark:text-indigo-400">Administrator</span>
            <p class="text-2xl font-black text-indigo-700 dark:text-indigo-300 mt-1">{{ $stats['admin'] }}</p>
            <span class="text-[11px] font-semibold text-indigo-500/80">Kurikulum & Pimpinan</span>
        </div>
        <div class="bg-white dark:bg-slate-900 border border-blue-200/80 dark:border-blue-900/50 rounded-2xl p-4 shadow-xs">
            <span class="text-xs font-medium text-blue-600 dark:text-blue-400">Guru Mapel</span>
            <p class="text-2xl font-black text-blue-700 dark:text-blue-300 mt-1">{{ $stats['teacher'] }}</p>
            <span class="text-[11px] font-semibold text-blue-500/80">Pengampu Pelajaran</span>
        </div>
        <div class="bg-white dark:bg-slate-900 border border-emerald-200/80 dark:border-emerald-900/50 rounded-2xl p-4 shadow-xs">
            <span class="text-xs font-medium text-emerald-600 dark:text-emerald-400">Wali Kelas</span>
            <p class="text-2xl font-black text-emerald-700 dark:text-emerald-300 mt-1">{{ $stats['homeroom'] }}</p>
            <span class="text-[11px] font-semibold text-emerald-500/80">Rombel Aktif</span>
        </div>
        <div class="bg-white dark:bg-slate-900 border border-amber-200/80 dark:border-amber-900/50 rounded-2xl p-4 shadow-xs col-span-2 sm:col-span-1">
            <span class="text-xs font-medium text-amber-600 dark:text-amber-400">Peserta Didik</span>
            <p class="text-2xl font-black text-amber-700 dark:text-amber-300 mt-1">{{ number_format($stats['student']) }}</p>
            <span class="text-[11px] font-semibold text-amber-500/80">Siswa Aktif</span>
        </div>
    </div>

    <!-- Filter & Tabel Pengguna -->
    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 shadow-sm space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <!-- Tabs Filter Role -->
            <div class="flex items-center gap-1.5 overflow-x-auto pb-1 sm:pb-0 scrollbar-none">
                @php
                    $tabs = [
                        'all' => 'Semua Akun',
                        'admin' => 'Admin & Pimpinan',
                        'teacher' => 'Guru Mapel',
                        'homeroom' => 'Wali Kelas',
                        'student' => 'Siswa',
                        'parent' => 'Orang Tua / Wali',
                    ];
                @endphp
                @foreach($tabs as $key => $label)
                    <a href="{{ route('rapor_kurnas.users', ['role' => $key, 'q' => $search]) }}" 
                       class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition whitespace-nowrap {{ $roleFilter === $key ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <!-- Search Form -->
            <form action="{{ route('rapor_kurnas.users') }}" method="GET" class="flex items-center gap-2">
                <input type="hidden" name="role" value="{{ $roleFilter }}">
                <div class="relative w-full sm:w-64">
                    <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama atau username..." 
                           class="w-full text-xs pl-8 pr-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-slate-200 focus:outline-hidden focus:ring-2 focus:ring-indigo-500">
                    <svg class="w-4 h-4 text-slate-400 absolute left-2.5 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>
                <button type="submit" class="px-3 py-2 bg-indigo-600 text-white rounded-xl text-xs font-bold hover:bg-indigo-700 transition">Cari</button>
                @if($search)
                    <a href="{{ route('rapor_kurnas.users', ['role' => $roleFilter]) }}" class="px-3 py-2 bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-200 rounded-xl text-xs font-bold hover:bg-slate-300 transition">Reset</a>
                @endif
            </form>
        </div>

        <!-- Tabel Pengguna -->
        <div class="overflow-x-auto rounded-2xl border border-slate-200 dark:border-slate-800">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 dark:bg-slate-800/80 text-slate-600 dark:text-slate-300 font-bold border-b border-slate-200 dark:border-slate-800 uppercase tracking-wider text-[11px]">
                    <tr>
                        <th class="py-3 px-4">No</th>
                        <th class="py-3 px-4">Nama Lengkap & Identitas</th>
                        <th class="py-3 px-4">Username / Email</th>
                        <th class="py-3 px-4">Kapasitas Peran e-Rapor</th>
                        <th class="py-3 px-4">Penugasan / Kelas</th>
                        <th class="py-3 px-4">Status Akun</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-slate-700 dark:text-slate-300 font-medium">
                    @forelse($users as $index => $u)
                        @php
                            $isWalas = $u->teacher && $u->teacher->homeroomClass;
                        @endphp
                        <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition">
                            <td class="py-3 px-4 text-slate-400">{{ $users->firstItem() + $index }}</td>
                            <td class="py-3 px-4 font-bold text-slate-900 dark:text-white">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-indigo-500 to-purple-500 text-white flex items-center justify-center font-black text-xs uppercase shadow-xs">
                                        {{ substr($u->name, 0, 1) }}
                                    </div>
                                    <div>
                                        <span>{{ $u->name }}</span>
                                        @if($u->teacher && $u->teacher->nip)
                                            <div class="text-[11px] text-slate-400 font-normal">NIP. {{ $u->teacher->nip }}</div>
                                        @elseif($u->student && $u->student->nisn)
                                            <div class="text-[11px] text-slate-400 font-normal">NISN. {{ $u->student->nisn }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="py-3 px-4">
                                <span class="font-mono text-slate-600 dark:text-slate-300">{{ $u->username ?: $u->email }}</span>
                            </td>
                            <td class="py-3 px-4">
                                @if($u->isSuperAdmin() || $u->isAdmin() || $u->isWakasekKurikulum() || $u->isKepalaSekolah() || $u->isOperator())
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-black bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800">
                                        ADMINISTRATOR
                                    </span>
                                @elseif($isWalas)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                        WALI KELAS
                                    </span>
                                @elseif($u->isTeacher() || $u->teacher)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-black bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800">
                                        GURU MAPEL
                                    </span>
                                @elseif($u->isStudent() || $u->student)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800">
                                        PESERTA DIDIK
                                    </span>
                                @elseif($u->isParent() || $u->parentProfile)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-black bg-purple-50 dark:bg-purple-950/60 text-purple-700 dark:text-purple-300 border border-purple-200 dark:border-purple-800">
                                        ORANG TUA / WALI
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">
                                        {{ strtoupper($u->getRoleDisplayName()) }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-4">
                                @if($isWalas)
                                    <span class="font-bold text-emerald-600 dark:text-emerald-400">Kelas {{ $u->teacher->homeroomClass->name }}</span>
                                @elseif($u->student && $u->student->schoolClass)
                                    <span class="text-slate-600 dark:text-slate-300">Kelas {{ $u->student->schoolClass->name }}</span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="py-3 px-4">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    <span>Aktif</span>
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400">
                                Tidak ada data pengguna yang sesuai dengan kriteria filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="pt-2">
            {{ $users->links() }}
        </div>
    </div>
</div>
@endsection
