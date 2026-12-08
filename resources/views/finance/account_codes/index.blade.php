@extends('layouts.app')

@section('title', 'Katalog Kode Rekening BOS & RKAS (Permendikdasmen 8/2025)')

@section('content')
<div class="space-y-6">
    @include('tu.partials.nav')

    <!-- Top Banner -->
    <div class="bg-gradient-to-r from-emerald-950 via-teal-900 to-slate-900 rounded-3xl p-6 sm:p-8 text-white shadow-xl relative overflow-hidden">
        <div class="absolute -right-12 -bottom-12 w-64 h-64 rounded-full bg-emerald-500/10 blur-2xl"></div>
        <div class="absolute right-24 top-0 w-36 h-36 rounded-full bg-teal-400/10 blur-xl"></div>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="space-y-2">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-500/20 text-emerald-200 border border-emerald-400/30 text-xs font-semibold">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    Permendikdasmen No. 8 Tahun 2025 &bull; Kepmendagri 900.1.15.5 ({{ $totalCount }} Akun di Database)
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Katalog Kode Rekening BOS, Program 8 SNP &amp; Kegiatan RKAS</h1>
                <p class="text-emerald-100/85 text-xs sm:text-sm max-w-3xl leading-relaxed">
                    Referensi resmi pemetaan kode rekening pembelanjaan BOSP/BOS, Belanja Operasi (<code class="px-1.5 py-0.5 bg-white/10 rounded">5.1.02</code>), Belanja Modal (<code class="px-1.5 py-0.5 bg-white/10 rounded">5.2</code>), 8 Standar Nasional Pendidikan, serta kode kegiatan ARKAS 4.x SMA Negeri 1 Lengkong.
                </p>
                <div class="pt-2 flex flex-wrap items-center gap-2 text-[11px] font-semibold">
                    <span class="px-2.5 py-1 rounded-lg bg-white/10 text-white border border-white/10">Total: {{ $totalCount }} Kode</span>
                    <span class="px-2.5 py-1 rounded-lg bg-blue-500/25 text-blue-100 border border-blue-400/30">Belanja Operasi (5.1.02): {{ $operasiCount }}</span>
                    <span class="px-2.5 py-1 rounded-lg bg-purple-500/25 text-purple-100 border border-purple-400/30">Belanja Modal (5.2): {{ $modalCount }}</span>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a href="{{ route('finance.budgets.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2.5 bg-white/10 hover:bg-white/20 text-white text-xs font-bold rounded-xl border border-white/15 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    Anggaran RKAS
                </a>
                <a href="{{ route('finance.bku.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2.5 bg-white/10 hover:bg-white/20 text-white text-xs font-bold rounded-xl border border-white/15 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                    BKU Keuangan
                </a>
                <button type="button" onclick="openAddRkasModal()" class="inline-flex items-center gap-1.5 px-4 py-2.5 bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-extrabold rounded-xl shadow-lg shadow-emerald-950/30 transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                    Tambah Kode ke DB
                </button>
            </div>
        </div>
    </div>

    @if(session('success'))
    <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center justify-between gap-3">
        <span>{{ session('success') }}</span>
    </div>
    @endif

    @if($errors->any())
    <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
        <p class="font-bold">Gagal menyimpan kode rekening baru:</p>
        <ul class="list-disc list-inside">
            @foreach($errors->all() as $err)
            <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <!-- Highlights Ketentuan BOSP Terbaru (Permendikdasmen 8/2025) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5">
        @php
            $toneClasses = [
                'emerald' => 'bg-emerald-50/80 border-emerald-200 text-emerald-900 [&_.rule-badge]:bg-emerald-600 [&_.rule-badge]:text-white',
                'amber' => 'bg-amber-50/80 border-amber-200 text-amber-900 [&_.rule-badge]:bg-amber-600 [&_.rule-badge]:text-white',
                'rose' => 'bg-rose-50/80 border-rose-200 text-rose-900 [&_.rule-badge]:bg-rose-600 [&_.rule-badge]:text-white',
                'indigo' => 'bg-indigo-50/80 border-indigo-200 text-indigo-900 [&_.rule-badge]:bg-indigo-600 [&_.rule-badge]:text-white',
            ];
        @endphp
        @foreach($regulationHighlights as $hl)
        @php $toneClass = $toneClasses[$hl['tone']] ?? $toneClasses['indigo']; @endphp
        <div class="rounded-2xl border p-4 shadow-2xs {{ $toneClass }}">
            <div class="flex items-start justify-between gap-2 mb-1.5">
                <h2 class="text-xs font-extrabold leading-snug">{{ $hl['title'] }}</h2>
            </div>
            <span class="rule-badge inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold mb-2">{{ $hl['rule'] }}</span>
            <p class="text-[11px] leading-relaxed opacity-85">{{ $hl['detail'] }}</p>
        </div>
        @endforeach
    </div>

    <!-- Filter Panel & Tabs 8 SNP -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-2xs p-4 sm:p-5 space-y-4">
        <form method="GET" action="{{ route('finance.account-codes.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
            <div class="md:col-span-5">
                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Cari Kode / Nama Akun / Kegiatan RKAS / BOSP</label>
                <div class="relative">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    <input type="text" name="q" value="{{ $q }}" placeholder="Ketik misal: buku, 5.1.02, listrik, honor, laptop, akreditasi, P5..." class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 focus:bg-white outline-hidden">
                </div>
            </div>

            <div class="md:col-span-3">
                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Standar Nasional (8 SNP)</label>
                <select name="category" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:ring-2 focus:ring-emerald-500 outline-hidden">
                    <option value="ALL" {{ $category === 'ALL' ? 'selected' : '' }}>Semua 8 Standar SNP</option>
                    @foreach($categories as $snpKey => $snpLabel)
                    <option value="{{ $snpKey }}" {{ $category === $snpKey ? 'selected' : '' }}>{{ $snpLabel }}</option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1">Jenis Belanja</label>
                <select name="expenditure_type" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:ring-2 focus:ring-emerald-500 outline-hidden">
                    <option value="ALL" {{ $expenditureType === 'ALL' ? 'selected' : '' }}>Semua (5.1 &amp; 5.2)</option>
                    <option value="Belanja Operasi" {{ $expenditureType === 'Belanja Operasi' ? 'selected' : '' }}>Belanja Operasi (5.1)</option>
                    <option value="Belanja Modal" {{ $expenditureType === 'Belanja Modal' ? 'selected' : '' }}>Belanja Modal (5.2)</option>
                </select>
            </div>

            <div class="md:col-span-2 flex items-center gap-2">
                <button type="submit" class="flex-1 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-xs transition cursor-pointer">
                    Terapkan
                </button>
                @if($q !== '' || $category !== 'ALL' || $expenditureType !== 'ALL')
                <a href="{{ route('finance.account-codes.index') }}" class="px-3 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition">
                    Reset
                </a>
                @endif
            </div>
        </form>

        <!-- Quick Filter Pills -->
        <div class="flex items-center gap-1.5 overflow-x-auto pb-1 text-xs font-semibold">
            <a href="{{ route('finance.account-codes.index', ['category' => 'ALL', 'expenditure_type' => $expenditureType, 'q' => $q]) }}"
               class="px-3 py-1.5 rounded-xl border whitespace-nowrap transition {{ $category === 'ALL' ? 'bg-emerald-600 text-white border-emerald-600 shadow-2xs' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100' }}">
                Semua SNP ({{ $totalCount }})
            </a>
            @foreach($categories as $snpKey => $snpLabel)
            <a href="{{ route('finance.account-codes.index', ['category' => $snpKey, 'expenditure_type' => $expenditureType, 'q' => $q]) }}"
               class="px-3 py-1.5 rounded-xl border whitespace-nowrap transition {{ $category === $snpKey ? 'bg-emerald-600 text-white border-emerald-600 shadow-2xs' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100' }}">
                {{ $snpLabel }}
            </a>
            @endforeach
        </div>
    </div>

    <!-- Table Result -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50/70 flex flex-wrap items-center justify-between gap-2">
            <p class="text-xs font-bold text-slate-700">
                Menampilkan <span class="text-emerald-700">{{ count($items) }}</span> kode rekening BOS / RKAS
                @if($category !== 'ALL') &bull; SNP: <span class="text-slate-900">{{ $category }}</span> @endif
                @if($expenditureType !== 'ALL') &bull; Jenis: <span class="text-slate-900">{{ $expenditureType }}</span> @endif
            </p>
            <span class="text-[11px] font-medium text-slate-500">Klik tombol salin untuk menempelkan kode rekening ke RKAS / BKU / Kuitansi</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-600 uppercase tracking-wider">
                        <th class="py-3 px-4 w-48">Kode Rekening</th>
                        <th class="py-3 px-4 w-32">Jenis Belanja</th>
                        <th class="py-3 px-4">Akun &amp; Uraian Kegiatan RKAS</th>
                        <th class="py-3 px-4 w-64">Program (8 SNP) &amp; Komponen BOSP</th>
                        <th class="py-3 px-4 w-24 text-right">Salin</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($items as $item)
                    @php
                        $isModal = ($item['expenditure_type'] ?? '') === 'Belanja Modal';
                    @endphp
                    <tr class="hover:bg-emerald-50/30 transition">
                        <td class="py-3.5 px-4 align-top">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-lg font-mono text-[11px] font-bold {{ $isModal ? 'bg-purple-50 text-purple-800 border border-purple-200' : 'bg-emerald-50 text-emerald-800 border border-emerald-200' }}">
                                {{ $item['code'] }}
                            </span>
                            <div class="mt-1.5 flex flex-wrap items-center gap-1">
                                @if(!empty($item['is_bos_eligible']))
                                <span class="inline-flex px-1.5 py-0.5 rounded bg-teal-100 text-teal-800 text-[10px] font-bold">BOS/BOSP</span>
                                @endif
                                @if(!empty($item['is_custom']))
                                <span class="inline-flex px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">Custom DB</span>
                                @endif
                            </div>
                        </td>
                        <td class="py-3.5 px-4 align-top">
                            <span class="inline-flex px-2 py-0.5 rounded-md text-[10px] font-bold border {{ $isModal ? 'bg-purple-50 text-purple-700 border-purple-200' : 'bg-blue-50 text-blue-700 border-blue-200' }}">
                                {{ $item['expenditure_type'] ?? 'Belanja Operasi' }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4 align-top space-y-1">
                            <div class="font-bold text-slate-900 text-[13px]">{{ $item['activity'] }}</div>
                            <div class="text-[11px] font-semibold text-slate-600 flex flex-wrap items-center gap-1.5">
                                @if(!empty($item['activity_code']))
                                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-mono text-[10px]">Keg. {{ $item['activity_code'] }}</span>
                                @endif
                                <span>Akun: {{ $item['account_name'] ?? $item['activity'] }}</span>
                            </div>
                            @if(!empty($item['description']))
                            <p class="text-[11px] text-slate-500 leading-relaxed">{{ $item['description'] }}</p>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 align-top space-y-1">
                            <div class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 text-slate-800 text-[10px] font-bold">
                                {{ $item['snp_category'] ?? $item['category'] }}
                            </div>
                            <div class="text-[11px] font-semibold text-slate-700 leading-snug">{{ $item['program'] }}</div>
                            @if(!empty($item['bosp_component']))
                            <div class="text-[10px] font-medium text-emerald-700">Komponen: {{ $item['bosp_component'] }}</div>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 align-top text-right">
                            <button type="button" onclick="copyRkasCode('{{ e($item['code']) }}', this)" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-emerald-600 hover:text-white text-slate-700 text-[11px] font-bold transition cursor-pointer">
                                Salin
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="py-12 px-4 text-center text-slate-500 text-xs">
                            Tidak ada kode rekening yang cocok dengan pencarian Anda. Silakan ubah kata kunci atau tambahkan kode baru ke database.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah Kode Rekening RKAS / BOS ke Database -->
<div id="modal-add-rkas-code" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-2xl overflow-hidden border border-slate-200">
        <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between">
            <div>
                <h3 class="text-sm font-extrabold">Tambah Kode Rekening BOS &amp; Kegiatan RKAS ke Database</h3>
                <p class="text-[11px] text-slate-300">Entri tersimpan permanen di tabel <code class="text-emerald-300">rkas_account_codes</code> dan muncul di seluruh modal input keuangan.</p>
            </div>
            <button type="button" onclick="closeAddRkasModal()" class="p-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-white transition cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>

        <form method="POST" action="{{ route('finance.account-codes.store') }}" class="p-6 space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kode Rekening Belanja *</label>
                    <input type="text" name="code" required placeholder="Contoh: 5.1.02.01.01.0055" class="w-full px-3.5 py-2 border border-slate-200 rounded-xl text-xs font-mono focus:ring-2 focus:ring-emerald-500 outline-hidden">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Jenis Belanja *</label>
                    <select name="expenditure_type" required class="w-full px-3.5 py-2 border border-slate-200 rounded-xl text-xs font-semibold focus:ring-2 focus:ring-emerald-500 outline-hidden">
                        <option value="Belanja Operasi">Belanja Operasi (5.1.02)</option>
                        <option value="Belanja Modal">Belanja Modal (5.2)</option>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Akun Rekening (Kepmendagri 900.1.15.5) *</label>
                    <input type="text" name="account_name" required placeholder="Contoh: Belanja Alat/Bahan untuk Kegiatan Kantor- Bahan Cetak" class="w-full px-3.5 py-2 border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-emerald-500 outline-hidden">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kategori 8 SNP *</label>
                    <select name="snp_category" required onchange="syncProgramFromSnp(this.value)" class="w-full px-3.5 py-2 border border-slate-200 rounded-xl text-xs font-semibold focus:ring-2 focus:ring-emerald-500 outline-hidden">
                        @foreach($categories as $snpKey => $snpLabel)
                        <option value="{{ $snpKey }}">{{ $snpLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kode Kegiatan ARKAS</label>
                    <input type="text" name="activity_code" placeholder="Contoh: 06.05.08" class="w-full px-3.5 py-2 border border-slate-200 rounded-xl text-xs font-mono focus:ring-2 focus:ring-emerald-500 outline-hidden">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Program SNP *</label>
                    <input type="text" id="modal_program_name" name="program_name" required value="Program Standar Kompetensi Lulusan" class="w-full px-3.5 py-2 border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-emerald-500 outline-hidden">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Uraian Kegiatan RKAS *</label>
                    <input type="text" name="activity_name" required placeholder="Contoh: Pelaksanaan Uji Kompetensi / Asesmen Bakat Minat Siswa" class="w-full px-3.5 py-2 border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-emerald-500 outline-hidden">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Komponen Penggunaan BOSP (Permendikdasmen 8/2025)</label>
                    <input type="text" name="bosp_component" placeholder="Contoh: Pelaksanaan Evaluasi/Asesmen Pembelajaran dan Bermain" class="w-full px-3.5 py-2 border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-emerald-500 outline-hidden">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Keterangan / Contoh Barang &amp; Jasa</label>
                    <textarea name="description" rows="2" placeholder="Penjelasan singkat item pembelanjaan BOS..." class="w-full px-3.5 py-2 border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-emerald-500 outline-hidden"></textarea>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="closeAddRkasModal()" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition cursor-pointer">Simpan ke Database</button>
            </div>
        </form>
    </div>
</div>

<script>
const snpProgramMap = {
    'SKL': 'Program Standar Kompetensi Lulusan',
    'Standar Isi': 'Program Pengembangan Standar Isi',
    'Standar Proses': 'Program Pengembangan Standar Proses',
    'Standar Penilaian': 'Program Pengembangan Standar Penilaian Pendidikan',
    'Standar PTK': 'Program Pengembangan Pendidik dan Tenaga Kependidikan',
    'Standar Sarpras': 'Program Pengembangan Sarana dan Prasarana Sekolah',
    'Standar Pengelolaan': 'Program Pengembangan Standar Pengelolaan',
    'Standar Pembiayaan': 'Program Pengembangan dan Implementasi Sistem Pembiayaan'
};

function syncProgramFromSnp(snpKey) {
    const input = document.getElementById('modal_program_name');
    if (input && snpProgramMap[snpKey]) {
        input.value = snpProgramMap[snpKey];
    }
}

function openAddRkasModal() {
    const modal = document.getElementById('modal-add-rkas-code');
    if (modal) {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }
}

function closeAddRkasModal() {
    const modal = document.getElementById('modal-add-rkas-code');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
}

function copyRkasCode(code, btn) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(code).then(() => {
            const orig = btn.innerText;
            btn.innerText = 'Tersalin!';
            btn.classList.add('bg-emerald-600', 'text-white');
            setTimeout(() => {
                btn.innerText = orig;
                btn.classList.remove('bg-emerald-600', 'text-white');
            }, 1200);
        });
    }
}
</script>
@endsection
