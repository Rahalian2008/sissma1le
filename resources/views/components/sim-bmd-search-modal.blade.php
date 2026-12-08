{{-- Modal Pencarian & Entri Katalog SIPD e-BMD Jawa Barat (Permendagri No. 108/2016 & 47/2021) --}}
@props([
    'triggerId' => 'btn-open-sim-bmd-modal',
    'targetNameId' => 'field-good-name',
    'targetCodeId' => 'field-sim-bmd-code',
    'targetKibId' => 'field-kib-type',
    'targetUnitId' => 'field-unit',
    'presetSelectId' => 'preset-sim-bmd',
])

<div id="sim-bmd-modal" class="fixed inset-0 hidden overflow-y-auto" style="z-index: 999999 !important;" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <!-- Backdrop -->
    <div class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm transition-opacity" style="z-index: 999998 !important;" onclick="closeSimBmdModal()"></div>

    <div class="flex min-h-full items-center justify-center p-3 sm:p-4 text-center relative" style="z-index: 999999 !important;">
        <div class="relative transform overflow-hidden rounded-3xl bg-white dark:bg-slate-900 text-left shadow-2xl transition-all w-full max-w-4xl border border-slate-200 dark:border-slate-700">
            <!-- Modal Header -->
            <div class="p-5 bg-gradient-to-r from-blue-700 via-indigo-700 to-blue-800 text-white flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-white/10 flex items-center justify-center backdrop-blur-sm border border-white/20 shrink-0">
                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                        </svg>
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-base font-bold tracking-tight">Katalog Kode Barang SIPD e-BMD</h3>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-400/20 text-emerald-200 border border-emerald-400/30">Permendagri 108/2016 &amp; 47/2021</span>
                        </div>
                        <p class="text-xs text-blue-100/90 mt-0.5">Database Lengkap Kodefikasi BMD &amp; Persediaan Satuan Pendidikan SMA</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="toggleSimBmdQuickAdd()" class="px-3 py-1.5 bg-emerald-500/90 hover:bg-emerald-500 text-white text-xs font-bold rounded-xl border border-emerald-300/30 transition cursor-pointer flex items-center gap-1" title="Tambahkan kode barang baru permanen ke database katalog">
                        <span>+ Simpan ke DB</span>
                    </button>
                    <button type="button" onclick="useManualSimBmdEntry()" class="px-3 py-1.5 bg-white/15 hover:bg-white/25 text-white text-xs font-semibold rounded-xl border border-white/20 transition cursor-pointer flex items-center gap-1.5" title="Ketik kode dan nama barang secara manual">
                        <span>✍️ Manual</span>
                    </button>
                    <button type="button" onclick="closeSimBmdModal()" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
            </div>

            <!-- Inline Quick-Add Kode Baru ke Database -->
            <div id="sim-bmd-quick-add-box" class="hidden p-4 bg-emerald-50/90 dark:bg-emerald-950/40 border-b border-emerald-200 dark:border-emerald-800 space-y-3 text-xs">
                <div class="flex items-center justify-between">
                    <div class="font-bold text-emerald-900 dark:text-emerald-200 flex items-center gap-1.5">
                        <span>➕ Tambah Kode Barang Baru ke Database Katalog SIPD e-BMD</span>
                    </div>
                    <button type="button" onclick="toggleSimBmdQuickAdd(false)" class="text-emerald-700 dark:text-emerald-300 font-bold hover:underline cursor-pointer">Tutup</button>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-6 gap-2.5">
                    <div class="sm:col-span-2">
                        <input type="text" id="quick-bmd-code" placeholder="Kode (cth: 1.3.2.10.01.02.099)" class="w-full px-3 py-2 bg-white dark:bg-slate-800 border border-emerald-300 dark:border-emerald-700 rounded-xl font-mono text-xs text-slate-900 dark:text-white">
                    </div>
                    <div class="sm:col-span-2">
                        <input type="text" id="quick-bmd-name" placeholder="Nama Barang Inventaris" class="w-full px-3 py-2 bg-white dark:bg-slate-800 border border-emerald-300 dark:border-emerald-700 rounded-xl text-xs text-slate-900 dark:text-white">
                    </div>
                    <div>
                        <select id="quick-bmd-kib" class="w-full px-3 py-2 bg-white dark:bg-slate-800 border border-emerald-300 dark:border-emerald-700 rounded-xl text-xs text-slate-900 dark:text-white">
                            <option value="B">KIB B</option>
                            <option value="A">KIB A</option>
                            <option value="C">KIB C</option>
                            <option value="D">KIB D</option>
                            <option value="E">KIB E</option>
                            <option value="F">KIB F</option>
                            <option value="BHP">BHP (1.1.7)</option>
                        </select>
                    </div>
                    <div>
                        <input type="text" id="quick-bmd-unit" value="Unit" placeholder="Satuan" class="w-full px-3 py-2 bg-white dark:bg-slate-800 border border-emerald-300 dark:border-emerald-700 rounded-xl text-xs text-slate-900 dark:text-white">
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-6 gap-2.5 items-center">
                    <div class="sm:col-span-2">
                        <input type="text" id="quick-bmd-category" value="TIK & Komputer" placeholder="Kategori Barang" class="w-full px-3 py-2 bg-white dark:bg-slate-800 border border-emerald-300 dark:border-emerald-700 rounded-xl text-xs text-slate-900 dark:text-white">
                    </div>
                    <div class="sm:col-span-3">
                        <input type="text" id="quick-bmd-spec" placeholder="Spesifikasi singkat (opsional)" class="w-full px-3 py-2 bg-white dark:bg-slate-800 border border-emerald-300 dark:border-emerald-700 rounded-xl text-xs text-slate-900 dark:text-white">
                    </div>
                    <div>
                        <button type="button" id="btn-save-quick-bmd" onclick="saveNewSimBmdToDb()" class="w-full px-3 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl shadow-xs transition cursor-pointer">
                            Simpan &amp; Pilih
                        </button>
                    </div>
                </div>
            </div>

            <!-- Modal Search & Filters -->
            <div class="p-4 bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-700 space-y-3">
                <div class="flex flex-col sm:flex-row gap-2.5">
                    <div class="relative flex-1">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        </div>
                        <input type="text" id="sim-bmd-search-input" placeholder="Cari beberapa kata (cth: laptop asus, kursi lab, mikroskop, printer epson, ac split, 1.3.2)..." class="w-full pl-10 pr-32 py-2.5 bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-slate-900 dark:text-white rounded-2xl text-xs sm:text-sm font-medium focus:outline-none focus:ring-2 focus:ring-blue-500 shadow-2xs">
                        <div class="absolute inset-y-1.5 right-1.5 flex items-center gap-1.5">
                            <button type="button" id="btn-clear-sim-bmd" onclick="clearSimBmdSearch()" class="px-2 py-1 text-[11px] font-semibold text-slate-400 hover:text-slate-700 rounded-lg hover:bg-slate-100 hidden cursor-pointer">
                                ✕
                            </button>
                            <button type="button" id="btn-online-search-sim-bmd" onclick="performOnlineSearchSimBmd()" class="px-3 py-1.5 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-bold text-xs rounded-xl shadow-xs transition flex items-center gap-1.5 cursor-pointer" title="Klasifikasi otomatis Permendagri 108/2016 & 47/2021">
                                <span id="spinner-online-sim-bmd" class="hidden animate-spin">⟳</span>
                                <span>🌐 Cari Online</span>
                            </button>
                        </div>
                    </div>
                    <div class="sm:w-52 shrink-0">
                        <select id="sim-bmd-category-filter" onchange="renderSimBmdResults()" class="w-full px-3 py-2.5 bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 rounded-2xl text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="ALL">Semua Kategori Barang</option>
                        </select>
                    </div>
                </div>

                <!-- Tabs KIB & BHP -->
                <div class="flex items-center gap-1.5 overflow-x-auto pb-1 text-xs font-semibold custom-scroll">
                    <button type="button" class="tab-kib px-3 py-1.5 rounded-xl bg-blue-600 text-white shadow-2xs transition whitespace-nowrap cursor-pointer" data-kib="ALL" onclick="filterSimBmdKib('ALL', this)">
                        Semua (<span id="kib-tab-count-ALL">0</span>)
                    </button>
                    <button type="button" class="tab-kib px-3 py-1.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 transition whitespace-nowrap cursor-pointer" data-kib="B" onclick="filterSimBmdKib('B', this)">
                        KIB B: Mesin &amp; TIK (<span id="kib-tab-count-B">0</span>)
                    </button>
                    <button type="button" class="tab-kib px-3 py-1.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 transition whitespace-nowrap cursor-pointer" data-kib="C" onclick="filterSimBmdKib('C', this)">
                        KIB C: Gedung (<span id="kib-tab-count-C">0</span>)
                    </button>
                    <button type="button" class="tab-kib px-3 py-1.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 transition whitespace-nowrap cursor-pointer" data-kib="E" onclick="filterSimBmdKib('E', this)">
                        KIB E: Buku &amp; Peraga (<span id="kib-tab-count-E">0</span>)
                    </button>
                    <button type="button" class="tab-kib px-3 py-1.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 transition whitespace-nowrap cursor-pointer" data-kib="D" onclick="filterSimBmdKib('D', this)">
                        KIB D: Jaringan (<span id="kib-tab-count-D">0</span>)
                    </button>
                    <button type="button" class="tab-kib px-3 py-1.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 transition whitespace-nowrap cursor-pointer" data-kib="A" onclick="filterSimBmdKib('A', this)">
                        KIB A: Tanah (<span id="kib-tab-count-A">0</span>)
                    </button>
                    <button type="button" class="tab-kib px-3 py-1.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 transition whitespace-nowrap cursor-pointer" data-kib="F" onclick="filterSimBmdKib('F', this)">
                        KIB F: KDP (<span id="kib-tab-count-F">0</span>)
                    </button>
                    <button type="button" class="tab-kib px-3 py-1.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 transition whitespace-nowrap cursor-pointer" data-kib="BHP" onclick="filterSimBmdKib('BHP', this)">
                        BHP: 1.1.7 (<span id="kib-tab-count-BHP">0</span>)
                    </button>
                </div>
            </div>

            <!-- Results Counter & Info -->
            <div class="px-5 py-2 bg-slate-100/70 dark:bg-slate-800 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between text-[11px] text-slate-600 dark:text-slate-300">
                <div id="sim-bmd-count-info">
                    Ditemukan <span class="font-bold text-slate-900 dark:text-white" id="sim-bmd-total-count">0</span> kode barang inventaris sekolah (tersimpan di database)
                </div>
                <div class="text-slate-400 hidden sm:block">
                    Klik <span class="text-blue-600 dark:text-blue-400 font-semibold">"Pilih Kode"</span> untuk langsung mengisi formulir
                </div>
            </div>

            <!-- Results List -->
            <div id="sim-bmd-results-container" class="max-h-[380px] overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800 p-2 text-xs">
                <!-- Dynamically populated via JS -->
            </div>

            <!-- Modal Footer -->
            <div class="p-3.5 bg-slate-50 dark:bg-slate-800/80 border-t border-slate-200 dark:border-slate-700 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
                <span class="text-slate-400 text-[11px]">Standar Permendagri No. 108/2016, Permendagri No. 47/2021 &amp; SIPD e-BMD Jawa Barat</span>
                <div class="flex items-center gap-2 w-full sm:w-auto justify-end">
                    <button type="button" onclick="toggleSimBmdQuickAdd(true)" class="px-3.5 py-2 bg-emerald-50 hover:bg-emerald-100 border border-emerald-300 text-emerald-800 font-bold rounded-xl transition flex items-center gap-1.5 cursor-pointer">
                        <span>+ Tambah Kode ke DB</span>
                    </button>
                    <button type="button" onclick="useManualSimBmdEntry()" class="px-3.5 py-2 bg-amber-50 hover:bg-amber-100 border border-amber-300 text-amber-800 font-bold rounded-xl transition flex items-center gap-1.5 cursor-pointer">
                        <span>✍️ Isi Manual</span>
                    </button>
                    <button type="button" onclick="closeSimBmdModal()" class="px-4 py-2 bg-white dark:bg-slate-900 hover:bg-slate-100 border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-semibold rounded-xl transition cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
