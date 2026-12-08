@props([
    'modalId' => 'account-code-modal',
    'targetCodeId' => 'item_account_code',
    'targetProgramId' => null,
    'targetActivityId' => null,
])

@php
    $catalogItems = \App\Services\AccountCodeService::all();
    $snpCategories = \App\Services\AccountCodeService::categories();
    $totalAccounts = count($catalogItems);
@endphp

<!-- Modal Pencarian Kode Rekening & Kegiatan RKAS / BOSP -->
<div id="{{ $modalId }}" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="{{ $modalId }}-title" role="dialog" aria-modal="true">
    <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:p-0">
        <!-- Overlay -->
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" onclick="closeAccountCodeModal('{{ $modalId }}')"></div>

        <!-- Modal Panel -->
        <div class="relative inline-block w-full max-w-4xl bg-white rounded-3xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 border border-slate-200">
            <!-- Header -->
            <div class="bg-slate-900 px-6 py-4 flex items-center justify-between border-b border-slate-800">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-500/20 text-emerald-300 flex items-center justify-center border border-emerald-500/30">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                    </div>
                    <div>
                        <h3 id="{{ $modalId }}-title" class="text-sm sm:text-base font-extrabold text-white">Katalog Kode Rekening BOS &amp; Kegiatan RKAS</h3>
                        <p class="text-[11px] text-slate-300">Permendikdasmen No. 8 Tahun 2025 &bull; Kepmendagri 900.1.15.5 ({{ $totalAccounts }} Kode DB)</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="toggleAccountCodeQuickAdd('{{ $modalId }}')" class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-[11px] font-bold transition cursor-pointer">
                        + Tambah ke DB
                    </button>
                    <button type="button" onclick="closeAccountCodeModal('{{ $modalId }}')" class="p-2 rounded-xl bg-white/10 hover:bg-white/20 text-slate-200 transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
            </div>

            <!-- Inline Quick Add to Database Panel -->
            <div id="{{ $modalId }}-quick-add" class="hidden px-6 py-4 bg-emerald-50/70 border-b border-emerald-200 space-y-3">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-extrabold text-emerald-900">Tambah Kode Rekening BOS / RKAS Baru ke Database</p>
                    <button type="button" onclick="toggleAccountCodeQuickAdd('{{ $modalId }}')" class="text-[11px] font-bold text-slate-500 hover:text-slate-700 cursor-pointer">Tutup</button>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    <input type="text" id="{{ $modalId }}-add-code" placeholder="Kode Rek. (mis. 5.1.02.01.01.0055)" class="px-3 py-2 bg-white border border-emerald-200 rounded-xl text-xs font-mono outline-hidden focus:ring-2 focus:ring-emerald-500">
                    <select id="{{ $modalId }}-add-type" class="px-3 py-2 bg-white border border-emerald-200 rounded-xl text-xs font-semibold outline-hidden focus:ring-2 focus:ring-emerald-500">
                        <option value="Belanja Operasi">Belanja Operasi (5.1.02)</option>
                        <option value="Belanja Modal">Belanja Modal (5.2)</option>
                    </select>
                    <select id="{{ $modalId }}-add-snp" class="px-3 py-2 bg-white border border-emerald-200 rounded-xl text-xs font-semibold outline-hidden focus:ring-2 focus:ring-emerald-500">
                        @foreach($snpCategories as $snpKey => $snpLabel)
                        <option value="{{ $snpKey }}">{{ $snpLabel }}</option>
                        @endforeach
                    </select>
                    <input type="text" id="{{ $modalId }}-add-account-name" placeholder="Nama Akun Rekening (Kepmendagri)" class="sm:col-span-2 px-3 py-2 bg-white border border-emerald-200 rounded-xl text-xs outline-hidden focus:ring-2 focus:ring-emerald-500">
                    <input type="text" id="{{ $modalId }}-add-activity-code" placeholder="Kode Keg. ARKAS (opsional)" class="px-3 py-2 bg-white border border-emerald-200 rounded-xl text-xs font-mono outline-hidden focus:ring-2 focus:ring-emerald-500">
                    <input type="text" id="{{ $modalId }}-add-program" placeholder="Program SNP (kosong = otomatis)" class="px-3 py-2 bg-white border border-emerald-200 rounded-xl text-xs outline-hidden focus:ring-2 focus:ring-emerald-500">
                    <input type="text" id="{{ $modalId }}-add-activity" placeholder="Uraian Kegiatan RKAS *" class="sm:col-span-2 px-3 py-2 bg-white border border-emerald-200 rounded-xl text-xs outline-hidden focus:ring-2 focus:ring-emerald-500">
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span id="{{ $modalId }}-add-error" class="text-[11px] font-semibold text-rose-600"></span>
                    <button type="button" onclick="saveQuickAccountCodeToDb('{{ $modalId }}')" class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold shadow-2xs transition cursor-pointer">
                        Simpan &amp; Gunakan
                    </button>
                </div>
            </div>

            <!-- Search & Filters -->
            <div class="p-4 sm:p-5 bg-slate-50 border-b border-slate-200 space-y-3">
                <div class="flex flex-col sm:flex-row gap-2.5">
                    <div class="relative flex-1">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        <input type="text" id="{{ $modalId }}-search-input" placeholder="Cari kode rekening (5.1.02 / 5.2), nama akun, komponen BOSP, atau kegiatan..." class="w-full pl-10 pr-10 py-2.5 bg-white border border-slate-200 rounded-xl text-xs font-medium text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-hidden">
                        <button type="button" onclick="clearAccountCodeSearch('{{ $modalId }}')" class="absolute right-3 top-2.5 text-slate-400 hover:text-slate-600 cursor-pointer" title="Bersihkan">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </button>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <button type="button" class="acct-type-btn px-3 py-2 rounded-xl bg-slate-900 text-white text-[11px] font-bold transition cursor-pointer" data-type="ALL" onclick="filterAccountCodeType('ALL', this, '{{ $modalId }}')">Semua</button>
                        <button type="button" class="acct-type-btn px-3 py-2 rounded-xl bg-white border border-slate-200 text-slate-600 hover:bg-slate-100 text-[11px] font-bold transition cursor-pointer" data-type="Belanja Operasi" onclick="filterAccountCodeType('Belanja Operasi', this, '{{ $modalId }}')">Operasi (5.1.02)</button>
                        <button type="button" class="acct-type-btn px-3 py-2 rounded-xl bg-white border border-slate-200 text-slate-600 hover:bg-slate-100 text-[11px] font-bold transition cursor-pointer" data-type="Belanja Modal" onclick="filterAccountCodeType('Belanja Modal', this, '{{ $modalId }}')">Modal (5.2)</button>
                    </div>
                </div>

                <!-- 8 SNP Filter Tabs -->
                <div class="flex items-center gap-1.5 overflow-x-auto pb-1 text-[11px] font-semibold">
                    <button type="button" class="acct-cat-btn px-3 py-1.5 rounded-xl bg-emerald-600 text-white shadow-2xs transition whitespace-nowrap cursor-pointer" data-category="ALL" onclick="filterAccountCodeCategory('ALL', this, '{{ $modalId }}')">Semua 8 SNP</button>
                    @foreach($snpCategories as $snpKey => $snpLabel)
                    <button type="button" class="acct-cat-btn px-3 py-1.5 rounded-xl bg-white border border-slate-200 text-slate-600 hover:bg-slate-100 transition whitespace-nowrap cursor-pointer" data-category="{{ $snpKey }}" onclick="filterAccountCodeCategory('{{ $snpKey }}', this, '{{ $modalId }}')">{{ $snpKey }}</button>
                    @endforeach
                </div>

                <div class="flex items-center justify-between text-[11px] text-slate-500">
                    <span id="{{ $modalId }}-count" class="font-semibold text-slate-700">Menampilkan {{ $totalAccounts }} kode rekening</span>
                    <button type="button" onclick="useManualAccountCodeEntry('{{ $modalId }}')" class="text-emerald-700 hover:text-emerald-800 font-bold underline cursor-pointer">
                        Pakai teks ketikan sebagai kode manual
                    </button>
                </div>
            </div>

            <!-- Results List -->
            <div id="{{ $modalId }}-results" class="max-h-[420px] overflow-y-auto divide-y divide-slate-100 p-2 bg-white"></div>

            <!-- Footer -->
            <div class="px-6 py-3 bg-slate-50 border-t border-slate-200 flex items-center justify-between text-[11px] text-slate-500">
                <span>Tekan <kbd class="px-1.5 py-0.5 bg-white border border-slate-300 rounded text-[10px]">Esc</kbd> untuk menutup &bull; Mendukung multi-kata (mis: <code class="text-emerald-700">5.2 buku</code>)</span>
                <button type="button" onclick="closeAccountCodeModal('{{ $modalId }}')" class="px-4 py-1.5 bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold rounded-xl transition cursor-pointer">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
