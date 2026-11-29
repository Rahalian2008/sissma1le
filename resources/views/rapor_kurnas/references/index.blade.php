@extends('layouts.app')

@section('title', 'Data Referensi - e-Rapor SMA Kurnas')

@section('content')
<div class="space-y-6">
    <!-- Sub-Navigasi Horizontal Rapor Kurnas -->
    @include('rapor_kurnas.partials.nav')

    <!-- Flash Messages -->
    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-xs font-bold flex items-center gap-3">
            <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-xs font-bold flex items-center gap-3">
            <svg class="w-5 h-5 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <!-- Hero Header Data Referensi -->
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-slate-900 via-violet-950 to-indigo-950 border border-violet-900/40 p-6 sm:p-8 shadow-xl text-white">
        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold bg-violet-500/20 text-violet-300 border border-violet-500/30 mb-3">
                    <svg class="w-4 h-4 text-violet-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                    <span>Pusat Data Referensi e-Rapor SMA 2025</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-black tracking-tight text-white">Data Referensi Terpadu</h1>
                <p class="text-sm text-slate-300 mt-1 max-w-2xl leading-relaxed">
                    Sinkronisasi data sekolah, guru, siswa, kelas, mapel, dan pembelajaran langsung dari <strong>Master Data SIS-SMA1LE</strong> atau input manual (mandiri tanpa ketergantungan Dapodik).
                </p>
            </div>

            <div class="flex items-center gap-2.5 flex-wrap">
                <form action="{{ route('rapor_kurnas.references.sync_master') }}" method="POST">
                    @csrf
                    <input type="hidden" name="target" value="all">
                    <button type="submit" onclick="return confirm('Tarik dan perbarui semua data referensi dari Master Data SIS-SMA1LE?')"
                            class="px-4 py-2.5 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-500 text-white transition flex items-center gap-2 shadow-xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <span>Tarik Semua dari Master Data</span>
                    </button>
                </form>

                <a href="{{ route('rapor_kurnas.backup_restore') }}" 
                   class="px-4 py-2.5 rounded-xl text-xs font-bold bg-white/10 hover:bg-white/20 border border-white/20 text-white transition flex items-center gap-2 shadow-xs">
                    <svg class="w-4 h-4 text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/></svg>
                    <span>e-Rapor Sync</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Tab Navigasi Referensi (1:1 dengan Sidebar e-Rapor SMA) -->
    <div class="flex items-center gap-1.5 overflow-x-auto pb-2 scrollbar-none border-b border-slate-200 dark:border-slate-800">
        @php
            $refTabs = [
                'sekolah' => ['label' => 'Data Sekolah', 'icon' => '🏫'],
                'guru' => ['label' => 'Data Guru', 'icon' => '👨‍🏫'],
                'siswa' => ['label' => 'Data Siswa', 'icon' => '👨‍🎓'],
                'kelas' => ['label' => 'Data Kelas', 'icon' => '🏛️'],
                'mapel' => ['label' => 'Mata Pelajaran', 'icon' => '📚'],
                'pembelajaran' => ['label' => 'Data Pembelajaran', 'icon' => '📋'],
                'ekskul' => ['label' => 'Ekstrakurikuler', 'icon' => '🏆'],
                'titimangsa' => ['label' => 'Tanggal Rapor', 'icon' => '📅'],
                'logottd' => ['label' => 'Logo & Kop Sekolah', 'icon' => '🖨️'],
            ];
        @endphp
        @foreach($refTabs as $key => $meta)
            <a href="{{ route('rapor_kurnas.references', ['tab' => $key]) }}" 
               class="px-4 py-2.5 rounded-2xl text-xs font-bold transition whitespace-nowrap flex items-center gap-2 {{ $tab === $key ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                <span>{{ $meta['icon'] }}</span>
                <span>{{ $meta['label'] }}</span>
            </a>
        @endforeach
    </div>

    <!-- KONTEN TAB REFERENSI -->

    <!-- TAB 1: DATA SEKOLAH -->
    @if($tab === 'sekolah')
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 sm:p-8 shadow-sm space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-100 dark:border-slate-800">
                <div>
                    <h2 class="text-lg font-black text-slate-900 dark:text-white">Identitas Satuan Pendidikan & Kepala Sekolah</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Data resmi yang akan dicetak pada Cover dan Lembar Nilai Rapor Kurnas</p>
                </div>
                <form action="{{ route('rapor_kurnas.references.sync_master') }}" method="POST">
                    @csrf
                    <input type="hidden" name="target" value="school">
                    <button type="submit" class="px-3.5 py-2 rounded-xl text-xs font-bold bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800 hover:bg-indigo-100 transition flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <span>Tarik Ulang dari Master Sekolah</span>
                    </button>
                </form>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs">
                <div class="space-y-4">
                    <div>
                        <span class="font-bold text-slate-500 block mb-1">Nama Satuan Pendidikan</span>
                        <div class="p-3 bg-slate-50 dark:bg-slate-800/60 rounded-xl font-bold text-slate-900 dark:text-white text-sm border border-slate-200/60 dark:border-slate-700">
                            {{ $schoolIdentity->name }}
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <span class="font-bold text-slate-500 block mb-1">NPSN</span>
                            <div class="p-3 bg-slate-50 dark:bg-slate-800/60 rounded-xl font-mono text-slate-900 dark:text-white border border-slate-200/60 dark:border-slate-700">
                                {{ $schoolIdentity->npsn }}
                            </div>
                        </div>
                        <div>
                            <span class="font-bold text-slate-500 block mb-1">NSS</span>
                            <div class="p-3 bg-slate-50 dark:bg-slate-800/60 rounded-xl font-mono text-slate-900 dark:text-white border border-slate-200/60 dark:border-slate-700">
                                {{ $schoolIdentity->nss ?: '-' }}
                            </div>
                        </div>
                    </div>
                    <div>
                        <span class="font-bold text-slate-500 block mb-1">Alamat Lengkap</span>
                        <div class="p-3 bg-slate-50 dark:bg-slate-800/60 rounded-xl text-slate-800 dark:text-slate-200 border border-slate-200/60 dark:border-slate-700 leading-relaxed">
                            {{ $schoolIdentity->address }}
                        </div>
                    </div>
                </div>

                <div class="space-y-4">
                    <div>
                        <span class="font-bold text-slate-500 block mb-1">Kepala Sekolah</span>
                        <div class="p-3 bg-slate-50 dark:bg-slate-800/60 rounded-xl font-bold text-slate-900 dark:text-white text-sm border border-slate-200/60 dark:border-slate-700">
                            {{ $schoolIdentity->headmaster_name ?: $setting->headmaster_name }}
                        </div>
                    </div>
                    <div>
                        <span class="font-bold text-slate-500 block mb-1">NIP Kepala Sekolah</span>
                        <div class="p-3 bg-slate-50 dark:bg-slate-800/60 rounded-xl font-mono text-slate-900 dark:text-white border border-slate-200/60 dark:border-slate-700">
                            {{ $schoolIdentity->headmaster_nip ?: $setting->headmaster_nip }}
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <span class="font-bold text-slate-500 block mb-1">Status Sekolah</span>
                            <div class="p-3 bg-slate-50 dark:bg-slate-800/60 rounded-xl text-slate-900 dark:text-white font-bold border border-slate-200/60 dark:border-slate-700">
                                {{ $schoolIdentity->status ?: 'Negeri' }}
                            </div>
                        </div>
                        <div>
                            <span class="font-bold text-slate-500 block mb-1">Akreditasi</span>
                            <div class="p-3 bg-slate-50 dark:bg-slate-800/60 rounded-xl text-emerald-600 dark:text-emerald-400 font-bold border border-slate-200/60 dark:border-slate-700">
                                {{ $schoolIdentity->accreditation ?: 'A (Unggul)' }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 dark:border-slate-800 flex justify-end">
                <a href="{{ url('/master/school-identity') }}" class="text-xs font-bold text-indigo-600 hover:underline flex items-center gap-1.5">
                    <span>Edit di Master Data Identitas Sekolah &rarr;</span>
                </a>
            </div>
        </div>
    @endif

    <!-- TAB 2: DATA GURU & PTK -->
    @if($tab === 'guru')
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 shadow-sm space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2">
                <div>
                    <h2 class="text-lg font-black text-slate-900 dark:text-white">Data Guru & Pendidik / Tenaga Kependidikan</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Daftar pengajar mata pelajaran dan wali kelas e-Rapor SMA</p>
                </div>
                <div class="flex items-center gap-2">
                    <button onclick="document.getElementById('modalTambahGuru').classList.remove('hidden')" 
                            class="px-3.5 py-2 rounded-xl text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white transition flex items-center gap-1.5 shadow-xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span>Tambah Guru Manual</span>
                    </button>
                </div>
            </div>

            <!-- Search -->
            <form action="{{ route('rapor_kurnas.references') }}" method="GET" class="flex items-center gap-2 max-w-md">
                <input type="hidden" name="tab" value="guru">
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama guru atau NIP..." 
                       class="w-full text-xs px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-slate-200 focus:outline-hidden focus:ring-2 focus:ring-indigo-500">
                <button type="submit" class="px-3 py-2 bg-indigo-600 text-white rounded-xl text-xs font-bold">Cari</button>
            </form>

            <div class="overflow-x-auto rounded-2xl border border-slate-200 dark:border-slate-800">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 font-bold uppercase tracking-wider text-[11px]">
                        <tr>
                            <th class="py-3 px-4">No</th>
                            <th class="py-3 px-4">Nama Lengkap Guru</th>
                            <th class="py-3 px-4">NIP</th>
                            <th class="py-3 px-4">NUPTK</th>
                            <th class="py-3 px-4">L/P</th>
                            <th class="py-3 px-4">Wali Kelas</th>
                            <th class="py-3 px-4">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 font-medium">
                        @forelse($teachers as $idx => $t)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40 transition">
                                <td class="py-3 px-4 text-slate-400">{{ $teachers->firstItem() + $idx }}</td>
                                <td class="py-3 px-4 font-bold text-slate-900 dark:text-white">{{ $t->name }}</td>
                                <td class="py-3 px-4 font-mono text-slate-600 dark:text-slate-300">{{ $t->nip ?: '-' }}</td>
                                <td class="py-3 px-4 font-mono text-slate-600 dark:text-slate-300">{{ $t->nuptk ?: '-' }}</td>
                                <td class="py-3 px-4">{{ $t->gender }}</td>
                                <td class="py-3 px-4 font-bold text-emerald-600 dark:text-emerald-400">
                                    {{ $t->homeroomClass ? $t->homeroomClass->name : '-' }}
                                </td>
                                <td class="py-3 px-4">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-600 border border-emerald-200">Aktif</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-slate-400">Belum ada data guru yang tercatat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>{{ $teachers->links() }}</div>
        </div>

        <!-- Modal Tambah Guru Manual -->
        <div id="modalTambahGuru" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
            <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 p-6 sm:p-8 max-w-lg w-full shadow-2xl space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="text-base font-black text-slate-900 dark:text-white">Tambah Data Guru Manual</h3>
                    <button onclick="document.getElementById('modalTambahGuru').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">&times;</button>
                </div>
                <form action="{{ route('rapor_kurnas.references.store_manual') }}" method="POST" class="space-y-4 text-xs">
                    @csrf
                    <input type="hidden" name="type" value="teacher">
                    <div>
                        <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Nama Lengkap & Gelar *</label>
                        <input type="text" name="name" required placeholder="Contoh: Budi Santoso, S.Pd." class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">NIP (Opsional)</label>
                            <input type="text" name="nip" placeholder="1980xxxx" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 font-mono">
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">NUPTK (Opsional)</label>
                            <input type="text" name="nuptk" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 font-mono">
                        </div>
                    </div>
                    <div>
                        <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Jenis Kelamin *</label>
                        <select name="gender" required class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                            <option value="L">Laki-laki (L)</option>
                            <option value="P">Perempuan (P)</option>
                        </select>
                    </div>
                    <div class="pt-3 flex justify-end gap-2">
                        <button type="button" onclick="document.getElementById('modalTambahGuru').classList.add('hidden')" class="px-4 py-2 rounded-xl text-slate-600 bg-slate-100 hover:bg-slate-200 font-bold">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl text-white bg-indigo-600 hover:bg-indigo-700 font-bold">Simpan Guru</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- TAB 3: DATA SISWA -->
    @if($tab === 'siswa')
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 shadow-sm space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2">
                <div>
                    <h2 class="text-lg font-black text-slate-900 dark:text-white">Data Peserta Didik / Siswa</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Daftar siswa aktif penerima lembar penilaian Rapor Kurnas</p>
                </div>
                <div class="flex items-center gap-2">
                    <button onclick="document.getElementById('modalTambahSiswa').classList.remove('hidden')" 
                            class="px-3.5 py-2 rounded-xl text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white transition flex items-center gap-1.5 shadow-xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span>Tambah Siswa Manual</span>
                    </button>
                </div>
            </div>

            <!-- Filter & Search -->
            <form action="{{ route('rapor_kurnas.references') }}" method="GET" class="flex flex-wrap items-center gap-2">
                <input type="hidden" name="tab" value="siswa">
                <select name="class_id" class="text-xs px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    <option value="">Semua Rombel / Kelas</option>
                    @foreach($allClasses as $c)
                        <option value="{{ $c->id }}" {{ request('class_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama, NIS, atau NISN..." 
                       class="text-xs px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 w-full sm:w-64">
                <button type="submit" class="px-3 py-2 bg-indigo-600 text-white rounded-xl text-xs font-bold">Filter</button>
            </form>

            <div class="overflow-x-auto rounded-2xl border border-slate-200 dark:border-slate-800">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 font-bold uppercase tracking-wider text-[11px]">
                        <tr>
                            <th class="py-3 px-4">No</th>
                            <th class="py-3 px-4">Nama Lengkap Siswa</th>
                            <th class="py-3 px-4">NISN</th>
                            <th class="py-3 px-4">NIS</th>
                            <th class="py-3 px-4">L/P</th>
                            <th class="py-3 px-4">Kelas / Rombel</th>
                            <th class="py-3 px-4">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 font-medium">
                        @forelse($students as $idx => $s)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40 transition">
                                <td class="py-3 px-4 text-slate-400">{{ $students->firstItem() + $idx }}</td>
                                <td class="py-3 px-4 font-bold text-slate-900 dark:text-white">{{ $s->name }}</td>
                                <td class="py-3 px-4 font-mono text-slate-600 dark:text-slate-300">{{ $s->nisn ?: '-' }}</td>
                                <td class="py-3 px-4 font-mono text-slate-600 dark:text-slate-300">{{ $s->nis ?: '-' }}</td>
                                <td class="py-3 px-4">{{ $s->gender }}</td>
                                <td class="py-3 px-4 font-bold text-indigo-600 dark:text-indigo-400">
                                    {{ $s->schoolClass ? $s->schoolClass->name : 'Belum Ditentukan' }}
                                </td>
                                <td class="py-3 px-4">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-600 border border-emerald-200">Aktif</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-slate-400">Tidak ada data siswa yang ditemukan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>{{ $students->links() }}</div>
        </div>

        <!-- Modal Tambah Siswa Manual -->
        <div id="modalTambahSiswa" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
            <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 p-6 sm:p-8 max-w-lg w-full shadow-2xl space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="text-base font-black text-slate-900 dark:text-white">Tambah Data Siswa Manual</h3>
                    <button onclick="document.getElementById('modalTambahSiswa').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">&times;</button>
                </div>
                <form action="{{ route('rapor_kurnas.references.store_manual') }}" method="POST" class="space-y-4 text-xs">
                    @csrf
                    <input type="hidden" name="type" value="student">
                    <div>
                        <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Nama Lengkap Siswa *</label>
                        <input type="text" name="name" required placeholder="Contoh: Ahmad Fauzi" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">NISN (10 Digit)</label>
                            <input type="text" name="nisn" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 font-mono">
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">NIS Lokal</label>
                            <input type="text" name="nis" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 font-mono">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Jenis Kelamin *</label>
                            <select name="gender" required class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                                <option value="L">Laki-laki (L)</option>
                                <option value="P">Perempuan (P)</option>
                            </select>
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Kelas / Rombel *</label>
                            <select name="school_class_id" required class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                                @foreach($allClasses as $c)
                                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="pt-3 flex justify-end gap-2">
                        <button type="button" onclick="document.getElementById('modalTambahSiswa').classList.add('hidden')" class="px-4 py-2 rounded-xl text-slate-600 bg-slate-100 hover:bg-slate-200 font-bold">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl text-white bg-indigo-600 hover:bg-indigo-700 font-bold">Simpan Siswa</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- TAB 4: DATA KELAS -->
    @if($tab === 'kelas')
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 shadow-sm space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2">
                <div>
                    <h2 class="text-lg font-black text-slate-900 dark:text-white">Data Rombongan Belajar & Wali Kelas</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Daftar kelas aktif beserta penugasan guru wali kelas</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($classes as $c)
                    <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/40 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="px-2.5 py-1 rounded-lg text-xs font-black bg-indigo-600 text-white">Tingkat {{ $c->grade }}</span>
                            <span class="text-xs font-bold text-slate-500">{{ $c->students->count() }} Siswa</span>
                        </div>
                        <h3 class="text-base font-black text-slate-900 dark:text-white">{{ $c->name }}</h3>
                        <div class="pt-2 border-t border-slate-200/60 dark:border-slate-700 flex items-center justify-between text-xs">
                            <span class="text-slate-500">Wali Kelas:</span>
                            <span class="font-bold text-emerald-600 dark:text-emerald-400">{{ $c->teacher ? $c->teacher->name : 'Belum Ditentukan' }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- TAB 5: DATA MATA PELAJARAN -->
    @if($tab === 'mapel')
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 shadow-sm space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2">
                <div>
                    <h2 class="text-lg font-black text-slate-900 dark:text-white">Data Mata Pelajaran Kurikulum Nasional</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Daftar muatan mata pelajaran umum, pilihan, dan muatan lokal</p>
                </div>
                <div class="flex items-center gap-2">
                    <button onclick="document.getElementById('modalTambahMapel').classList.remove('hidden')" 
                            class="px-3.5 py-2 rounded-xl text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white transition flex items-center gap-1.5 shadow-xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span>Tambah Mapel Manual</span>
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto rounded-2xl border border-slate-200 dark:border-slate-800">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 font-bold uppercase tracking-wider text-[11px]">
                        <tr>
                            <th class="py-3 px-4">No</th>
                            <th class="py-3 px-4">Kode Mapel</th>
                            <th class="py-3 px-4">Nama Mata Pelajaran</th>
                            <th class="py-3 px-4">Kategori Pelajaran</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 font-medium">
                        @forelse($subjects as $idx => $m)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40 transition">
                                <td class="py-3 px-4 text-slate-400">{{ $subjects->firstItem() + $idx }}</td>
                                <td class="py-3 px-4 font-mono font-bold text-slate-800 dark:text-white">{{ $m->code }}</td>
                                <td class="py-3 px-4 font-bold text-indigo-700 dark:text-indigo-300">{{ $m->name }}</td>
                                <td class="py-3 px-4">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                                        {{ $m->category ?: 'Wajib' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-8 text-center text-slate-400">Tidak ada data mata pelajaran.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>{{ $subjects->links() }}</div>
        </div>

        <!-- Modal Tambah Mapel Manual -->
        <div id="modalTambahMapel" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
            <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 p-6 sm:p-8 max-w-lg w-full shadow-2xl space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="text-base font-black text-slate-900 dark:text-white">Tambah Mata Pelajaran Manual</h3>
                    <button onclick="document.getElementById('modalTambahMapel').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">&times;</button>
                </div>
                <form action="{{ route('rapor_kurnas.references.store_manual') }}" method="POST" class="space-y-4 text-xs">
                    @csrf
                    <input type="hidden" name="type" value="subject">
                    <div>
                        <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Nama Mata Pelajaran *</label>
                        <input type="text" name="name" required placeholder="Contoh: Biologi Lanjutan" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Kode Mapel *</label>
                            <input type="text" name="code" required placeholder="BIO-LANJ" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 font-mono">
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Kategori Pelajaran *</label>
                            <select name="category" required class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                                <option value="Wajib">Wajib (Umum)</option>
                                <option value="Pilihan">Pilihan</option>
                                <option value="Muatan Lokal">Muatan Lokal</option>
                            </select>
                        </div>
                    </div>
                    <div class="pt-3 flex justify-end gap-2">
                        <button type="button" onclick="document.getElementById('modalTambahMapel').classList.add('hidden')" class="px-4 py-2 rounded-xl text-slate-600 bg-slate-100 hover:bg-slate-200 font-bold">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl text-white bg-indigo-600 hover:bg-indigo-700 font-bold">Simpan Mapel</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- TAB 6: DATA PEMBELAJARAN (MAPPING GURU-MAPEL-KELAS) -->
    @if($tab === 'pembelajaran')
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 shadow-sm space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2">
                <div>
                    <h2 class="text-lg font-black text-slate-900 dark:text-white">Data Pembelajaran (Mapping Rombel-Mapel-Pengampu)</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Penugasan guru mata pelajaran untuk tiap rombongan belajar</p>
                </div>
                <form action="{{ route('rapor_kurnas.references.sync_master') }}" method="POST">
                    @csrf
                    <input type="hidden" name="target" value="courses">
                    <button type="submit" class="px-3.5 py-2 rounded-xl text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white transition flex items-center gap-1.5 shadow-xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <span>Auto-Generate Mapping Pembelajaran</span>
                    </button>
                </form>
            </div>

            <!-- Filter Kelas -->
            <form action="{{ route('rapor_kurnas.references') }}" method="GET" class="flex flex-wrap items-center gap-2">
                <input type="hidden" name="tab" value="pembelajaran">
                <select name="class_id" class="text-xs px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    <option value="">Semua Rombel / Kelas</option>
                    @foreach($allClasses as $c)
                        <option value="{{ $c->id }}" {{ request('class_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama mapel..." 
                       class="text-xs px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 w-full sm:w-64">
                <button type="submit" class="px-3 py-2 bg-indigo-600 text-white rounded-xl text-xs font-bold">Filter</button>
            </form>

            <div class="overflow-x-auto rounded-2xl border border-slate-200 dark:border-slate-800">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 font-bold uppercase tracking-wider text-[11px]">
                        <tr>
                            <th class="py-3 px-4">No</th>
                            <th class="py-3 px-4">Rombel / Kelas</th>
                            <th class="py-3 px-4">Mata Pelajaran</th>
                            <th class="py-3 px-4">Guru Pengampu</th>
                            <th class="py-3 px-4">Semester</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 font-medium">
                        @forelse($courses as $idx => $crs)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40 transition">
                                <td class="py-3 px-4 text-slate-400">{{ $courses->firstItem() + $idx }}</td>
                                <td class="py-3 px-4 font-bold text-indigo-700 dark:text-indigo-300">
                                    {{ $crs->schoolClass ? $crs->schoolClass->name : '-' }}
                                </td>
                                <td class="py-3 px-4 font-bold text-slate-900 dark:text-white">
                                    {{ $crs->subject ? $crs->subject->name : '-' }}
                                </td>
                                <td class="py-3 px-4">
                                    {{ $crs->teacher ? $crs->teacher->name : 'Belum Ditentukan' }}
                                </td>
                                <td class="py-3 px-4">Semester {{ $crs->semester }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-slate-400">Tidak ada data pembelajaran.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>{{ $courses->links() }}</div>
        </div>
    @endif

    <!-- TAB 7: DATA EKSTRAKURIKULER -->
    @if($tab === 'ekskul')
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 shadow-sm space-y-5">
            <div class="flex items-center justify-between pb-2">
                <div>
                    <h2 class="text-lg font-black text-slate-900 dark:text-white">Data Ekstrakurikuler</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Daftar kegiatan pengembangan bakat dan minat siswa</p>
                </div>
                <a href="{{ route('rapor_kurnas.extracurriculars') }}" class="px-4 py-2 bg-indigo-600 text-white font-bold rounded-xl text-xs hover:bg-indigo-700 transition">
                    Input Nilai Ekskul &rarr;
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($extracurriculars as $e)
                    <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/40 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="px-2.5 py-1 rounded-lg text-xs font-black bg-amber-500 text-white">Ekskul</span>
                            <span class="text-xs font-bold text-slate-500">{{ $e->students_count }} Anggota</span>
                        </div>
                        <h3 class="text-base font-black text-slate-900 dark:text-white">{{ $e->name }}</h3>
                        <div class="text-xs text-slate-500">
                            Pembina: <strong class="text-slate-800 dark:text-slate-200">{{ $e->pembina_display ?: ($e->teacher_names ?: ($e->teacher?->name ?: 'Belum Ditentukan')) }}</strong>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- TAB 8: TANGGAL RAPOR & TITIMANGSA -->
    @if($tab === 'titimangsa')
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 sm:p-8 shadow-sm space-y-6">
            <div class="pb-3 border-b border-slate-100 dark:border-slate-800">
                <h2 class="text-lg font-black text-slate-900 dark:text-white">Titimangsa & Tanggal Cetak Rapor</h2>
                <p class="text-xs text-slate-500 mt-0.5">Atur tanggal penerbitan Rapor Tengah Semester (PTS) dan Rapor Akhir Semester</p>
            </div>

            <form action="{{ route('rapor_kurnas.settings.update') }}" method="POST" class="space-y-5 text-xs max-w-xl">
                @csrf
                <div>
                    <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1.5">Tempat Pembagian Rapor</label>
                    <input type="text" name="report_place" value="{{ $setting->report_place ?: 'Lengkong' }}" required class="w-full p-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 font-bold">
                    <span class="text-[11px] text-slate-400 mt-1 block">Contoh: Lengkong, Sukabumi</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1.5">Tanggal Rapor Tengah Semester (PTS)</label>
                        <input type="date" name="mid_term_report_date" value="{{ $setting->mid_term_report_date ? $setting->mid_term_report_date->format('Y-m-d') : '' }}" class="w-full p-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>
                    <div>
                        <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1.5">Tanggal Rapor Akhir Semester</label>
                        <input type="date" name="report_date" value="{{ $setting->report_date ? $setting->report_date->format('Y-m-d') : '' }}" required class="w-full p-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white shadow-xs">
                        Simpan Titimangsa Rapor
                    </button>
                </div>
            </form>
        </div>
    @endif

    <!-- TAB 9: LOGO & KOP SEKOLAH -->
    @if($tab === 'logottd')
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 sm:p-8 shadow-sm space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-3 border-b border-slate-100 dark:border-slate-800">
                <div>
                    <h2 class="text-lg font-black text-slate-900 dark:text-white">Logo dan Kop Sekolah untuk Rapor</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Sistem mengambil otomatis dari <strong>Master Data - Logo dan Kop Sekolah</strong></p>
                </div>
                <a href="{{ url('/master/school-identity') }}" class="px-4 py-2 bg-indigo-600 text-white font-bold rounded-xl text-xs hover:bg-indigo-700 transition">
                    Kelola di Master Data &rarr;
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Preview Logo -->
                <div class="p-6 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/40 text-center space-y-3">
                    <span class="text-xs font-bold text-slate-500 uppercase tracking-wider block">Logo Sekolah</span>
                    <div class="flex items-center justify-center h-32">
                        @if($schoolIdentity->logo_path && file_exists(public_path('storage/' . $schoolIdentity->logo_path)))
                            <img src="{{ asset('storage/' . $schoolIdentity->logo_path) }}" alt="Logo Sekolah" class="max-h-28 object-contain">
                        @else
                            <div class="w-24 h-24 rounded-2xl bg-slate-200 dark:bg-slate-700 flex items-center justify-center text-slate-400 font-bold text-xs">
                                Logo Default
                            </div>
                        @endif
                    </div>
                    <span class="text-[11px] text-slate-400 block">Tampil pada Cover Rapor & Header Dokumen Resmi</span>
                </div>

                <!-- Preview Kop Surat / Kop Rapor -->
                <div class="p-6 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/40 text-center space-y-3">
                    <span class="text-xs font-bold text-slate-500 uppercase tracking-wider block">Kop Surat / Identitas Kop</span>
                    <div class="flex items-center justify-center min-h-[8rem] p-4 bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-700 text-left">
                        <div class="text-[11px] text-slate-800 dark:text-slate-200 leading-tight">
                            <strong class="text-sm font-black uppercase block">{{ $schoolIdentity->name }}</strong>
                            <div>NPSN: {{ $schoolIdentity->npsn }} | NSS: {{ $schoolIdentity->nss ?: '-' }}</div>
                            <div class="text-[10px] text-slate-500 mt-1">{{ $schoolIdentity->address }}</div>
                        </div>
                    </div>
                    <span class="text-[11px] text-slate-400 block">Diterapkan pada Lembar Pelengkap Rapor & Leger</span>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