window.simBmdCatalogData = @json(\App\Services\SipdBmdService::searchCodes(null, null, 1000));
window.simBmdFilteredList = [];
window.activeSimBmdKib = 'ALL';
window.simBmdConfig = {
    targetNameId: '{{ $targetNameId }}',
    targetCodeId: '{{ $targetCodeId }}',
    targetKibId: '{{ $targetKibId }}',
    targetUnitId: '{{ $targetUnitId }}',
    presetSelectId: '{{ $presetSelectId }}'
};

function escapeSimBmdHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function refreshSimBmdCountsAndCategories() {
    const counts = { ALL: 0, A: 0, B: 0, C: 0, D: 0, E: 0, F: 0, BHP: 0 };
    const categorySet = new Set();

    (window.simBmdCatalogData || []).forEach(item => {
        counts.ALL++;
        if (counts[item.kib] !== undefined) {
            counts[item.kib]++;
        }
        if (window.activeSimBmdKib === 'ALL' || item.kib === window.activeSimBmdKib) {
            if (item.category) {
                categorySet.add(item.category);
            }
        }
    });

    Object.keys(counts).forEach(k => {
        const el = document.getElementById('kib-tab-count-' + k);
        if (el) el.textContent = counts[k];
    });

    const catSelect = document.getElementById('sim-bmd-category-filter');
    if (catSelect) {
        const prev = catSelect.value || 'ALL';
        const sorted = Array.from(categorySet).sort();
        catSelect.innerHTML = '<option value="ALL">Semua Kategori Barang</option>' +
            sorted.map(c => `<option value="${escapeSimBmdHtml(c)}">${escapeSimBmdHtml(c)}</option>`).join('');
        if (sorted.includes(prev)) {
            catSelect.value = prev;
        }
    }
}