window.accountCodeCatalogData = @json($catalogItems);
window.activeAccountCodeCategory = window.activeAccountCodeCategory || {};
window.activeAccountCodeType = window.activeAccountCodeType || {};
window.accountCodeFilteredMap = window.accountCodeFilteredMap || {};
window.accountCodeDefaultConfig = window.accountCodeDefaultConfig || {};
window.accountCodeConfig = window.accountCodeConfig || {};

window.activeAccountCodeCategory['{{ $modalId }}'] = 'ALL';
window.activeAccountCodeType['{{ $modalId }}'] = 'ALL';
window.accountCodeDefaultConfig['{{ $modalId }}'] = {
    targetCodeId: @json($targetCodeId),
    targetProgramId: @json($targetProgramId),
    targetActivityId: @json($targetActivityId),
};
window.accountCodeConfig['{{ $modalId }}'] = Object.assign({}, window.accountCodeDefaultConfig['{{ $modalId }}']);

if (!window.__accountCodeModalHelpersDefined) {
    window.__accountCodeModalHelpersDefined = true;

    window.escapeAccountCodeHtml = function (val) {
        return String(val ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    };

    window.openAccountCodeModal = function (modalId = 'account-code-modal', customConfig = null) {
        const baseCfg = window.accountCodeDefaultConfig[modalId] || {};
        window.accountCodeConfig[modalId] = customConfig
            ? Object.assign({}, baseCfg, customConfig)
            : Object.assign({}, baseCfg);

        const modal = document.getElementById(modalId);
        if (!modal) {
            return;
        }
        modal.classList.remove('hidden');
        renderAccountCodeResults(modalId);

        setTimeout(() => {
            const input = document.getElementById(`${modalId}-search-input`);
            if (input) {
                input.focus();
            }
        }, 50);
    };

    window.closeAccountCodeModal = function (modalId = 'account-code-modal') {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.add('hidden');
        }
    };

    window.toggleAccountCodeQuickAdd = function (modalId = 'account-code-modal') {
        const panel = document.getElementById(`${modalId}-quick-add`);
        if (panel) {
            panel.classList.toggle('hidden');
        }
    };

    window.clearAccountCodeSearch = function (modalId = 'account-code-modal') {
        const input = document.getElementById(`${modalId}-search-input`);
        if (input) {
            input.value = '';
            input.focus();
        }
        renderAccountCodeResults(modalId);
    };

    window.filterAccountCodeCategory = function (category, btn, modalId = 'account-code-modal') {
        window.activeAccountCodeCategory[modalId] = category;
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.querySelectorAll('.acct-cat-btn').forEach(el => {
                el.classList.remove('bg-emerald-600', 'text-white', 'shadow-2xs');
                el.classList.add('bg-white', 'border', 'border-slate-200', 'text-slate-600');
            });
            if (btn) {
                btn.classList.remove('bg-white', 'border', 'border-slate-200', 'text-slate-600');
                btn.classList.add('bg-emerald-600', 'text-white', 'shadow-2xs');
            }
        }
        renderAccountCodeResults(modalId);
    };

    window.filterAccountCodeType = function (type, btn, modalId = 'account-code-modal') {
        window.activeAccountCodeType[modalId] = type;
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.querySelectorAll('.acct-type-btn').forEach(el => {
                el.classList.remove('bg-slate-900', 'text-white');
                el.classList.add('bg-white', 'border', 'border-slate-200', 'text-slate-600');
            });
            if (btn) {
                btn.classList.remove('bg-white', 'border', 'border-slate-200', 'text-slate-600');
                btn.classList.add('bg-slate-900', 'text-white');
            }
        }
        renderAccountCodeResults(modalId);
    };

    window.renderAccountCodeResults = function (modalId = 'account-code-modal') {
        const container = document.getElementById(`${modalId}-results`);
        const countEl = document.getElementById(`${modalId}-count`);
        const input = document.getElementById(`${modalId}-search-input`);
        if (!container) {
            return;
        }

        const query = (input ? input.value : '').trim().toLowerCase();
        const activeCat = window.activeAccountCodeCategory[modalId] || 'ALL';
        const activeType = window.activeAccountCodeType[modalId] || 'ALL';
        const terms = query.length > 0 ? query.split(/\s+/).filter(Boolean) : [];

        const filtered = (window.accountCodeCatalogData || []).filter(item => {
            if (activeCat !== 'ALL' && (item.snp_category || item.category) !== activeCat) {
                return false;
            }
            if (activeType !== 'ALL' && (item.expenditure_type || 'Belanja Operasi') !== activeType) {
                return false;
            }
            if (terms.length > 0) {
                const haystack = [
                    item.code,
                    item.account_name,
                    item.expenditure_type,
                    item.program,
                    item.snp_category || item.category,
                    item.activity_code,
                    item.activity,
                    item.bosp_component,
                    item.description
                ].join(' ').toLowerCase();

                return terms.every(term => haystack.includes(term));
            }
            return true;
        });

        window.accountCodeFilteredMap[modalId] = filtered;
        if (countEl) {
            countEl.textContent = `Menampilkan ${filtered.length} dari ${(window.accountCodeCatalogData || []).length} kode rekening`;
        }

        if (filtered.length === 0) {
            container.innerHTML = `<div class="py-12 px-4 text-center text-xs text-slate-500">Tidak ditemukan kode rekening yang cocok. Coba ubah kata kunci atau klik <strong>+ Tambah ke DB</strong>.</div>`;
            return;
        }

        const html = filtered.map((item, idx) => {
            const isModal = (item.expenditure_type || '') === 'Belanja Modal';
            const codeBadge = isModal
                ? 'bg-purple-50 text-purple-800 border-purple-200'
                : 'bg-emerald-50 text-emerald-800 border-emerald-200';
            const typeBadge = isModal
                ? 'bg-purple-100 text-purple-700'
                : 'bg-blue-100 text-blue-700';

            return `
                <div class="p-3 sm:px-4 hover:bg-emerald-50/40 rounded-2xl transition flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="space-y-1 flex-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded-lg font-mono text-[11px] font-extrabold border ${codeBadge}">${escapeAccountCodeHtml(item.code)}</span>
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold ${typeBadge}">${escapeAccountCodeHtml(item.expenditure_type || 'Belanja Operasi')}</span>
                            <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-[10px] font-bold">${escapeAccountCodeHtml(item.snp_category || item.category)}</span>
                            ${item.activity_code ? `<span class="px-2 py-0.5 rounded-md bg-amber-50 text-amber-800 border border-amber-200 font-mono text-[10px] font-bold">Keg. ${escapeAccountCodeHtml(item.activity_code)}</span>` : ''}
                        </div>
                        <div class="text-xs font-extrabold text-slate-900 leading-snug">${escapeAccountCodeHtml(item.activity)}</div>
                        <div class="text-[11px] font-semibold text-slate-600">Akun: ${escapeAccountCodeHtml(item.account_name || item.activity)} &bull; ${escapeAccountCodeHtml(item.program)}</div>
                        ${item.bosp_component ? `<div class="text-[10px] font-semibold text-emerald-700">Komponen BOSP: ${escapeAccountCodeHtml(item.bosp_component)}</div>` : ''}
                    </div>
                    <button type="button" onclick="selectAccountCodeByIndex('${modalId}', ${idx})" class="w-full sm:w-auto px-3.5 py-1.5 bg-emerald-700 hover:bg-emerald-800 active:bg-emerald-900 text-white font-bold text-xs rounded-xl shadow-2xs hover:shadow transition flex items-center justify-center gap-1.5 shrink-0 cursor-pointer">
                        Pilih Akun
                    </button>
                </div>
            `;
        }).join('');

        container.innerHTML = html;
    };

    window.selectAccountCodeByIndex = function (modalId, index) {
        const list = window.accountCodeFilteredMap[modalId] || [];
        const item = list[index];
        if (!item) {
            return;
        }
        window.applyAccountCodeSelection(item, modalId);
    };

    window.selectAccountCodeItem = function (code, encodedProgram, encodedActivity, modalId = 'account-code-modal') {
        window.applyAccountCodeSelection({
            code: code,
            program: decodeURIComponent(encodedProgram || ''),
            activity: decodeURIComponent(encodedActivity || ''),
        }, modalId);
    };

    window.applyAccountCodeSelection = function (item, modalId = 'account-code-modal') {
        const cfg = window.accountCodeConfig[modalId] || {};

        if (cfg.targetCodeId) {
            const el = document.getElementById(cfg.targetCodeId);
            if (el) {
                el.value = item.code || '';
                el.dispatchEvent(new Event('input', { bubbles: true }));
                el.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }
        if (cfg.targetProgramId) {
            const el = document.getElementById(cfg.targetProgramId);
            if (el) {
                el.value = item.program || '';
                el.dispatchEvent(new Event('input', { bubbles: true }));
                el.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }
        if (cfg.targetActivityId) {
            const el = document.getElementById(cfg.targetActivityId);
            if (el) {
                el.value = item.activity || '';
                el.dispatchEvent(new Event('input', { bubbles: true }));
                el.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }

        closeAccountCodeModal(modalId);
        showAccountCodeToast(`Kode rekening [${item.code}] dipilih.`);
    };

    window.useManualAccountCodeEntry = function (modalId = 'account-code-modal') {
        const cfg = window.accountCodeConfig[modalId] || {};
        const input = document.getElementById(`${modalId}-search-input`);
        const raw = (input ? input.value : '').trim();
        if (!raw) {
            return;
        }

        if (cfg.targetCodeId) {
            const el = document.getElementById(cfg.targetCodeId);
            if (el) {
                el.value = raw;
                el.dispatchEvent(new Event('input', { bubbles: true }));
            }
        }
        closeAccountCodeModal(modalId);
    };

    window.saveQuickAccountCodeToDb = async function (modalId = 'account-code-modal') {
        const errEl = document.getElementById(`${modalId}-add-error`);
        if (errEl) {
            errEl.textContent = '';
        }

        const code = (document.getElementById(`${modalId}-add-code`)?.value || '').trim();
        const expenditureType = document.getElementById(`${modalId}-add-type`)?.value || 'Belanja Operasi';
        const snpCategory = document.getElementById(`${modalId}-add-snp`)?.value || 'Standar Pengelolaan';
        const accountName = (document.getElementById(`${modalId}-add-account-name`)?.value || '').trim();
        const activityCode = (document.getElementById(`${modalId}-add-activity-code`)?.value || '').trim();
        let programName = (document.getElementById(`${modalId}-add-program`)?.value || '').trim();
        const activityName = (document.getElementById(`${modalId}-add-activity`)?.value || '').trim();

        if (!code || !activityName) {
            if (errEl) {
                errEl.textContent = 'Kode rekening dan uraian kegiatan RKAS wajib diisi.';
            }
            return;
        }

        if (!programName) {
            programName = `Program Pengembangan ${snpCategory}`;
        }

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            || document.querySelector('input[name="_token"]')?.value
            || '';

        try {
            const resp = await fetch(@json(route('finance.account-codes.store')), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    code: code,
                    account_name: accountName || activityName,
                    expenditure_type: expenditureType,
                    snp_category: snpCategory,
                    program_name: programName,
                    activity_code: activityCode || null,
                    activity_name: activityName,
                }),
            });

            const json = await resp.json();
            if (!resp.ok || json.status !== 'success') {
                if (errEl) {
                    errEl.textContent = json.message || 'Gagal menyimpan kode rekening ke database.';
                }
                return;
            }

            if (json.data) {
                window.accountCodeCatalogData.unshift(json.data);
                window.applyAccountCodeSelection(json.data, modalId);
            }
        } catch (e) {
            if (errEl) {
                errEl.textContent = 'Terjadi kesalahan jaringan saat menyimpan ke database.';
            }
        }
    };

    window.showAccountCodeToast = function (message) {
        const toast = document.createElement('div');
        toast.className = 'fixed bottom-5 right-5 z-50 px-4 py-2.5 rounded-xl bg-slate-900 text-white text-xs font-bold shadow-xl border border-emerald-500/40';
        toast.textContent = message;
        document.body.appendChild(toast);
        setTimeout(() => toast.remove(), 2200);
    };
}

document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('{{ $modalId }}-search-input');
    if (input) {
        input.addEventListener('input', function () {
            renderAccountCodeResults('{{ $modalId }}');
        });
        input.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                const list = window.accountCodeFilteredMap['{{ $modalId }}'] || [];
                if (list.length > 0) {
                    selectAccountCodeByIndex('{{ $modalId }}', 0);
                }
            }
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeAccountCodeModal('{{ $modalId }}');
        }
    });
});
</script>
