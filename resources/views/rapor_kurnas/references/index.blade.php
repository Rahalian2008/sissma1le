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
    <div class="flex flex-wrap items-center gap-2 p-2 rounded-2xl bg-white/70 dark:bg-slate-900/70 backdrop-blur-md border border-slate-200/80 dark:border-slate-800 shadow-xs">
        @php
            $refTabs = [
                'sekolah' => ['label' => 'Data Sekolah', 'icon' => '🏫'],
                'guru' => ['label' => 'Data Guru', 'icon' => '👨‍🏫'],
                'siswa' => ['label' => 'Data Siswa', 'icon' => '👨‍🎓'],
                'kelas' => ['label' => 'Data Kelas', 'icon' => '🏛️'],
                'mapel' => ['label' => 'Data Mata Pelajaran', 'icon' => '📚'],
                'pembelajaran' => ['label' => 'Data Pembelajaran', 'icon' => '📋'],
                'ekskul' => ['label' => 'Data Ekstra Kurikuler', 'icon' => '🏆'],
                'kelompok' => ['label' => 'Data Kelompok Mapel', 'icon' => '🗂️'],
                'mapping' => ['label' => 'Data Mapping Rapor', 'icon' => '🔗'],
                'logottd' => ['label' => 'Data Logo & TTD', 'icon' => '🖨️'],
                'titimangsa' => ['label' => 'Data Tanggal Rapor', 'icon' => '📅'],
                'fotosiswa' => ['label' => 'Foto Siswa', 'icon' => '🖼️'],
            ];
        @endphp
        @foreach($refTabs as $key => $meta)
            <a href="{{ route('rapor_kurnas.references', ['tab' => $key]) }}" 
               class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all duration-150 whitespace-nowrap flex items-center gap-2 {{ $tab === $key ? 'bg-indigo-600 text-white shadow-md shadow-indigo-600/30' : 'bg-slate-50 dark:bg-slate-800/80 border border-slate-200/70 dark:border-slate-700/60 text-slate-700 dark:text-slate-300 hover:bg-indigo-50 dark:hover:bg-slate-800 hover:text-indigo-600 dark:hover:text-indigo-300' }}">
                <span>{{ $meta['icon'] }}</span>
                <span>{{ $meta['label'] }}</span>
            </a>
        @endforeach
        <a href="{{ route('rapor_kurnas.combined_subjects') }}"
           class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all duration-150 whitespace-nowrap flex items-center gap-2 bg-slate-50 dark:bg-slate-800/80 border border-slate-200/70 dark:border-slate-700/60 text-slate-700 dark:text-slate-300 hover:bg-indigo-50 dark:hover:bg-slate-800 hover:text-indigo-600 dark:hover:text-indigo-300">
            <span>🧬</span>
            <span>Gabung Mapel</span>
        </a>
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
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" onclick="document.getElementById('modalEditSekolah').classList.remove('hidden')" class="px-3.5 py-2 rounded-xl text-xs font-bold bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800 hover:bg-amber-100 transition cursor-pointer">
                        ✏️ Edit Sekolah &amp; Kepala Sekolah
                    </button>
                    <form action="{{ route('rapor_kurnas.references.sync_master') }}" method="POST">
                        @csrf
                        <input type="hidden" name="target" value="school">
                        <button type="submit" class="px-3.5 py-2 rounded-xl text-xs font-bold bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800 hover:bg-indigo-100 transition flex items-center gap-2 cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            <span>Tarik Ulang dari Master Sekolah</span>
                        </button>
                    </form>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs">
                <div class="space-y-4">
                    <div>
                        <span class="font-bold text-slate-500 block mb-1">Nama Satuan Pendidikan</span>
                        <div class="p-3 bg-slate-50 dark:bg-slate-800/60 rounded-xl font-bold text-slate-900 dark:text-white text-sm border border-slate-200/60 dark:border-slate-700">
                            {{ $schoolIdentity->name }}
                        </div>
                    </div>
                    <div class="grid grid-cols-1 xs:grid-cols-2 gap-3 sm:gap-4">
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
                    <div class="grid grid-cols-1 xs:grid-cols-2 gap-3 sm:gap-4">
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
                    <span>Edit Lengkap di Master Data Identitas Sekolah &rarr;</span>
                </a>
            </div>
        </div>

        <!-- Modal Edit Sekolah & Kepala Sekolah -->
        <div id="modalEditSekolah" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-2 sm:p-4 overflow-y-auto hidden">
            <div class="bg-white dark:bg-slate-900 rounded-t-3xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 p-4 sm:p-6 max-w-2xl w-full shadow-2xl space-y-4 max-h-[92dvh] my-auto overflow-y-auto">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="text-base font-black text-slate-900 dark:text-white">Edit Data Satuan Pendidikan &amp; Kepala Sekolah</h3>
                    <button type="button" onclick="document.getElementById('modalEditSekolah').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 font-bold text-lg cursor-pointer">&times;</button>
                </div>
                <form action="{{ route('rapor_kurnas.references.update_headmaster') }}" method="POST" class="space-y-3 text-xs">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Nama Satuan Pendidikan *</label>
                            <input type="text" name="name" value="{{ $schoolIdentity->name }}" required class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                        <div class="grid grid-cols-1 xs:grid-cols-2 gap-2">
                            <div>
                                <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">NPSN</label>
                                <input type="text" name="npsn" value="{{ $schoolIdentity->npsn }}" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 font-mono">
                            </div>
                            <div>
                                <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">NSS / NDS</label>
                                <input type="text" name="nss" value="{{ $schoolIdentity->nss }}" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 font-mono">
                            </div>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Nama Kepala Sekolah *</label>
                            <input type="text" name="headmaster_name" value="{{ $schoolIdentity->headmaster_name ?: $setting->headmaster_name }}" required class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 font-bold">
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">NIP Kepala Sekolah</label>
                            <input type="text" name="headmaster_nip" value="{{ $schoolIdentity->headmaster_nip ?: $setting->headmaster_nip }}" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 font-mono">
                        </div>
                    </div>
                    <div>
                        <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Alamat Sekolah</label>
                        <input type="text" name="address" value="{{ $schoolIdentity->address }}" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>
                    <div class="grid grid-cols-1 xs:grid-cols-2 sm:grid-cols-4 gap-2">
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Kecamatan</label>
                            <input type="text" name="district" value="{{ $schoolIdentity->district }}" class="w-full p-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Kabupaten/Kota</label>
                            <input type="text" name="city" value="{{ $schoolIdentity->city }}" class="w-full p-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Provinsi</label>
                            <input type="text" name="province" value="{{ $schoolIdentity->province }}" class="w-full p-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Kode Pos</label>
                            <input type="text" name="postal_code" value="{{ $schoolIdentity->postal_code }}" class="w-full p-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 font-mono">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Telepon</label>
                            <input type="text" name="phone" value="{{ $schoolIdentity->phone }}" class="w-full p-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Email</label>
                            <input type="email" name="email" value="{{ $schoolIdentity->email }}" class="w-full p-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Website</label>
                            <input type="text" name="website" value="{{ $schoolIdentity->website }}" class="w-full p-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                    </div>
                    <div class="pt-3 flex justify-end gap-2">
                        <button type="button" onclick="document.getElementById('modalEditSekolah').classList.add('hidden')" class="px-4 py-2 rounded-xl text-slate-600 bg-slate-100 hover:bg-slate-200 font-bold cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl text-white bg-indigo-600 hover:bg-indigo-700 font-bold cursor-pointer">Simpan Identitas Sekolah</button>
                    </div>
                </form>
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
                            <th class="py-3 px-4">Nama Lengkap &amp; Gelar</th>
                            <th class="py-3 px-4">Jenis PTK</th>
                            <th class="py-3 px-4">NIP</th>
                            <th class="py-3 px-4">NUPTK</th>
                            <th class="py-3 px-4">L/P</th>
                            <th class="py-3 px-4">Wali Kelas</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 font-medium">
                        @forelse($teachers as $idx => $t)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40 transition">
                                <td class="py-3 px-4 text-slate-400">{{ $teachers->firstItem() + $idx }}</td>
                                <td class="py-3 px-4 font-bold text-slate-900 dark:text-white">{{ $t->formatted_name ?: $t->name }}</td>
                                <td class="py-3 px-4 text-slate-600 dark:text-slate-300">{{ $t->employment_type ?: 'Guru' }}</td>
                                <td class="py-3 px-4 font-mono text-slate-600 dark:text-slate-300">{{ $t->nip ?: '-' }}</td>
                                <td class="py-3 px-4 font-mono text-slate-600 dark:text-slate-300">{{ $t->nuptk ?: '-' }}</td>
                                <td class="py-3 px-4">{{ $t->gender }}</td>
                                <td class="py-3 px-4 font-bold text-emerald-600 dark:text-emerald-400">
                                    {{ $t->homeroomClass ? $t->homeroomClass->name : '-' }}
                                </td>
                                <td class="py-3 px-4">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-600 border border-emerald-200">Aktif</span>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <button type="button" 
                                                onclick="openEditGuruModal({{ $t->id }}, '{{ addslashes($t->name) }}', '{{ addslashes($t->title_prefix ?? '') }}', '{{ addslashes($t->title_suffix ?? '') }}', '{{ addslashes($t->employment_type ?? 'Guru') }}', '{{ addslashes($t->nip ?? '') }}', '{{ addslashes($t->nuptk ?? '') }}', '{{ $t->gender }}')" 
                                                class="px-2.5 py-1 rounded-lg bg-amber-500/10 hover:bg-amber-500/20 text-amber-600 dark:text-amber-400 font-bold text-[11px] transition cursor-pointer">
                                            Edit
                                        </button>
                                        <form action="{{ route('rapor_kurnas.references.destroy_manual', ['type' => 'teacher', 'id' => $t->id]) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data guru ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-600 dark:text-rose-400 font-bold text-[11px] transition cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="py-8 text-center text-slate-400">Belum ada data guru yang tercatat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>{{ $teachers->links() }}</div>
        </div>

        <!-- Modal Tambah Guru Manual -->
        <div id="modalTambahGuru" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-2 sm:p-4 overflow-y-auto hidden">
            <div class="bg-white dark:bg-slate-900 rounded-t-3xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 p-4 sm:p-6 max-w-lg w-full shadow-2xl space-y-4 max-h-[92dvh] my-auto overflow-y-auto">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="text-base font-black text-slate-900 dark:text-white">Tambah Data Guru Manual</h3>
                    <button onclick="document.getElementById('modalTambahGuru').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 cursor-pointer">&times;</button>
                </div>
                <form action="{{ route('rapor_kurnas.references.store_manual') }}" method="POST" class="space-y-4 text-xs">
                    @csrf
                    <input type="hidden" name="type" value="teacher">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Gelar Depan</label>
                            <input type="text" name="title_prefix" placeholder="Dr. / H." class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Gelar Belakang</label>
                            <input type="text" name="title_suffix" placeholder="S.Pd., M.Pd." class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                    </div>
                    <div>
                        <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Nama Lengkap *</label>
                        <input type="text" name="name" required placeholder="Contoh: Budi Santoso" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">NIP (Opsional)</label>
                            <input type="text" name="nip" placeholder="1980xxxx" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 font-mono">
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">NUPTK (Opsional)</label>
                            <input type="text" name="nuptk" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 font-mono">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Jenis Kelamin *</label>
                            <select name="gender" required class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                                <option value="L">Laki-laki (L)</option>
                                <option value="P">Perempuan (P)</option>
                            </select>
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Jenis PTK</label>
                            <select name="employment_type" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                                <option value="Guru">Guru Mapel</option>
                                <option value="Guru BK">Guru BK / Konselor</option>
                                <option value="Kepala Sekolah">Kepala Sekolah</option>
                                <option value="Tenaga Kependidikan">Tenaga Kependidikan</option>
                            </select>
                        </div>
                    </div>
                    <div class="pt-3 flex justify-end gap-2">
                        <button type="button" onclick="document.getElementById('modalTambahGuru').classList.add('hidden')" class="px-4 py-2 rounded-xl text-slate-600 bg-slate-100 hover:bg-slate-200 font-bold cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl text-white bg-indigo-600 hover:bg-indigo-700 font-bold cursor-pointer">Simpan Guru</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Edit Guru Manual -->
        <div id="modalEditGuru" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-2 sm:p-4 overflow-y-auto hidden">
            <div class="bg-white dark:bg-slate-900 rounded-t-3xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 p-4 sm:p-6 max-w-lg w-full shadow-2xl space-y-4 max-h-[92dvh] my-auto overflow-y-auto">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="text-base font-black text-slate-900 dark:text-white">Edit Data Guru</h3>
                    <button type="button" onclick="document.getElementById('modalEditGuru').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 cursor-pointer">&times;</button>
                </div>
                <form id="formEditGuru" method="POST" class="space-y-4 text-xs">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Gelar Depan</label>
                            <input type="text" id="editGuruPrefix" name="title_prefix" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Gelar Belakang</label>
                            <input type="text" id="editGuruSuffix" name="title_suffix" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                    </div>
                    <div>
                        <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Nama Lengkap *</label>
                        <input type="text" id="editGuruName" name="name" required class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">NIP (Opsional)</label>
                            <input type="text" id="editGuruNip" name="nip" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 font-mono">
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">NUPTK (Opsional)</label>
                            <input type="text" id="editGuruNuptk" name="nuptk" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 font-mono">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Jenis Kelamin *</label>
                            <select id="editGuruGender" name="gender" required class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                                <option value="L">Laki-laki (L)</option>
                                <option value="P">Perempuan (P)</option>
                            </select>
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Jenis PTK</label>
                            <select id="editGuruType" name="employment_type" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                                <option value="Guru">Guru Mapel</option>
                                <option value="Guru BK">Guru BK / Konselor</option>
                                <option value="Kepala Sekolah">Kepala Sekolah</option>
                                <option value="Tenaga Kependidikan">Tenaga Kependidikan</option>
                            </select>
                        </div>
                    </div>
                    <div class="pt-3 flex justify-end gap-2">
                        <button type="button" onclick="document.getElementById('modalEditGuru').classList.add('hidden')" class="px-4 py-2 rounded-xl text-slate-600 bg-slate-100 hover:bg-slate-200 font-bold cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl text-white bg-amber-600 hover:bg-amber-700 font-bold cursor-pointer">Perbarui Guru</button>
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
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('rapor_kurnas.references.student_complement.template', ['class_id' => request('class_id')]) }}"
                       class="px-3.5 py-2 rounded-xl text-xs font-bold bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-slate-700 dark:text-slate-200 transition flex items-center gap-1.5">
                        <span>📥 Download Format Import</span>
                    </a>
                    <button type="button" onclick="document.getElementById('modalImportPelengkapSiswa').classList.remove('hidden')"
                            class="px-3.5 py-2 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white transition flex items-center gap-1.5 shadow-xs cursor-pointer">
                        <span>📤 Import Pelengkap Siswa</span>
                    </button>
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
                            <th class="py-3 px-4 text-center">Aksi</th>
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
                                <td class="py-3 px-4 text-center whitespace-nowrap">
                                    <div class="flex items-center justify-center gap-1.5">
                                        @php
                                            $fatherRec = $s->parents->firstWhere('relation_type', 'AYAH');
                                            $motherRec = $s->parents->firstWhere('relation_type', 'IBU');
                                            $guardianRec = $s->parents->firstWhere('relation_type', 'WALI');
                                            $studentDetailPayload = [
                                                'id' => $s->id,
                                                'name' => $s->name,
                                                'nis' => $s->nis,
                                                'nisn' => $s->nisn,
                                                'gender' => $s->gender,
                                                'class_name' => $s->schoolClass?->name,
                                                'birth_place' => $s->birth_place,
                                                'birth_date' => $s->birth_date ? \Carbon\Carbon::parse($s->birth_date)->format('Y-m-d') : '',
                                                'religion' => $s->religion,
                                                'nik' => $s->nik,
                                                'address' => $s->address,
                                                'phone' => $s->phone,
                                                'admission_date' => $s->admission_date ? \Carbon\Carbon::parse($s->admission_date)->format('Y-m-d') : '',
                                                'admission_class' => $s->admission_class,
                                                'previous_school' => $s->previous_school,
                                                'living_with' => $s->living_with,
                                                'child_order' => $s->child_order,
                                                'father_name' => $s->father_name ?: $fatherRec?->name,
                                                'mother_name' => $s->mother_name ?: $motherRec?->name,
                                                'father_occupation' => $fatherRec?->occupation,
                                                'mother_occupation' => $motherRec?->occupation,
                                                'parent_address' => $fatherRec?->address ?: $motherRec?->address ?: $s->address,
                                                'guardian_name' => $guardianRec?->name,
                                                'guardian_phone' => $guardianRec?->phone,
                                                'guardian_occupation' => $guardianRec?->occupation,
                                                'guardian_address' => $guardianRec?->address,
                                            ];
                                        @endphp
                                        <button type="button"
                                                onclick='openStudentDetailModal(@json($studentDetailPayload))'
                                                class="px-2.5 py-1 rounded-lg text-indigo-600 dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-950/40 hover:bg-indigo-100 font-bold text-[11px] border border-indigo-200 dark:border-indigo-800 transition cursor-pointer">
                                            Pelengkap
                                        </button>
                                        <button type="button" 
                                                onclick="openEditSiswaModal({{ $s->id }}, '{{ addslashes($s->name) }}', '{{ addslashes($s->nisn ?? '') }}', '{{ addslashes($s->nis ?? '') }}', '{{ $s->gender }}', '{{ $s->class_id }}')" 
                                                class="px-2.5 py-1 rounded-lg text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/40 hover:bg-amber-100 font-bold text-[11px] border border-amber-200 dark:border-amber-800 transition cursor-pointer">
                                            Edit
                                        </button>
                                        <form action="{{ route('rapor_kurnas.references.destroy_manual', ['type' => 'student', 'id' => $s->id]) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data siswa {{ addslashes($s->name) }}?')" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1 rounded-lg text-rose-600 dark:text-rose-400 bg-rose-50 dark:bg-rose-950/40 hover:bg-rose-100 font-bold text-[11px] border border-rose-200 dark:border-rose-800 transition cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-8 text-center text-slate-400">Tidak ada data siswa yang ditemukan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>{{ $students->links() }}</div>
        </div>

        <!-- Modal Detail & Pelengkap Siswa (Standar e-Rapor SMA) -->
        <div id="modalPelengkapSiswa" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-2 sm:p-4 overflow-y-auto hidden">
            <div class="bg-white dark:bg-slate-900 rounded-t-3xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 p-4 sm:p-6 max-w-2xl w-full shadow-2xl space-y-4 max-h-[92dvh] my-auto overflow-y-auto">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <div>
                        <h3 id="pelengkapSiswaHeader" class="text-base font-black text-slate-900 dark:text-white">Detail &amp; Pelengkap Peserta Didik</h3>
                        <p id="pelengkapSiswaSub" class="text-[11px] text-slate-400">Kelengkapan identitas rapor sesuai Master Data Siswa (tanpa Dapodik)</p>
                    </div>
                    <button type="button" onclick="document.getElementById('modalPelengkapSiswa').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 font-bold text-lg cursor-pointer">&times;</button>
                </div>
                <form id="formPelengkapSiswa" method="POST" class="space-y-3 text-xs">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Tempat Lahir</label>
                            <input type="text" id="compBirthPlace" name="birth_place" class="w-full p-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Tanggal Lahir</label>
                            <input type="date" id="compBirthDate" name="birth_date" class="w-full p-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Agama</label>
                            <input type="text" id="compReligion" name="religion" placeholder="Islam" class="w-full p-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">NIK Siswa</label>
                            <input type="text" id="compNik" name="nik" class="w-full p-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 font-mono">
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Status dalam Keluarga</label>
                            <input type="text" id="compLivingWith" name="living_with" placeholder="Anak Kandung" class="w-full p-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Anak ke-</label>
                            <input type="number" id="compChildOrder" name="child_order" min="1" max="20" class="w-full p-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Diterima Tanggal</label>
                            <input type="date" id="compAdmissionDate" name="admission_date" class="w-full p-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Diterima di Kelas</label>
                            <input type="text" id="compAdmissionClass" name="admission_class" placeholder="X" class="w-full p-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Sekolah Asal (SMP/MTs)</label>
                            <input type="text" id="compPrevSchool" name="previous_school" class="w-full p-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Alamat Peserta Didik</label>
                            <input type="text" id="compAddress" name="address" class="w-full p-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Telepon / HP Siswa</label>
                            <input type="text" id="compPhone" name="phone" class="w-full p-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-2 border-t border-slate-100 dark:border-slate-800">
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Nama Ayah</label>
                            <input type="text" id="compFatherName" name="father_name" class="w-full p-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Pekerjaan Ayah</label>
                            <input type="text" id="compFatherOcc" name="father_occupation" class="w-full p-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Nama Ibu</label>
                            <input type="text" id="compMotherName" name="mother_name" class="w-full p-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Pekerjaan Ibu</label>
                            <input type="text" id="compMotherOcc" name="mother_occupation" class="w-full p-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                    </div>
                    <div>
                        <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Alamat Orang Tua</label>
                        <input type="text" id="compParentAddress" name="parent_address" class="w-full p-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 pt-2 border-t border-slate-100 dark:border-slate-800">
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Nama Wali (Jika Ada)</label>
                            <input type="text" id="compGuardianName" name="guardian_name" class="w-full p-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">No. Telp Wali</label>
                            <input type="text" id="compGuardianPhone" name="guardian_phone" class="w-full p-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Pekerjaan Wali</label>
                            <input type="text" id="compGuardianOcc" name="guardian_occupation" class="w-full p-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                    </div>
                    <div class="pt-3 flex justify-end gap-2">
                        <button type="button" onclick="document.getElementById('modalPelengkapSiswa').classList.add('hidden')" class="px-4 py-2 rounded-xl text-slate-600 bg-slate-100 hover:bg-slate-200 font-bold cursor-pointer">Tutup</button>
                        <button type="submit" class="px-5 py-2 rounded-xl text-white bg-indigo-600 hover:bg-indigo-700 font-bold cursor-pointer">Simpan Pelengkap Siswa</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Tambah Siswa Manual -->
        <div id="modalTambahSiswa" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-2 sm:p-4 overflow-y-auto hidden">
            <div class="bg-white dark:bg-slate-900 rounded-t-3xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 p-4 sm:p-6 max-w-lg w-full shadow-2xl space-y-4 max-h-[92dvh] my-auto overflow-y-auto">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="text-base font-black text-slate-900 dark:text-white">Tambah Data Siswa Manual</h3>
                    <button onclick="document.getElementById('modalTambahSiswa').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 cursor-pointer">&times;</button>
                </div>
                <form action="{{ route('rapor_kurnas.references.store_manual') }}" method="POST" class="space-y-4 text-xs">
                    @csrf
                    <input type="hidden" name="type" value="student">
                    <div>
                        <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Nama Lengkap Siswa *</label>
                        <input type="text" name="name" required placeholder="Contoh: Ahmad Fauzi" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">NISN (10 Digit)</label>
                            <input type="text" name="nisn" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 font-mono">
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">NIS Lokal</label>
                            <input type="text" name="nis" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 font-mono">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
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
                        <button type="button" onclick="document.getElementById('modalTambahSiswa').classList.add('hidden')" class="px-4 py-2 rounded-xl text-slate-600 bg-slate-100 hover:bg-slate-200 font-bold cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl text-white bg-indigo-600 hover:bg-indigo-700 font-bold cursor-pointer">Simpan Siswa</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Edit Siswa Manual -->
        <div id="modalEditSiswa" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-2 sm:p-4 overflow-y-auto hidden">
            <div class="bg-white dark:bg-slate-900 rounded-t-3xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 p-4 sm:p-6 max-w-lg w-full shadow-2xl space-y-4 max-h-[92dvh] my-auto overflow-y-auto">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="text-base font-black text-slate-900 dark:text-white">Edit Data Siswa</h3>
                    <button type="button" onclick="document.getElementById('modalEditSiswa').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 cursor-pointer">&times;</button>
                </div>
                <form id="formEditSiswa" method="POST" class="space-y-4 text-xs">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Nama Lengkap Siswa *</label>
                        <input type="text" id="editSiswaName" name="name" required class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">NISN (10 Digit)</label>
                            <input type="text" id="editSiswaNisn" name="nisn" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 font-mono">
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">NIS Lokal</label>
                            <input type="text" id="editSiswaNis" name="nis" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 font-mono">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Jenis Kelamin *</label>
                            <select id="editSiswaGender" name="gender" required class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                                <option value="L">Laki-laki (L)</option>
                                <option value="P">Perempuan (P)</option>
                            </select>
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Kelas / Rombel *</label>
                            <select id="editSiswaClassId" name="class_id" required class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                                @foreach($allClasses as $c)
                                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="pt-3 flex justify-end gap-2">
                        <button type="button" onclick="document.getElementById('modalEditSiswa').classList.add('hidden')" class="px-4 py-2 rounded-xl text-slate-600 bg-slate-100 hover:bg-slate-200 font-bold cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl text-white bg-amber-600 hover:bg-amber-700 font-bold cursor-pointer">Perbarui Siswa</button>
                    </div>
                </form>
            </div>
        </div>
        <!-- Modal Import Data Pelengkap Siswa (/importdata_editsiswa) -->
        <div id="modalImportPelengkapSiswa" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-2 sm:p-4 overflow-y-auto hidden">
            <div class="bg-white dark:bg-slate-900 rounded-t-3xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 p-4 sm:p-6 max-w-lg w-full shadow-2xl space-y-4 my-auto">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="text-base font-black text-slate-900 dark:text-white">Import Data Pelengkap Siswa</h3>
                    <button type="button" onclick="document.getElementById('modalImportPelengkapSiswa').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 cursor-pointer">&times;</button>
                </div>
                <div class="p-3 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-[11px] text-amber-800 dark:text-amber-200 space-y-1">
                    <p class="font-bold">⚠️ Ketentuan Import (e-Rapor SMA 2025.1):</p>
                    <p>Data yang diinput pada format Import tidak boleh berupa formula/rumus! Data dalam bentuk formula/rumus tidak dapat disimpan dalam sistem e-rapor.</p>
                </div>
                <form action="{{ route('rapor_kurnas.references.student_complement.import') }}" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
                    @csrf
                    <div>
                        <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Pilih File Pelengkap Siswa (.csv)</label>
                        <input type="file" name="csv_file" accept=".csv,text/csv" required class="w-full text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700">
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" onclick="document.getElementById('modalImportPelengkapSiswa').classList.add('hidden')" class="px-4 py-2 rounded-xl text-slate-600 bg-slate-100 hover:bg-slate-200 font-bold cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl text-white bg-emerald-600 hover:bg-emerald-700 font-bold cursor-pointer">Import Data Pelengkap Siswa</button>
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
                <div class="flex items-center gap-2">
                    <button type="button" onclick="document.getElementById('modalTambahKelas').classList.remove('hidden')" 
                            class="px-3.5 py-2 rounded-xl text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white transition flex items-center gap-1.5 shadow-xs cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span>+ Tambah Rombel Manual</span>
                    </button>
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
                            <span class="font-bold text-emerald-600 dark:text-emerald-400">{{ $c->homeroomTeacher ? $c->homeroomTeacher->name : ($c->teacher ? $c->teacher->name : 'Belum Ditentukan') }}</span>
                        </div>
                        @php
                            $classMembersPayload = $c->students->map(function ($st) {
                                return [
                                    'name' => $st->name,
                                    'nis' => $st->nis,
                                    'nisn' => $st->nisn,
                                    'gender' => $st->gender,
                                ];
                            })->values()->all();
                        @endphp
                        <div class="pt-2 border-t border-slate-100 dark:border-slate-800 flex items-center justify-end gap-1.5">
                            <button type="button"
                                    onclick='openClassMembersModal(@json($c->name), @json($classMembersPayload))'
                                    class="px-2.5 py-1 rounded-lg text-indigo-600 dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-950/40 hover:bg-indigo-100 font-bold text-[11px] border border-indigo-200 dark:border-indigo-800 transition cursor-pointer">
                                👥 Anggota ({{ $c->students->count() }})
                            </button>
                            <button type="button" 
                                    onclick="openEditKelasModal({{ $c->id }}, '{{ addslashes($c->name) }}', '{{ $c->grade }}', '{{ $c->homeroom_teacher_id }}')" 
                                    class="px-2.5 py-1 rounded-lg text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/40 hover:bg-amber-100 font-bold text-[11px] border border-amber-200 dark:border-amber-800 transition cursor-pointer">
                                Edit
                            </button>
                            <form action="{{ route('rapor_kurnas.references.destroy_manual', ['type' => 'school_class', 'id' => $c->id]) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus Rombel {{ addslashes($c->name) }}?')" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2.5 py-1 rounded-lg text-rose-600 dark:text-rose-400 bg-rose-50 dark:bg-rose-950/40 hover:bg-rose-100 font-bold text-[11px] border border-rose-200 dark:border-rose-800 transition cursor-pointer">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Modal Tambah Kelas Manual -->
        <div id="modalTambahKelas" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-2 sm:p-4 overflow-y-auto hidden">
            <div class="bg-white dark:bg-slate-900 rounded-t-3xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 p-4 sm:p-6 max-w-lg w-full shadow-2xl space-y-4 max-h-[92dvh] my-auto overflow-y-auto">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="text-base font-black text-slate-900 dark:text-white">Tambah Rombongan Belajar / Kelas</h3>
                    <button type="button" onclick="document.getElementById('modalTambahKelas').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 cursor-pointer">&times;</button>
                </div>
                <form action="{{ route('rapor_kurnas.references.store_manual') }}" method="POST" class="space-y-4 text-xs">
                    @csrf
                    <input type="hidden" name="type" value="school_class">
                    <div>
                        <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Nama Rombel / Kelas *</label>
                        <input type="text" name="name" required placeholder="Contoh: X Merdeka 1 atau X-1" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Tingkat *</label>
                            <select name="grade" required class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                                <option value="X">Kelas X (Fase E)</option>
                                <option value="XI">Kelas XI (Fase F)</option>
                                <option value="XII">Kelas XII (Fase F)</option>
                            </select>
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Guru Wali Kelas</label>
                            <select name="homeroom_teacher_id" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                                <option value="">-- Belum Ditentukan --</option>
                                @foreach($allTeachers as $t)
                                    <option value="{{ $t->id }}">{{ $t->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="pt-3 flex justify-end gap-2">
                        <button type="button" onclick="document.getElementById('modalTambahKelas').classList.add('hidden')" class="px-4 py-2 rounded-xl text-slate-600 bg-slate-100 hover:bg-slate-200 font-bold cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl text-white bg-indigo-600 hover:bg-indigo-700 font-bold cursor-pointer">Simpan Rombel</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Edit Kelas Manual -->
        <div id="modalEditKelas" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-2 sm:p-4 overflow-y-auto hidden">
            <div class="bg-white dark:bg-slate-900 rounded-t-3xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 p-4 sm:p-6 max-w-lg w-full shadow-2xl space-y-4 max-h-[92dvh] my-auto overflow-y-auto">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="text-base font-black text-slate-900 dark:text-white">Edit Data Rombongan Belajar</h3>
                    <button type="button" onclick="document.getElementById('modalEditKelas').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 cursor-pointer">&times;</button>
                </div>
                <form id="formEditKelas" method="POST" class="space-y-4 text-xs">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Nama Rombel / Kelas *</label>
                        <input type="text" id="editKelasName" name="name" required class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Tingkat *</label>
                            <select id="editKelasGrade" name="grade" required class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                                <option value="X">Kelas X (Fase E)</option>
                                <option value="XI">Kelas XI (Fase F)</option>
                                <option value="XII">Kelas XII (Fase F)</option>
                            </select>
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Guru Wali Kelas</label>
                            <select id="editKelasHomeroomTeacherId" name="homeroom_teacher_id" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                                <option value="">-- Belum Ditentukan --</option>
                                @foreach($allTeachers as $t)
                                    <option value="{{ $t->id }}">{{ $t->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="pt-3 flex justify-end gap-2">
                        <button type="button" onclick="document.getElementById('modalEditKelas').classList.add('hidden')" class="px-4 py-2 rounded-xl text-slate-600 bg-slate-100 hover:bg-slate-200 font-bold cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl text-white bg-amber-600 hover:bg-amber-700 font-bold cursor-pointer">Perbarui Rombel</button>
                    </div>
                </form>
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
                <div class="flex flex-wrap items-center gap-2">
                    <form action="{{ route('rapor_kurnas.references.sync_subjects') }}" method="POST">
                        @csrf
                        <button type="submit" class="px-3.5 py-2 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white transition shadow-xs cursor-pointer">
                            🔄 Sinkron ke Struktur Rapor
                        </button>
                    </form>
                    <button type="button" onclick="document.getElementById('modalTambahMapel').classList.remove('hidden')" 
                            class="px-3.5 py-2 rounded-xl text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white transition flex items-center gap-1.5 shadow-xs cursor-pointer">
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
                            <th class="py-3 px-4">Singkat (Leger)</th>
                            <th class="py-3 px-4">Kategori Pelajaran</th>
                            <th class="py-3 px-4 text-center">Transkrip</th>
                            <th class="py-3 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 font-medium">
                        @forelse($subjects as $idx => $m)
                            @php $sg = $subjectGroupMap->get($m->id); @endphp
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/40 transition">
                                <td class="py-3 px-4 text-slate-400">{{ $subjects->firstItem() + $idx }}</td>
                                <td class="py-3 px-4 font-mono font-bold text-slate-800 dark:text-white">{{ $m->code }}</td>
                                <td class="py-3 px-4 font-bold text-indigo-700 dark:text-indigo-300">{{ $m->name }}</td>
                                <td class="py-3 px-4 font-mono text-xs text-slate-600 dark:text-slate-300">{{ $sg?->short_name ?: ($m->code ?: '-') }}</td>
                                <td class="py-3 px-4">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                                        {{ $m->group ?: ($m->category ?: 'Wajib') }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if(($sg?->is_transcript ?? true))
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Ya</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500 border border-slate-200">Tidak</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-center whitespace-nowrap">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <button type="button" 
                                                onclick="openEditMapelModal({{ $m->id }}, '{{ addslashes($m->name) }}', '{{ addslashes($m->code) }}', '{{ addslashes($m->group ?? ($m->category ?? 'Wajib')) }}')" 
                                                class="px-2.5 py-1 rounded-lg text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/40 hover:bg-amber-100 font-bold text-[11px] border border-amber-200 dark:border-amber-800 transition cursor-pointer">
                                            Edit
                                        </button>
                                        <form action="{{ route('rapor_kurnas.references.destroy_manual', ['type' => 'subject', 'id' => $m->id]) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus mata pelajaran {{ addslashes($m->name) }}?')" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1 rounded-lg text-rose-600 dark:text-rose-400 bg-rose-50 dark:bg-rose-950/40 hover:bg-rose-100 font-bold text-[11px] border border-rose-200 dark:border-rose-800 transition cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 text-center text-slate-400">Tidak ada data mata pelajaran.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>{{ $subjects->links() }}</div>
        </div>

        <!-- Modal Tambah Mapel Manual -->
        <div id="modalTambahMapel" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-2 sm:p-4 overflow-y-auto hidden">
            <div class="bg-white dark:bg-slate-900 rounded-t-3xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 p-4 sm:p-6 max-w-lg w-full shadow-2xl space-y-4 max-h-[92dvh] my-auto overflow-y-auto">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="text-base font-black text-slate-900 dark:text-white">Tambah Mata Pelajaran Manual</h3>
                    <button type="button" onclick="document.getElementById('modalTambahMapel').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 cursor-pointer">&times;</button>
                </div>
                <form action="{{ route('rapor_kurnas.references.store_manual') }}" method="POST" class="space-y-4 text-xs">
                    @csrf
                    <input type="hidden" name="type" value="subject">
                    <div>
                        <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Nama Mata Pelajaran *</label>
                        <input type="text" name="name" required placeholder="Contoh: Biologi Lanjutan" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Kode Mapel *</label>
                            <input type="text" name="code" required placeholder="BIO-LANJ" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 font-mono">
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Kategori Pelajaran *</label>
                            <select name="group" required class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                                <option value="Umum">Umum (Wajib)</option>
                                <option value="Pilihan">Pilihan</option>
                                <option value="Muatan Lokal">Muatan Lokal</option>
                            </select>
                        </div>
                    </div>
                    <div class="pt-3 flex justify-end gap-2">
                        <button type="button" onclick="document.getElementById('modalTambahMapel').classList.add('hidden')" class="px-4 py-2 rounded-xl text-slate-600 bg-slate-100 hover:bg-slate-200 font-bold cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl text-white bg-indigo-600 hover:bg-indigo-700 font-bold cursor-pointer">Simpan Mapel</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Edit Mapel Manual -->
        <div id="modalEditMapel" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-2 sm:p-4 overflow-y-auto hidden">
            <div class="bg-white dark:bg-slate-900 rounded-t-3xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 p-4 sm:p-6 max-w-lg w-full shadow-2xl space-y-4 max-h-[92dvh] my-auto overflow-y-auto">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="text-base font-black text-slate-900 dark:text-white">Edit Data Mata Pelajaran</h3>
                    <button type="button" onclick="document.getElementById('modalEditMapel').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 cursor-pointer">&times;</button>
                </div>
                <form id="formEditMapel" method="POST" class="space-y-4 text-xs">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Nama Mata Pelajaran *</label>
                        <input type="text" id="editMapelName" name="name" required class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Kode Mapel *</label>
                            <input type="text" id="editMapelCode" name="code" required class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 font-mono">
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Kategori Pelajaran *</label>
                            <select id="editMapelGroup" name="group" required class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                                <option value="Umum">Umum (Wajib)</option>
                                <option value="Pilihan">Pilihan</option>
                                <option value="Muatan Lokal">Muatan Lokal</option>
                            </select>
                        </div>
                    </div>
                    <div class="pt-3 flex justify-end gap-2">
                        <button type="button" onclick="document.getElementById('modalEditMapel').classList.add('hidden')" class="px-4 py-2 rounded-xl text-slate-600 bg-slate-100 hover:bg-slate-200 font-bold cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl text-white bg-amber-600 hover:bg-amber-700 font-bold cursor-pointer">Perbarui Mapel</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- TAB 6: DATA PEMBELAJARAN (MAPPING GURU-MAPEL-KELAS) -->
    @if($tab === 'pembelajaran')
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 shadow-sm space-y-5">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-2">
                <div>
                    <h2 class="text-lg font-black text-slate-900 dark:text-white">Data Pembelajaran (Mapping Rombel-Mapel-Pengampu)</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Penugasan guru mata pelajaran untuk tiap rombongan belajar (Tersinkron dengan Jadwal KBM)</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <form action="{{ route('rapor_kurnas.references.reset_and_sync_kbm') }}" method="POST" onsubmit="return confirm('PERINGATAN: Tindakan ini akan MENGHAPUS SEMUA data mapping pembelajaran lama dan MENGGANTIKANNYA secara bersih dengan 100% data jadwal KBM resmi SMAN 1 Lengkong 2026/2027 (28 guru & 22 rombel). Lanjutkan?')">
                        @csrf
                        <button type="submit" class="px-3.5 py-2 rounded-xl text-xs font-bold bg-rose-600 hover:bg-rose-700 text-white transition flex items-center gap-1.5 shadow-xs cursor-pointer" title="Hapus semua data lama dan ganti bersih sesuai jadwal KBM resmi">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            <span>Hapus & Ganti Bersih Jadwal KBM</span>
                        </button>
                    </form>
                    <form action="{{ route('rapor_kurnas.references.sync_kbm') }}" method="POST" onsubmit="return confirm('Sinkronkan seluruh pemetaan 28 guru pengampu & 22 rombel dari Jadwal KBM Resmi SMAN 1 Lengkong 2026/2027?')">
                        @csrf
                        <button type="submit" class="px-3.5 py-2 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white transition flex items-center gap-1.5 shadow-xs cursor-pointer" title="Otomatis petakan 28 guru dan 22 rombel">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                            <span>Sync Jadwal KBM Resmi</span>
                        </button>
                    </form>
                    <button type="button" onclick="document.getElementById('modalUploadKbm').classList.remove('hidden')" 
                            class="px-3.5 py-2 rounded-xl text-xs font-bold bg-amber-600 hover:bg-amber-700 text-white transition flex items-center gap-1.5 shadow-xs cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                        <span>Upload Berkas KBM</span>
                    </button>
                    <button type="button" onclick="document.getElementById('modalTambahPembelajaran').classList.remove('hidden')" 
                            class="px-3.5 py-2 rounded-xl text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white transition flex items-center gap-1.5 shadow-xs cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span>+ Tambah Mapping Manual</span>
                    </button>
                </div>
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
                            <th class="py-3 px-4 text-center">Aksi</th>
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
                                <td class="py-3 px-4 font-semibold text-slate-800 dark:text-slate-200">
                                    {{ $crs->teacher ? $crs->teacher->name : 'Belum Ditentukan' }}
                                </td>
                                <td class="py-3 px-4 text-center whitespace-nowrap">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <button type="button" 
                                                onclick="openEditPembelajaranModal({{ $crs->id }}, '{{ $crs->class_id }}', '{{ $crs->subject_id }}', '{{ $crs->teacher_id }}')" 
                                                class="px-2.5 py-1 rounded-lg text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/40 hover:bg-amber-100 font-bold text-[11px] border border-amber-200 dark:border-amber-800 transition cursor-pointer">
                                            Edit
                                        </button>
                                        <form action="{{ route('rapor_kurnas.references.destroy_manual', ['type' => 'course_class', 'id' => $crs->id]) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus mapping pembelajaran ini?')" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1 rounded-lg text-rose-600 dark:text-rose-400 bg-rose-50 dark:bg-rose-950/40 hover:bg-rose-100 font-bold text-[11px] border border-rose-200 dark:border-rose-800 transition cursor-pointer">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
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

        <!-- Modal Tambah Pembelajaran Manual -->
        <div id="modalTambahPembelajaran" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-2 sm:p-4 overflow-y-auto hidden">
            <div class="bg-white dark:bg-slate-900 rounded-t-3xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 p-4 sm:p-6 max-w-lg w-full shadow-2xl space-y-4 max-h-[92dvh] my-auto overflow-y-auto">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="text-base font-black text-slate-900 dark:text-white">Tambah Mapping Pembelajaran</h3>
                    <button type="button" onclick="document.getElementById('modalTambahPembelajaran').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 cursor-pointer">&times;</button>
                </div>
                <form action="{{ route('rapor_kurnas.references.store_manual') }}" method="POST" class="space-y-4 text-xs">
                    @csrf
                    <input type="hidden" name="type" value="course_class">
                    <div>
                        <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Rombongan Belajar / Kelas *</label>
                        <select name="class_id" required class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                            @foreach($allClasses as $c)
                                <option value="{{ $c->id }}">{{ $c->name }} (Tingkat {{ $c->grade }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Mata Pelajaran *</label>
                        <select name="subject_id" required class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                            @foreach($allSubjects as $s)
                                <option value="{{ $s->id }}">{{ $s->name }} ({{ $s->code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Guru Pengampu</label>
                        <select name="teacher_id" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                            <option value="">-- Belum Ditentukan --</option>
                            @foreach($allTeachers as $t)
                                <option value="{{ $t->id }}">{{ $t->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="pt-3 flex justify-end gap-2">
                        <button type="button" onclick="document.getElementById('modalTambahPembelajaran').classList.add('hidden')" class="px-4 py-2 rounded-xl text-slate-600 bg-slate-100 hover:bg-slate-200 font-bold cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl text-white bg-indigo-600 hover:bg-indigo-700 font-bold cursor-pointer">Simpan Mapping</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Edit Pembelajaran Manual -->
        <div id="modalEditPembelajaran" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-2 sm:p-4 overflow-y-auto hidden">
            <div class="bg-white dark:bg-slate-900 rounded-t-3xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 p-4 sm:p-6 max-w-lg w-full shadow-2xl space-y-4 max-h-[92dvh] my-auto overflow-y-auto">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="text-base font-black text-slate-900 dark:text-white">Edit Mapping Pembelajaran</h3>
                    <button type="button" onclick="document.getElementById('modalEditPembelajaran').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 cursor-pointer">&times;</button>
                </div>
                <form id="formEditPembelajaran" method="POST" class="space-y-4 text-xs">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Rombongan Belajar / Kelas *</label>
                        <select id="editPembelajaranClassId" name="class_id" required class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                            @foreach($allClasses as $c)
                                <option value="{{ $c->id }}">{{ $c->name }} (Tingkat {{ $c->grade }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Mata Pelajaran *</label>
                        <select id="editPembelajaranSubjectId" name="subject_id" required class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                            @foreach($allSubjects as $s)
                                <option value="{{ $s->id }}">{{ $s->name }} ({{ $s->code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Guru Pengampu</label>
                        <select id="editPembelajaranTeacherId" name="teacher_id" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                            <option value="">-- Belum Ditentukan --</option>
                            @foreach($allTeachers as $t)
                                <option value="{{ $t->id }}">{{ $t->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="pt-3 flex justify-end gap-2">
                        <button type="button" onclick="document.getElementById('modalEditPembelajaran').classList.add('hidden')" class="px-4 py-2 rounded-xl text-slate-600 bg-slate-100 hover:bg-slate-200 font-bold cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl text-white bg-amber-600 hover:bg-amber-700 font-bold cursor-pointer">Perbarui Mapping</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Upload Berkas Jadwal KBM -->
        <div id="modalUploadKbm" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-2 sm:p-4 overflow-y-auto hidden">
            <div class="bg-white dark:bg-slate-900 rounded-t-3xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 p-4 sm:p-6 max-w-lg w-full shadow-2xl space-y-4 max-h-[92dvh] my-auto overflow-y-auto">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <div>
                        <h3 class="text-base font-black text-slate-900 dark:text-white">Unggah Berkas Jadwal KBM</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Ekstraksi otomatis guru pengampu dan mata pelajaran</p>
                    </div>
                    <button type="button" onclick="document.getElementById('modalUploadKbm').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 cursor-pointer">&times;</button>
                </div>
                <form action="{{ route('rapor_kurnas.references.upload_kbm') }}" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
                    @csrf
                    <div class="p-4 rounded-2xl bg-indigo-50 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-800/60 text-indigo-900 dark:text-indigo-300 text-[11px] leading-relaxed">
                        💡 <strong>Format Didukung:</strong> CSV, Excel (.xlsx, .xls), atau file teks jadwal. Sistem otomatis mencocokkan kode guru (1-28), rombel (X-1 s/d XII-7), serta menstandarisasi nama mata pelajaran sesuai Kurikulum Nasional.
                    </div>
                    <div>
                        <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Pilih File Berkas KBM *</label>
                        <input type="file" name="file" required accept=".csv,.txt,.xlsx,.xls,.pdf" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>
                    <div class="pt-3 flex justify-end gap-2">
                        <button type="button" onclick="document.getElementById('modalUploadKbm').classList.add('hidden')" class="px-4 py-2 rounded-xl text-slate-600 bg-slate-100 hover:bg-slate-200 font-bold cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl text-white bg-amber-600 hover:bg-amber-700 font-bold cursor-pointer">Unggah & Proses</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- TAB 7: DATA EKSTRAKURIKULER -->
    @if($tab === 'ekskul')
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 shadow-sm space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2">
                <div>
                    <h2 class="text-lg font-black text-slate-900 dark:text-white">Data Ekstrakurikuler</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Daftar kegiatan pengembangan bakat dan minat siswa</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="document.getElementById('modalTambahEkskul').classList.remove('hidden')" 
                            class="px-3.5 py-2 rounded-xl text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white transition flex items-center gap-1.5 shadow-xs cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span>+ Tambah Ekskul Manual</span>
                    </button>
                    <a href="{{ route('rapor_kurnas.extracurriculars') }}" class="px-4 py-2 bg-emerald-600 text-white font-bold rounded-xl text-xs hover:bg-emerald-700 transition">
                        Input Nilai Ekskul &rarr;
                    </a>
                </div>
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
                        <div class="pt-2 border-t border-slate-100 dark:border-slate-800 flex items-center justify-end gap-1.5">
                            <button type="button" 
                                    onclick="openEditEkskulModal({{ $e->id }}, '{{ addslashes($e->name) }}', '{{ addslashes($e->category ?? 'Umum') }}', '{{ $e->teacher_id }}')" 
                                    class="px-2.5 py-1 rounded-lg text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/40 hover:bg-amber-100 font-bold text-[11px] border border-amber-200 dark:border-amber-800 transition cursor-pointer">
                                Edit
                            </button>
                            <form action="{{ route('rapor_kurnas.references.destroy_manual', ['type' => 'extracurricular', 'id' => $e->id]) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus ekskul {{ addslashes($e->name) }}?')" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2.5 py-1 rounded-lg text-rose-600 dark:text-rose-400 bg-rose-50 dark:bg-rose-950/40 hover:bg-rose-100 font-bold text-[11px] border border-rose-200 dark:border-rose-800 transition cursor-pointer">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Modal Tambah Ekskul Manual -->
        <div id="modalTambahEkskul" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-2 sm:p-4 overflow-y-auto hidden">
            <div class="bg-white dark:bg-slate-900 rounded-t-3xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 p-4 sm:p-6 max-w-lg w-full shadow-2xl space-y-4 max-h-[92dvh] my-auto overflow-y-auto">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="text-base font-black text-slate-900 dark:text-white">Tambah Ekstrakurikuler Manual</h3>
                    <button type="button" onclick="document.getElementById('modalTambahEkskul').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 cursor-pointer">&times;</button>
                </div>
                <form action="{{ route('rapor_kurnas.references.store_manual') }}" method="POST" class="space-y-4 text-xs">
                    @csrf
                    <input type="hidden" name="type" value="extracurricular">
                    <div>
                        <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Nama Ekstrakurikuler *</label>
                        <input type="text" name="name" required placeholder="Contoh: Paskibra, PMR, Pramuka" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>
                    <div>
                        <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Kategori</label>
                        <input type="text" name="category" placeholder="Contoh: Olahraga, Seni, Kepemimpinan" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>
                    <div>
                        <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Guru Pembina</label>
                        <select name="teacher_id" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                            <option value="">-- Belum Ditentukan --</option>
                            @foreach($allTeachers as $t)
                                <option value="{{ $t->id }}">{{ $t->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="pt-3 flex justify-end gap-2">
                        <button type="button" onclick="document.getElementById('modalTambahEkskul').classList.add('hidden')" class="px-4 py-2 rounded-xl text-slate-600 bg-slate-100 hover:bg-slate-200 font-bold cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl text-white bg-indigo-600 hover:bg-indigo-700 font-bold cursor-pointer">Simpan Ekskul</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Edit Ekskul Manual -->
        <div id="modalEditEkskul" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-2 sm:p-4 overflow-y-auto hidden">
            <div class="bg-white dark:bg-slate-900 rounded-t-3xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 p-4 sm:p-6 max-w-lg w-full shadow-2xl space-y-4 max-h-[92dvh] my-auto overflow-y-auto">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="text-base font-black text-slate-900 dark:text-white">Edit Data Ekstrakurikuler</h3>
                    <button type="button" onclick="document.getElementById('modalEditEkskul').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 cursor-pointer">&times;</button>
                </div>
                <form id="formEditEkskul" method="POST" class="space-y-4 text-xs">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Nama Ekstrakurikuler *</label>
                        <input type="text" id="editEkskulName" name="name" required class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>
                    <div>
                        <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Kategori</label>
                        <input type="text" id="editEkskulCategory" name="category" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                    </div>
                    <div>
                        <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1">Guru Pembina</label>
                        <select id="editEkskulTeacherId" name="teacher_id" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                            <option value="">-- Belum Ditentukan --</option>
                            @foreach($allTeachers as $t)
                                <option value="{{ $t->id }}">{{ $t->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="pt-3 flex justify-end gap-2">
                        <button type="button" onclick="document.getElementById('modalEditEkskul').classList.add('hidden')" class="px-4 py-2 rounded-xl text-slate-600 bg-slate-100 hover:bg-slate-200 font-bold cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl text-white bg-amber-600 hover:bg-amber-700 font-bold cursor-pointer">Perbarui Ekskul</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- TAB 8: TANGGAL RAPOR & TITIMANGSA (1:1 /tanggal_rapor e-Rapor SMA) -->
    @if($tab === 'titimangsa')
        @php
            $contohTempat = $setting->report_place ?: 'Sukabumi';
            $contohTanggal = $setting->report_date ? \Carbon\Carbon::parse($setting->report_date)->translatedFormat('d F Y') : date('d F Y');
            $contohHmLabel = rtrim($setting->headmaster_label ?: 'Kepala Sekolah', ',');
            $contohNipLabel = $setting->nip_label ?: 'NIP.';
        @endphp
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 sm:p-8 shadow-sm space-y-6">
            <div class="pb-3 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="text-lg font-black text-slate-900 dark:text-white">Data Tanggal Rapor &amp; Setting Tampilan Tanda Tangan</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Konfigurasi tempat cetak, tanggal rapor akhir &amp; PTS, label pejabat, serta posisi tanda tangan Kepala Sekolah</p>
                </div>
                <span class="px-3 py-1 rounded-full bg-indigo-50 dark:bg-indigo-950 text-indigo-700 dark:text-indigo-300 text-xs font-bold">
                    Semester {{ $setting->semester == '2' ? '2 (Genap)' : '1 (Ganjil)' }}
                </span>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <form action="{{ route('rapor_kurnas.settings.update') }}" method="POST" class="lg:col-span-7 space-y-4 text-xs">
                    @csrf
                    <input type="hidden" name="_partial_titimangsa" value="1">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1.5">Tempat Cetak Rapor</label>
                            <input type="text" name="report_place" value="{{ $setting->report_place ?: 'Sukabumi' }}" required class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 font-bold">
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1.5">Semester Ke</label>
                            <select name="semester_ordinal" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 font-bold">
                                <option value="1" {{ (int) ($setting->semester_ordinal ?: $setting->semester) === 1 ? 'selected' : '' }}>1 (Ganjil)</option>
                                <option value="2" {{ (int) ($setting->semester_ordinal ?: $setting->semester) === 2 ? 'selected' : '' }}>2 (Genap)</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1.5">Tanggal Rapor Tengah Semester (PTS)</label>
                            <input type="date" name="mid_term_report_date" value="{{ $setting->mid_term_report_date ? $setting->mid_term_report_date->format('Y-m-d') : '' }}" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1.5">Tanggal Cetak Rapor Akhir Semester</label>
                            <input type="date" name="report_date" value="{{ $setting->report_date ? $setting->report_date->format('Y-m-d') : '' }}" required class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1.5">Tulisan Kepala Sekolah</label>
                            <input type="text" name="headmaster_label" value="{{ $setting->headmaster_label ?: 'Kepala Sekolah,' }}" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        </div>
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1.5">Tulisan NIP / NIY pada TTD</label>
                            <input type="text" name="nip_label" value="{{ $setting->nip_label ?: 'NIP.' }}" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 font-mono">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="font-bold text-slate-700 dark:text-slate-300 block mb-1.5">Posisi TTD Kepala Sekolah</label>
                            <select name="headmaster_signature_position" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                                <option value="left_parallel" {{ ($setting->headmaster_signature_position ?? 'left_parallel') === 'left_parallel' ? 'selected' : '' }}>Sejajar Wali Kelas (Kiri-Kanan PPA)</option>
                                <option value="bottom_center" {{ ($setting->headmaster_signature_position ?? 'left_parallel') === 'bottom_center' ? 'selected' : '' }}>Dibawah Wali Kelas (Tengah Bawah)</option>
                            </select>
                        </div>
                        <div class="flex flex-col justify-center gap-2 pt-2">
                            <label class="flex items-center gap-2 font-semibold text-slate-700 dark:text-slate-300 cursor-pointer">
                                <input type="hidden" name="show_homeroom_name" value="0">
                                <input type="checkbox" name="show_homeroom_name" value="1" {{ ($setting->show_homeroom_name ?? true) ? 'checked' : '' }} class="rounded text-indigo-600">
                                <span>Tampilkan Nama &amp; NIP Wali Kelas</span>
                            </label>
                            <label class="flex items-center gap-2 font-semibold text-slate-700 dark:text-slate-300 cursor-pointer">
                                <input type="hidden" name="walas_empty_page_signature" value="0">
                                <input type="checkbox" name="walas_empty_page_signature" value="1" {{ $setting->walas_empty_page_signature ? 'checked' : '' }} class="rounded text-indigo-600">
                                <span>Isi TTD Validasi Wali Kelas di Halaman Kosong</span>
                            </label>
                        </div>
                    </div>

                    <div class="pt-2">
                        <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white shadow-xs cursor-pointer">
                            💾 Simpan Data Tanggal &amp; Tampilan TTD
                        </button>
                    </div>
                </form>

                <!-- Preview Contoh Tampilan TTD (1:1 /tanggal_rapor e-Rapor SMA) -->
                <div class="lg:col-span-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 gap-4 text-xs font-serif">
                    <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/50 space-y-2">
                        <div class="font-sans text-[11px] font-extrabold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">Contoh Tampilan TTD Wali Kelas</div>
                        <div class="p-4 bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-200 leading-snug">
                            <p>{{ $contohTempat }}, {{ $contohTanggal }}</p>
                            <p class="mb-10">Wali Kelas</p>
                            <p class="font-bold underline">Nama Wali Kelas</p>
                            <p>{{ $contohNipLabel }} xxxxxxxxxxxxxxxxxx</p>
                        </div>
                    </div>

                    <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/50 space-y-2">
                        <div class="font-sans text-[11px] font-extrabold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">Contoh Tampilan TTD Kepsek</div>
                        <div class="p-4 bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-200 leading-snug">
                            <p>Mengetahui</p>
                            <p class="mb-10">{{ $contohHmLabel }}</p>
                            <p class="font-bold underline">{{ $setting->headmaster_name ?: $schoolIdentity->headmaster_name }}</p>
                            <p>{{ $contohNipLabel }} {{ $setting->headmaster_nip ?: $schoolIdentity->headmaster_nip }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- TAB 9: LOGO & TTD DIGITAL (1:1 /data_logottd e-Rapor SMA 2025.1) -->
    @if($tab === 'logottd')
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 sm:p-8 shadow-sm space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-3 border-b border-slate-100 dark:border-slate-800">
                <div>
                    <h2 class="text-lg font-black text-slate-900 dark:text-white">Data Logo Sekolah, Pemda, Kop &amp; Tanda Tangan</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Unggah Logo Pemda, Logo Sekolah, Kop Sekolah (981&times;262), TTD Kepsek, Stempel Sekolah &amp; TTD Digital per Wali Kelas.</p>
                </div>
                <a href="{{ url('/master/school-identity') }}" class="px-4 py-2 bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-bold rounded-xl text-xs hover:bg-slate-200 transition">
                    Master Data Sekolah &rarr;
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5 text-xs">
                @php
                    $logoCards = [
                        ['type' => 'pemda_logo', 'title' => 'LOGO PEMDA', 'spec' => '.jpg/.png • 200 × 200 px • Maks 2 MB', 'url' => $setting->resolvedPemdaLogoUrl($schoolIdentity), 'hasCustom' => ! empty($setting->pemda_logo)],
                        ['type' => 'school_logo', 'title' => 'LOGO SEKOLAH', 'spec' => '.jpg/.png • 200 × 200 px • Maks 2 MB', 'url' => $setting->resolvedSchoolLogoUrl($schoolIdentity), 'hasCustom' => ! empty($setting->school_logo)],
                        ['type' => 'kop_image', 'title' => 'KOP SEKOLAH', 'spec' => '.jpg/.png • 981 × 262 px • Maks 2 MB', 'url' => $setting->resolvedKopImageUrl($schoolIdentity), 'hasCustom' => ! empty($setting->kop_image)],
                        ['type' => 'headmaster_signature', 'title' => 'TTD KEPALA SEKOLAH', 'spec' => '.png transparan • 325 × 175 px • Maks 2 MB', 'url' => $setting->headmaster_signature ? asset('storage/'.$setting->headmaster_signature) : null, 'hasCustom' => ! empty($setting->headmaster_signature)],
                        ['type' => 'school_stamp', 'title' => 'STEMPEL SEKOLAH', 'spec' => '.png transparan • 250 × 250 px • Maks 2 MB', 'url' => $setting->school_stamp ? asset('storage/'.$setting->school_stamp) : null, 'hasCustom' => ! empty($setting->school_stamp)],
                    ];
                @endphp
                @foreach($logoCards as $card)
                    <div class="p-5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/40 flex flex-col justify-between space-y-3">
                        <div class="space-y-2 text-center">
                            <div class="font-black text-slate-800 dark:text-white uppercase tracking-wider">{{ $card['title'] }}</div>
                            <div class="text-[10px] text-slate-400">{{ $card['spec'] }}</div>
                            <div class="flex items-center justify-center h-28 bg-white dark:bg-slate-900 rounded-xl border border-slate-200/80 dark:border-slate-700 p-2 overflow-hidden">
                                @if($card['url'])
                                    <img src="{{ $card['url'] }}" alt="{{ $card['title'] }}" class="max-h-24 max-w-full object-contain">
                                @else
                                    <span class="text-[11px] text-slate-400 font-semibold">Belum diunggah (otomatis Kop Teks)</span>
                                @endif
                            </div>
                        </div>
                        <form action="{{ route('rapor_kurnas.references.upload_logo_ttd') }}" method="POST" enctype="multipart/form-data" class="space-y-2">
                            @csrf
                            <input type="hidden" name="asset_type" value="{{ $card['type'] }}">
                            <input type="file" name="file" accept="image/png,image/jpeg" class="w-full text-[11px] text-slate-500 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:font-semibold file:bg-indigo-50 file:text-indigo-700">
                            <div class="flex items-center gap-2">
                                <button type="submit" name="action_mode" value="upload" class="flex-1 py-1.5 px-3 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-[11px] cursor-pointer">
                                    Simpan
                                </button>
                                @if($card['hasCustom'])
                                    <button type="submit" name="action_mode" value="delete" formnovalidate class="py-1.5 px-3 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-[11px] cursor-pointer">
                                        Hapus
                                    </button>
                                @endif
                            </div>
                        </form>
                    </div>
                @endforeach
            </div>

            <!-- Tabel Tanda Tangan Digital per Wali Kelas (1:1 e-Rapor /data_logottd) -->
            <div class="pt-4 border-t border-slate-100 dark:border-slate-800 space-y-3">
                <div>
                    <h3 class="text-sm font-black text-slate-800 dark:text-white">Tanda Tangan Digital Wali Kelas</h3>
                    <p class="text-[11px] text-slate-400">Unggah gambar TTD Wali Kelas (.png transparan, 322 &times; 180 px) agar otomatis tercetak pada Rapor &amp; Leger.</p>
                </div>
                <div class="overflow-x-auto rounded-2xl border border-slate-200 dark:border-slate-800">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 font-bold uppercase text-[11px]">
                            <tr>
                                <th class="py-2.5 px-4">No</th>
                                <th class="py-2.5 px-4">Rombel / Data Wali Kelas</th>
                                <th class="py-2.5 px-4 text-center">Tanda Tangan</th>
                                <th class="py-2.5 px-4">Ubah / Hapus TTD</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($homeroomClasses as $i => $hc)
                                <tr>
                                    <td class="py-2.5 px-4 text-slate-400">{{ $i + 1 }}</td>
                                    <td class="py-2.5 px-4">
                                        <div class="font-bold text-slate-800 dark:text-white">{{ $hc->name }} — {{ $hc->homeroomTeacher?->formatted_name ?: ($hc->homeroomTeacher?->name ?: 'Belum Ditentukan') }}</div>
                                        <div class="text-[11px] font-mono text-slate-400">NIP: {{ $hc->homeroomTeacher?->nip ?: '-' }}</div>
                                    </td>
                                    <td class="py-2.5 px-4 text-center">
                                        @if($hc->homeroomTeacher?->signature_path)
                                            <img src="{{ asset('storage/'.$hc->homeroomTeacher->signature_path) }}" alt="TTD Walas" class="h-10 mx-auto object-contain bg-white rounded border border-slate-200 px-1">
                                        @else
                                            <span class="text-[11px] text-slate-400 italic">Belum ada TTD</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-4">
                                        @if($hc->homeroomTeacher)
                                            <form action="{{ route('rapor_kurnas.references.upload_logo_ttd') }}" method="POST" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2">
                                                @csrf
                                                <input type="hidden" name="asset_type" value="teacher_signature">
                                                <input type="hidden" name="teacher_id" value="{{ $hc->homeroomTeacher->id }}">
                                                <input type="file" name="file" accept="image/png,image/jpeg" class="text-[11px] text-slate-500 max-w-[180px]">
                                                <button type="submit" name="action_mode" value="upload" class="px-2.5 py-1 rounded-lg bg-indigo-600 text-white font-bold text-[11px] cursor-pointer">Simpan</button>
                                                @if($hc->homeroomTeacher->signature_path)
                                                    <button type="submit" name="action_mode" value="delete" formnovalidate class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-700 font-bold text-[11px] cursor-pointer">Hapus</button>
                                                @endif
                                            </form>
                                        @else
                                            <span class="text-[11px] text-slate-400">Tetapkan Wali Kelas dahulu</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-4 text-center text-slate-400">Belum ada data kelas terdaftar.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    <!-- TAB 10: DATA KELOMPOK MAPEL (1:1 /data_kelompok e-Rapor SMA 2025.1) -->
    @if($tab === 'kelompok')
        @php $groupRegistry = $setting->resolvedSubjectGroupRegistry(); @endphp
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 sm:p-8 shadow-sm space-y-5">
            <div>
                <h2 class="text-lg font-black text-slate-900 dark:text-white">Data Kelompok Mata Pelajaran</h2>
                <p class="text-xs text-slate-500 mt-0.5">Standar penamaan kelompok mapel pada e-Rapor SMA Versi 2025.1 (Wajib, Pilihan, Peminatan, Muatan Lokal).</p>
            </div>
            <form action="{{ route('rapor_kurnas.settings.update_group_labels') }}" method="POST" class="space-y-4">
                @csrf
                <div class="overflow-x-auto rounded-2xl border border-slate-200 dark:border-slate-800">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 font-bold uppercase text-[11px]">
                            <tr>
                                <th class="py-3 px-4 w-12 text-center">No</th>
                                <th class="py-3 px-4 w-28 text-center">Kelompok</th>
                                <th class="py-3 px-4">Nama Kelompok di Rapor</th>
                                <th class="py-3 px-4 w-36 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($groupRegistry as $code => $gMeta)
                                <tr>
                                    <td class="py-2.5 px-4 text-center text-slate-400">{{ $loop->iteration }}</td>
                                    <td class="py-2.5 px-4 text-center font-black text-indigo-700 dark:text-indigo-300">{{ $code }}</td>
                                    <td class="py-2.5 px-4">
                                        <input type="text" name="groups[{{ $code }}][name]" value="{{ $gMeta['name'] }}" required class="w-full p-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs font-semibold">
                                    </td>
                                    <td class="py-2.5 px-4 text-center">
                                        <select name="groups[{{ $code }}][active]" class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs px-2.5 py-1.5 font-bold">
                                            <option value="1" {{ $gMeta['active'] ? 'selected' : '' }}>Aktif</option>
                                            <option value="0" {{ ! $gMeta['active'] ? 'selected' : '' }}>Tidak Aktif</option>
                                        </select>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold cursor-pointer">
                        💾 Simpan Kelompok Mapel
                    </button>
                </div>
            </form>
        </div>
    @endif

    <!-- TAB 11: DATA MAPPING RAPOR (1:1 /map_mapel e-Rapor SMA 2025.1) -->
    @if($tab === 'mapping')
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 sm:p-8 shadow-sm space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-black text-slate-900 dark:text-white">Data Mapping Rapor Mata Pelajaran</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Atur Nama Lokal, Kelompok Mapel, No Urut Rapor, Singkatan Leger, dan Status Transkrip.</p>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('rapor_kurnas.combined_subjects') }}" class="px-3.5 py-2 rounded-xl bg-indigo-50 text-indigo-700 font-bold text-xs border border-indigo-200">🧬 Gabung Mapel Kelas X</a>
                    <form action="{{ route('rapor_kurnas.references.sync_subjects') }}" method="POST">
                        @csrf
                        <button type="submit" class="px-3.5 py-2 rounded-xl bg-emerald-600 text-white font-bold text-xs cursor-pointer">🔄 Sinkron Mapel Master</button>
                    </form>
                </div>
            </div>

            <form action="{{ route('rapor_kurnas.settings.update_groups') }}" method="POST">
                @csrf
                <div class="overflow-x-auto rounded-2xl border border-slate-200 dark:border-slate-800">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 font-bold uppercase text-[11px]">
                            <tr>
                                <th class="py-3 px-3 w-12 text-center">No Urut</th>
                                <th class="py-3 px-3">Nama Mapel</th>
                                <th class="py-3 px-3">Nama Lokal (Cetak Rapor)</th>
                                <th class="py-3 px-3 w-40">Kelompok</th>
                                <th class="py-3 px-3 w-28">Singkat (Leger)</th>
                                <th class="py-3 px-3 w-20 text-center">Transkrip</th>
                                <th class="py-3 px-3 w-16 text-center">Aktif</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach($subjectGroups as $idx => $sg)
                                <tr>
                                    <td class="py-2 px-3 text-center">
                                        <input type="hidden" name="mappings[{{ $idx }}][id]" value="{{ $sg->id }}">
                                        <input type="number" name="mappings[{{ $idx }}][order_number]" value="{{ $sg->order_number }}" class="w-14 text-center rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 py-1 font-bold">
                                    </td>
                                    <td class="py-2 px-3 font-bold text-slate-800 dark:text-white">{{ $sg->subject->name ?? '-' }}</td>
                                    <td class="py-2 px-3">
                                        <input type="text" name="mappings[{{ $idx }}][display_name]" value="{{ $sg->display_name ?? $sg->subject->name }}" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-2.5 py-1">
                                    </td>
                                    <td class="py-2 px-3">
                                        <select name="mappings[{{ $idx }}][group_type]" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-2 py-1 font-semibold">
                                            @foreach($setting->resolvedSubjectGroupRegistry() as $gCode => $gMeta)
                                                <option value="{{ $gCode }}" {{ $sg->group_type === $gCode ? 'selected' : '' }}>{{ $gCode }} ({{ $gMeta['name'] }})</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="py-2 px-3">
                                        <input type="text" name="mappings[{{ $idx }}][short_name]" value="{{ $sg->short_name ?? ($sg->subject->code ?? '') }}" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-2 py-1 font-mono uppercase">
                                    </td>
                                    <td class="py-2 px-3 text-center">
                                        <input type="hidden" name="mappings[{{ $idx }}][is_transcript]" value="0">
                                        <input type="checkbox" name="mappings[{{ $idx }}][is_transcript]" value="1" {{ ($sg->is_transcript ?? true) ? 'checked' : '' }} class="rounded text-indigo-600">
                                    </td>
                                    <td class="py-2 px-3 text-center">
                                        <input type="hidden" name="mappings[{{ $idx }}][is_active]" value="0">
                                        <input type="checkbox" name="mappings[{{ $idx }}][is_active]" value="1" {{ ($sg->is_active ?? true) ? 'checked' : '' }} class="rounded text-emerald-600">
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="pt-4 flex justify-end">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold cursor-pointer">
                        💾 Simpan Perubahan Mapping Rapor
                    </button>
                </div>
            </form>
        </div>
    @endif

    <!-- TAB 12: FOTO SISWA (1:1 /foto_siswa e-Rapor SMA 2025.1) -->
    @if($tab === 'fotosiswa')
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 sm:p-8 shadow-sm space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h2 class="text-lg font-black text-slate-900 dark:text-white">Foto Resmi Peserta Didik (Pas Foto 3&times;4)</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Foto siswa ditampilkan pada Halaman Identitas Siswa, SKL, Transkrip Nilai, dan Buku Induk.</p>
                </div>
                <form action="{{ route('rapor_kurnas.references') }}" method="GET" class="flex items-center gap-2">
                    <input type="hidden" name="tab" value="fotosiswa">
                    <select name="class_id" onchange="this.form.submit()" class="text-xs px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800">
                        <option value="">Semua Rombel</option>
                        @foreach($allClasses as $c)
                            <option value="{{ $c->id }}" {{ request('class_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
            <div class="overflow-x-auto rounded-2xl border border-slate-200 dark:border-slate-800">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 font-bold uppercase text-[11px]">
                        <tr>
                            <th class="py-3 px-4 w-12">No</th>
                            <th class="py-3 px-4">Nama Siswa / NISN</th>
                            <th class="py-3 px-4 text-center">Foto Siswa</th>
                            <th class="py-3 px-4">Ubah Foto</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($students as $idx => $s)
                            <tr>
                                <td class="py-2.5 px-4 text-slate-400">{{ $students->firstItem() + $idx }}</td>
                                <td class="py-2.5 px-4">
                                    <div class="font-bold text-slate-800 dark:text-white">{{ $s->name }}</div>
                                    <div class="text-[11px] font-mono text-slate-400">{{ $s->nisn ?: '-' }} &bull; {{ $s->schoolClass?->name ?? '-' }}</div>
                                </td>
                                <td class="py-2.5 px-4 text-center">
                                    @if($s->photo)
                                        <img src="{{ asset('storage/'.$s->photo) }}" alt="{{ $s->name }}" class="w-12 h-16 object-cover rounded-lg mx-auto border border-slate-200">
                                    @else
                                        <span class="text-[11px] text-slate-400">Belum ada foto</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-4">
                                    <form action="{{ route('rapor_kurnas.references.upload_student_photo', $s->id) }}" method="POST" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        <input type="file" name="photo" accept="image/png,image/jpeg" class="text-[11px] text-slate-500 max-w-[180px]">
                                        <button type="submit" name="action_mode" value="upload" class="px-2.5 py-1 rounded-lg bg-indigo-600 text-white font-bold text-[11px] cursor-pointer">Upload</button>
                                        @if($s->photo)
                                            <button type="submit" name="action_mode" value="delete" formnovalidate class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-700 font-bold text-[11px] cursor-pointer">Hapus</button>
                                        @endif
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-6 text-center text-slate-400">Belum ada data siswa.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $students->links() }}</div>
        </div>
    @endif
</div>

<!-- Modal Anggota Kelas -->
<div id="modalAnggotaKelas" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-2 sm:p-4 overflow-y-auto hidden">
    <div class="bg-white dark:bg-slate-900 rounded-t-3xl sm:rounded-3xl border border-slate-200 dark:border-slate-800 p-4 sm:p-6 max-w-xl w-full max-h-[92dvh] my-auto flex flex-col overflow-hidden shadow-2xl space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
            <h3 id="classMembersTitle" class="text-base font-black text-slate-900 dark:text-white">Daftar Anggota Rombel</h3>
            <button type="button" onclick="document.getElementById('modalAnggotaKelas').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 font-bold text-lg cursor-pointer">&times;</button>
        </div>
        <div id="classMembersBody" class="max-h-[60vh] overflow-y-auto text-xs space-y-1.5"></div>
    </div>
</div>

<script>
    function openEditGuruModal(id, name, prefix, suffix, employmentType, nip, nuptk, gender) {
        document.getElementById('formEditGuru').action = '/rapor-kurnas/references/teacher/' + id;
        document.getElementById('editGuruPrefix').value = prefix || '';
        document.getElementById('editGuruSuffix').value = suffix || '';
        document.getElementById('editGuruType').value = employmentType || 'Guru';
        document.getElementById('editGuruName').value = name || '';
        document.getElementById('editGuruNip').value = nip || '';
        document.getElementById('editGuruNuptk').value = nuptk || '';
        document.getElementById('editGuruGender').value = gender || 'L';
        document.getElementById('modalEditGuru').classList.remove('hidden');
    }

    function openStudentDetailModal(st) {
        document.getElementById('formPelengkapSiswa').action = '/rapor-kurnas/references/student-complement/' + st.id;
        document.getElementById('pelengkapSiswaHeader').textContent = 'Detail & Pelengkap: ' + (st.name || '');
        document.getElementById('pelengkapSiswaSub').textContent = 'Kelas: ' + (st.class_name || '-') + ' | NIS: ' + (st.nis || '-') + ' | NISN: ' + (st.nisn || '-');
        document.getElementById('compBirthPlace').value = st.birth_place || '';
        document.getElementById('compBirthDate').value = st.birth_date || '';
        document.getElementById('compReligion').value = st.religion || '';
        document.getElementById('compNik').value = st.nik || '';
        document.getElementById('compLivingWith').value = st.living_with || '';
        document.getElementById('compChildOrder').value = st.child_order || '';
        document.getElementById('compAdmissionDate').value = st.admission_date || '';
        document.getElementById('compAdmissionClass').value = st.admission_class || '';
        document.getElementById('compPrevSchool').value = st.previous_school || '';
        document.getElementById('compAddress').value = st.address || '';
        document.getElementById('compPhone').value = st.phone || '';
        document.getElementById('compFatherName').value = st.father_name || '';
        document.getElementById('compFatherOcc').value = st.father_occupation || '';
        document.getElementById('compMotherName').value = st.mother_name || '';
        document.getElementById('compMotherOcc').value = st.mother_occupation || '';
        document.getElementById('compParentAddress').value = st.parent_address || '';
        document.getElementById('compGuardianName').value = st.guardian_name || '';
        document.getElementById('compGuardianPhone').value = st.guardian_phone || '';
        document.getElementById('compGuardianOcc').value = st.guardian_occupation || '';
        document.getElementById('modalPelengkapSiswa').classList.remove('hidden');
    }

    function openClassMembersModal(className, students) {
        document.getElementById('classMembersTitle').textContent = 'Anggota Rombel: ' + className + ' (' + students.length + ' Siswa)';
        const body = document.getElementById('classMembersBody');
        body.innerHTML = '';
        if (!students.length) {
            body.innerHTML = '<div class="py-6 text-center text-slate-400">Belum ada anggota rombel.</div>';
        } else {
            students.forEach((st, idx) => {
                const row = document.createElement('div');
                row.className = 'flex items-center justify-between p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700';
                const left = document.createElement('span');
                left.className = 'font-bold text-slate-800 dark:text-white';
                left.textContent = (idx + 1) + '. ' + st.name;
                const right = document.createElement('span');
                right.className = 'text-[11px] font-mono text-slate-500';
                right.textContent = 'NISN: ' + (st.nisn || '-') + ' | ' + (st.gender || '-');
                row.appendChild(left);
                row.appendChild(right);
                body.appendChild(row);
            });
        }
        document.getElementById('modalAnggotaKelas').classList.remove('hidden');
    }

    function openEditSiswaModal(id, name, nisn, nis, gender, classId) {
        document.getElementById('formEditSiswa').action = '/rapor-kurnas/references/student/' + id;
        document.getElementById('editSiswaName').value = name || '';
        document.getElementById('editSiswaNisn').value = nisn || '';
        document.getElementById('editSiswaNis').value = nis || '';
        document.getElementById('editSiswaGender').value = gender || 'L';
        document.getElementById('editSiswaClassId').value = classId || '';
        document.getElementById('modalEditSiswa').classList.remove('hidden');
    }

    function openEditKelasModal(id, name, grade, homeroomTeacherId) {
        document.getElementById('formEditKelas').action = '/rapor-kurnas/references/school_class/' + id;
        document.getElementById('editKelasName').value = name || '';
        document.getElementById('editKelasGrade').value = grade || 'X';
        document.getElementById('editKelasHomeroomTeacherId').value = homeroomTeacherId || '';
        document.getElementById('modalEditKelas').classList.remove('hidden');
    }

    function openEditMapelModal(id, name, code, group) {
        document.getElementById('formEditMapel').action = '/rapor-kurnas/references/subject/' + id;
        document.getElementById('editMapelName').value = name || '';
        document.getElementById('editMapelCode').value = code || '';
        document.getElementById('editMapelGroup').value = group || 'Umum';
        document.getElementById('modalEditMapel').classList.remove('hidden');
    }

    function openEditPembelajaranModal(id, classId, subjectId, teacherId) {
        document.getElementById('formEditPembelajaran').action = '/rapor-kurnas/references/course_class/' + id;
        document.getElementById('editPembelajaranClassId').value = classId || '';
        document.getElementById('editPembelajaranSubjectId').value = subjectId || '';
        document.getElementById('editPembelajaranTeacherId').value = teacherId || '';
        document.getElementById('modalEditPembelajaran').classList.remove('hidden');
    }

    function openEditEkskulModal(id, name, category, teacherId) {
        document.getElementById('formEditEkskul').action = '/rapor-kurnas/references/extracurricular/' + id;
        document.getElementById('editEkskulName').value = name || '';
        document.getElementById('editEkskulCategory').value = category || 'Umum';
        document.getElementById('editEkskulTeacherId').value = teacherId || '';
        document.getElementById('modalEditEkskul').classList.remove('hidden');
    }
</script>
@endsection