function openSimBmdModal(customConfig = null) {
    if (customConfig) {
        window.simBmdConfig = Object.assign({}, window.simBmdConfig, customConfig);
    }
    const receiptModal = document.getElementById('modal-receipt');
    if (receiptModal) {
        receiptModal.style.zIndex = '1000';
    }
    const modal = document.getElementById('sim-bmd-modal');
    if (!modal) return;
    if (modal.parentElement !== document.body) {
        document.body.appendChild(modal);
    }
    modal.style.setProperty('z-index', '999999', 'important');
    modal.classList.remove('hidden');
    document.body.classList.add('overflow-hidden');
    refreshSimBmdCountsAndCategories();
    const input = document.getElementById('sim-bmd-search-input');
    if (input) {
        input.value = '';
        renderSimBmdResults();
        setTimeout(() => input.focus(), 80);
    }
}
window.openSipdBmdModal = openSimBmdModal;

function closeSimBmdModal() {
    const modal = document.getElementById('sim-bmd-modal');
    if (modal) {
        modal.classList.add('hidden');
    }
    const receiptModal = document.getElementById('modal-receipt');
    if (receiptModal && !receiptModal.classList.contains('hidden')) {
        receiptModal.style.zIndex = '1050';
    } else {
        document.body.classList.remove('overflow-hidden');
    }
}
window.closeSipdBmdModal = closeSimBmdModal;

function toggleSimBmdQuickAdd(forceState = null) {
    const box = document.getElementById('sim-bmd-quick-add-box');
    if (!box) return;
    if (forceState === true) {
        box.classList.remove('hidden');
    } else if (forceState === false) {
        box.classList.add('hidden');
    } else {
        box.classList.toggle('hidden');
    }
    if (!box.classList.contains('hidden')) {
        const searchQ = (document.getElementById('sim-bmd-search-input')?.value || '').trim();
        const nameInput = document.getElementById('quick-bmd-name');
        if (nameInput && !nameInput.value && searchQ) {
            nameInput.value = searchQ;
        }
        document.getElementById('quick-bmd-code')?.focus();
    }
}

function saveNewSimBmdToDb() {
    const code = (document.getElementById('quick-bmd-code')?.value || '').trim();
    const name = (document.getElementById('quick-bmd-name')?.value || '').trim();
    const kib = document.getElementById('quick-bmd-kib')?.value || 'B';
    const unit = (document.getElementById('quick-bmd-unit')?.value || 'Unit').trim();
    const category = (document.getElementById('quick-bmd-category')?.value || 'Umum').trim();
    const specification = (document.getElementById('quick-bmd-spec')?.value || '').trim();

    if (!code || !name) {
        showToastNotification('Kode barang dan nama barang wajib diisi.');
        return;
    }

    const btn = document.getElementById('btn-save-quick-bmd');
    if (btn) {
        btn.disabled = true;
        btn.textContent = 'Menyimpan...';
    }

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

    fetch('{{ route('sarpras.sipd-bmd.store') }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            'Accept': 'application/json'
        },
        body: JSON.stringify({ code, name, kib, unit, category, specification })
    })
    .then(async res => {
        const json = await res.json();
        if (!res.ok) {
            throw new Error(json?.message || 'Gagal menyimpan ke database');
        }
        return json;
    })
    .then(json => {
        if (json?.data) {
            window.simBmdCatalogData.unshift(json.data);
            refreshSimBmdCountsAndCategories();
            applySelectedSimBmdItem(json.data);
            toggleSimBmdQuickAdd(false);
            document.getElementById('quick-bmd-code').value = '';
            document.getElementById('quick-bmd-name').value = '';
            document.getElementById('quick-bmd-spec').value = '';
            showToastNotification(json.message || 'Kode barang berhasil disimpan ke database.');
        }
    })
    .catch(err => {
        showToastNotification(err.message || 'Gagal menyimpan kode barang.');
    })
    .finally(() => {
        if (btn) {
            btn.disabled = false;
            btn.textContent = 'Simpan & Pilih';
        }
    });
}

function clearSimBmdSearch() {
    const input = document.getElementById('sim-bmd-search-input');
    input.value = '';
    document.getElementById('btn-clear-sim-bmd').classList.add('hidden');
    renderSimBmdResults();
    input.focus();
}

function filterSimBmdKib(kib, btn) {
    window.activeSimBmdKib = kib;
    document.querySelectorAll('.tab-kib').forEach(b => {
        b.className = 'tab-kib px-3 py-1.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 transition whitespace-nowrap cursor-pointer';
    });
    btn.className = 'tab-kib px-3 py-1.5 rounded-xl bg-blue-600 text-white shadow-2xs transition whitespace-nowrap cursor-pointer';
    const catSelect = document.getElementById('sim-bmd-category-filter');
    if (catSelect) catSelect.value = 'ALL';
    refreshSimBmdCountsAndCategories();
    renderSimBmdResults();
}

function getKibBadge(kib) {
    const map = {
        'A': { bg: 'bg-emerald-50 text-emerald-700 border-emerald-200', label: 'KIB-A (Tanah)' },
        'B': { bg: 'bg-blue-50 text-blue-700 border-blue-200', label: 'KIB-B (Peralatan & Mesin)' },
        'C': { bg: 'bg-amber-50 text-amber-700 border-amber-200', label: 'KIB-C (Gedung)' },
        'D': { bg: 'bg-purple-50 text-purple-700 border-purple-200', label: 'KIB-D (Jaringan)' },
        'E': { bg: 'bg-pink-50 text-pink-700 border-pink-200', label: 'KIB-E (Aset Lain/Buku)' },
        'F': { bg: 'bg-rose-50 text-rose-700 border-rose-200', label: 'KIB-F (Konstruksi KDP)' },
        'BHP': { bg: 'bg-teal-50 text-teal-700 border-teal-200', label: 'BHP (Persediaan)' },
    };
    const c = map[kib] || { bg: 'bg-slate-50 text-slate-700 border-slate-200', label: 'KIB-' + kib };
    return `<span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold border ${c.bg}">${c.label}</span>`;
}

function renderSimBmdResults() {
    const query = (document.getElementById('sim-bmd-search-input').value || '').toLowerCase().trim();
    const tokens = query.length > 0 ? query.split(/\s+/).filter(Boolean) : [];
    const selectedCategory = document.getElementById('sim-bmd-category-filter')?.value || 'ALL';
    const clearBtn = document.getElementById('btn-clear-sim-bmd');
    if (clearBtn) {
        clearBtn.classList.toggle('hidden', query.length === 0);
    }

    const filtered = (window.simBmdCatalogData || []).filter(item => {
        if (window.activeSimBmdKib !== 'ALL' && item.kib !== window.activeSimBmdKib) {
            return false;
        }
        if (selectedCategory !== 'ALL' && (item.category || '') !== selectedCategory) {
            return false;
        }
        if (tokens.length > 0) {
            const haystack = (item.code + ' ' + item.name + ' ' + (item.category || '') + ' ' + (item.unit || '') + ' ' + (item.specification || '')).toLowerCase();
            return tokens.every(tok => haystack.includes(tok));
        }
        return true;
    });

    window.simBmdFilteredList = filtered;
    document.getElementById('sim-bmd-total-count').textContent = filtered.length;

    const container = document.getElementById('sim-bmd-results-container');
    if (filtered.length === 0) {
        container.innerHTML = `
            <div class="py-10 px-4 text-center">
                <div class="w-12 h-12 mx-auto mb-3 rounded-2xl bg-indigo-50 border border-indigo-200 flex items-center justify-center text-indigo-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </div>
                <div class="font-bold text-slate-800 dark:text-white text-sm">Tidak Ditemukan di Database Katalog</div>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 max-w-md mx-auto">
                    Kata kunci "${escapeSimBmdHtml(query)}" belum tercatat. Anda dapat memetakan otomatis atau menyimpannya langsung sebagai kode permanen di database.
                </p>
                <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
                    <button type="button" onclick="performOnlineSearchSimBmd()" class="px-4 py-2.5 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-bold text-xs rounded-xl shadow-sm inline-flex items-center gap-2 cursor-pointer transition">
                        <span>🌐 Klasifikasi Cerdas Permendagri</span>
                    </button>
                    <button type="button" onclick="toggleSimBmdQuickAdd(true)" class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-xl shadow-sm inline-flex items-center gap-1.5 cursor-pointer transition">
                        <span>+ Simpan Kode Baru ke Database</span>
                    </button>
                    <button type="button" onclick="useManualSimBmdEntry()" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl border border-slate-200 inline-flex items-center gap-1.5 cursor-pointer transition">
                        <span>✍️ Ketik Manual</span>
                    </button>
                </div>
            </div>
        `;
        return;
    }

    let html = '';
    filtered.forEach((item, index) => {
        html += `
            <div class="p-3 hover:bg-blue-50/60 dark:hover:bg-blue-950/30 rounded-xl transition flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 group">
                <div class="flex items-start gap-3">
                    <div class="w-7 h-7 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 group-hover:bg-blue-600 group-hover:text-white flex items-center justify-center text-[11px] font-bold shrink-0 transition">
                        ${index + 1}
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono font-bold text-blue-700 dark:text-blue-300 bg-blue-50 dark:bg-blue-950/60 px-2 py-0.5 rounded border border-blue-200 dark:border-blue-800 text-xs">${escapeSimBmdHtml(item.code)}</span>
                            ${getKibBadge(item.kib)}
                            ${item.is_online ? '<span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-indigo-50 border border-indigo-200 text-indigo-700">🌐 Klasifikasi Cerdas</span>' : ''}
                            ${item.is_custom ? '<span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 border border-emerald-200 text-emerald-700">★ Entri Sekolah</span>' : ''}
                            <span class="text-[11px] font-medium text-slate-500 bg-slate-100 dark:bg-slate-800 px-2 py-0.5 rounded">Satuan: ${escapeSimBmdHtml(item.unit)}</span>
                            ${item.category ? `<span class="text-[10px] text-slate-500 font-semibold">(${escapeSimBmdHtml(item.category)})</span>` : ''}
                        </div>
                        <div class="font-bold text-slate-900 dark:text-white mt-1 text-xs sm:text-sm">
                            ${escapeSimBmdHtml(item.name)}
                        </div>
                        ${item.specification ? `<div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 line-clamp-1 italic">${escapeSimBmdHtml(item.specification)}</div>` : ''}
                    </div>
                </div>
                <div class="shrink-0 w-full sm:w-auto flex items-center gap-1.5">
                    ${item.is_online ? `<button type="button" onclick="persistOnlineCandidateToDb(${index})" class="px-2.5 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 font-bold text-[11px] rounded-xl cursor-pointer transition" title="Simpan hasil klasifikasi ini permanen ke database">+</button>` : ''}
                    <button type="button" onclick="selectSimBmdByIndex(${index})" class="w-full sm:w-auto px-3.5 py-1.5 bg-blue-600 hover:bg-blue-700 active:bg-blue-800 text-white font-bold text-xs rounded-xl shadow-2xs hover:shadow transition flex items-center justify-center gap-1.5 cursor-pointer">
                        <span>Pilih Kode</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    </button>
                </div>
            </div>
        `;
    });

    container.innerHTML = html;
}

function persistOnlineCandidateToDb(index) {
    const item = (window.simBmdFilteredList || [])[index];
    if (!item) return;

    document.getElementById('quick-bmd-code').value = item.code || '';
    document.getElementById('quick-bmd-name').value = item.name || '';
    document.getElementById('quick-bmd-kib').value = item.kib || 'B';
    document.getElementById('quick-bmd-unit').value = item.unit || 'Unit';
    document.getElementById('quick-bmd-category').value = item.category || 'Umum';
    document.getElementById('quick-bmd-spec').value = item.specification || '';
    toggleSimBmdQuickAdd(true);
}

function performOnlineSearchSimBmd() {
    const input = document.getElementById('sim-bmd-search-input');
    const query = (input ? input.value : '').trim();
    if (!query) {
        showToastNotification('Silakan ketik nama barang atau kata kunci yang ingin dicari.');
        if (input) input.focus();
        return;
    }

    const spinner = document.getElementById('spinner-online-sim-bmd');
    if (spinner) spinner.classList.remove('hidden');

    const kib = window.activeSimBmdKib || 'ALL';
    const url = '{{ route('sarpras.sipd-bmd.online-search') }}?q=' + encodeURIComponent(query) + '&kib=' + encodeURIComponent(kib);

    fetch(url)
        .then(res => res.json())
        .then(data => {
            if (data && data.data && data.data.length > 0) {
                data.data.forEach(onlineItem => {
                    const exists = window.simBmdCatalogData.some(i => i.code === onlineItem.code);
                    if (!exists) {
                        window.simBmdCatalogData.unshift(onlineItem);
                    }
                });
                refreshSimBmdCountsAndCategories();
                renderSimBmdResults();
                showToastNotification(`Ditemukan ${data.data.length} hasil klasifikasi Permendagri 108/2016 & 47/2021.`);
            } else {
                showToastNotification('Pencarian selesai, gunakan + Simpan Kode ke Database untuk menambah kode baru.');
            }
        })
        .catch(() => {
            showToastNotification('Gagal terhubung ke pencarian online. Silakan gunakan ketik manual.');
        })
        .finally(() => {
            if (spinner) spinner.classList.add('hidden');
        });
}

function selectSimBmdByIndex(index) {
    const item = (window.simBmdFilteredList || [])[index];
    if (!item) return;
    applySelectedSimBmdItem(item);
}

function selectSimBmdItem(code) {
    const item = (window.simBmdCatalogData || []).find(i => i.code === code);
    if (!item) return;
    applySelectedSimBmdItem(item);
}

function applySelectedSimBmdItem(item) {
    const cfg = window.simBmdConfig;

    const targetName = document.getElementById(cfg.targetNameId);
    if (targetName) {
        targetName.value = item.name;
    }

    const targetCode = document.getElementById(cfg.targetCodeId);
    if (targetCode) {
        targetCode.value = item.code;
    }

    const targetKib = document.getElementById(cfg.targetKibId);
    if (targetKib) {
        targetKib.value = item.kib;
        targetKib.dispatchEvent(new Event('change', { bubbles: true }));
    }

    const targetUnit = document.getElementById(cfg.targetUnitId);
    if (targetUnit && item.unit) {
        targetUnit.value = item.unit;
    }

    const presetSelect = document.getElementById(cfg.presetSelectId);
    if (presetSelect) {
        if (!Array.from(presetSelect.options).some(opt => opt.value === item.code)) {
            const opt = new Option(`[${item.code}] ${item.name} (KIB-${item.kib})`, item.code, true, true);
            opt.setAttribute('data-name', item.name);
            opt.setAttribute('data-kib', item.kib);
            opt.setAttribute('data-unit', item.unit || 'Unit');
            presetSelect.appendChild(opt);
        }
        presetSelect.value = item.code;
        presetSelect.dispatchEvent(new Event('change', { bubbles: true }));

        const parentWrapper = presetSelect.closest('.custom-searchable-select') || presetSelect.closest('.searchable-select-wrapper');
        if (parentWrapper) {
            const selectedTextSpan = parentWrapper.querySelector('.selected-text') || parentWrapper.querySelector('.searchable-select-label');
            if (selectedTextSpan) {
                selectedTextSpan.textContent = `[${item.code}] ${item.name} (KIB-${item.kib})`;
            }
        }
    }

    closeSimBmdModal();
    showToastNotification(`Kode SIPD e-BMD [${item.code}] berhasil dipilih untuk ${item.name}`);
}

function useManualSimBmdEntry() {
    closeSimBmdModal();
    const cfg = window.simBmdConfig;
    const targetCode = document.getElementById(cfg.targetCodeId);
    if (targetCode) {
        targetCode.focus();
    }
    showToastNotification('Silakan ketik Kode Barang dan Nama Aset secara manual.');
}

function showToastNotification(message) {
    let toast = document.getElementById('sim-bmd-toast');
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'sim-bmd-toast';
        toast.className = 'fixed bottom-5 right-5 z-[1000000] bg-slate-900 text-white text-xs font-semibold px-4 py-3 rounded-2xl shadow-xl border border-slate-700 flex items-center gap-2 transform translate-y-10 opacity-0 transition-all duration-300';
        toast.innerHTML = `
            <svg class="w-4 h-4 text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
            <span id="sim-bmd-toast-msg"></span>
        `;
        document.body.appendChild(toast);
    }
    document.getElementById('sim-bmd-toast-msg').textContent = message;
    toast.classList.remove('translate-y-10', 'opacity-0');
    setTimeout(() => {
        toast.classList.add('translate-y-10', 'opacity-0');
    }, 3500);
}

document.addEventListener('DOMContentLoaded', function () {
    refreshSimBmdCountsAndCategories();
    const input = document.getElementById('sim-bmd-search-input');
    if (input) {
        input.addEventListener('input', function () {
            renderSimBmdResults();
        });
        input.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeSimBmdModal();
            } else if (e.key === 'Enter') {
                e.preventDefault();
                performOnlineSearchSimBmd();
            }
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            const modal = document.getElementById('sim-bmd-modal');
            if (modal && !modal.classList.contains('hidden')) {
                closeSimBmdModal();
            }
        }
    });
});
</script>
