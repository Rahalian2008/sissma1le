@php
    $canConfigurePrint = $isCurriculum ?? (auth()->user()?->can('manage-users') || in_array(strtolower((string) (auth()->user()?->role ?? '')), ['admin', 'superadmin', 'super_admin', 'kurikulum', 'wakasek_kurikulum', 'waka_kurikulum']) || (bool) auth()->user()?->teacher?->homeroomClass);
@endphp

@if($canConfigurePrint && isset($setting))
    <div x-data="{ openPref: false }" class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl shadow-xs overflow-hidden">
        <div class="px-4 py-3 flex flex-wrap items-center justify-between gap-2 bg-slate-50/70 dark:bg-slate-800/40">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="font-bold text-slate-700 dark:text-slate-200 flex items-center gap-1.5">
                    <span>⚙️</span>
                    <span>Pengaturan Hasil Cetak:</span>
                </span>
                <span class="px-2 py-0.5 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 font-bold text-[11px]">
                    Kertas {{ $setting->print_paper_size ?? 'A4' }}
                </span>
                <span class="px-2 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 font-semibold text-[11px]">
                    Margin {{ $setting->print_margin_top ?? 15 }}/{{ $setting->print_margin_right ?? 15 }}/{{ $setting->print_margin_bottom ?? 15 }}/{{ $setting->print_margin_left ?? 15 }} mm
                </span>
                <span class="px-2 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 font-semibold text-[11px]">
                    TTD KS: {{ ($setting->headmaster_signature_position ?? 'left_parallel') === 'bottom_center' ? 'Tengah Bawah' : 'Kiri Sejajar' }}
                </span>
            </div>
            <button type="button" @click="openPref = !openPref" class="px-3 py-1.5 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-slate-700 transition cursor-pointer">
                <span x-text="openPref ? 'Tutup Pengaturan ▲' : 'Ubah Ukuran Kertas, Margin &amp; TTD ▼'"></span>
            </button>
        </div>

        <form x-show="openPref" x-cloak action="{{ route('rapor_kurnas.print.preferences') }}" method="POST" class="p-4 border-t border-slate-100 dark:border-slate-800 grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-3 text-xs items-end">
            @csrf
            <div>
                <label class="block font-bold text-slate-600 dark:text-slate-300 mb-1">Ukuran Kertas</label>
                <select name="print_paper_size" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-2.5 py-1.5 font-semibold">
                    <option value="A4" {{ ($setting->print_paper_size ?? 'A4') === 'A4' ? 'selected' : '' }}>A4 (210 × 297 mm)</option>
                    <option value="F4" {{ ($setting->print_paper_size ?? 'A4') === 'F4' ? 'selected' : '' }}>F4 / Folio (215 × 330 mm)</option>
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-600 dark:text-slate-300 mb-1">Margin Atas (mm)</label>
                <input type="number" name="print_margin_top" min="5" max="50" value="{{ $setting->print_margin_top ?? 15 }}" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-2.5 py-1.5 font-bold">
            </div>
            <div>
                <label class="block font-bold text-slate-600 dark:text-slate-300 mb-1">Margin Kanan (mm)</label>
                <input type="number" name="print_margin_right" min="5" max="50" value="{{ $setting->print_margin_right ?? 15 }}" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-2.5 py-1.5 font-bold">
            </div>
            <div>
                <label class="block font-bold text-slate-600 dark:text-slate-300 mb-1">Margin Bawah (mm)</label>
                <input type="number" name="print_margin_bottom" min="5" max="50" value="{{ $setting->print_margin_bottom ?? 15 }}" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-2.5 py-1.5 font-bold">
            </div>
            <div>
                <label class="block font-bold text-slate-600 dark:text-slate-300 mb-1">Margin Kiri (mm)</label>
                <input type="number" name="print_margin_left" min="5" max="50" value="{{ $setting->print_margin_left ?? 15 }}" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-2.5 py-1.5 font-bold">
            </div>
            <div>
                <label class="block font-bold text-slate-600 dark:text-slate-300 mb-1">Halaman Awal</label>
                <input type="number" name="print_first_page" min="1" max="50" value="{{ $setting->print_first_page ?? 1 }}" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-2.5 py-1.5 font-bold">
            </div>
            <div class="col-span-2">
                <label class="block font-bold text-slate-600 dark:text-slate-300 mb-1">Posisi TTD Kepala Sekolah</label>
                <select name="headmaster_signature_position" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-2.5 py-1.5 font-semibold">
                    <option value="left_parallel" {{ ($setting->headmaster_signature_position ?? 'left_parallel') === 'left_parallel' ? 'selected' : '' }}>Sejajar di Sebelah Kiri (Default e-Rapor)</option>
                    <option value="bottom_center" {{ ($setting->headmaster_signature_position ?? '') === 'bottom_center' ? 'selected' : '' }}>Di Tengah Bawah (di bawah Ortu &amp; Walas)</option>
                </select>
            </div>
            <div class="col-span-2 flex flex-wrap items-center gap-4 pb-1.5">
                <input type="hidden" name="show_signature_image" value="0">
                <label class="inline-flex items-center gap-2 font-bold text-slate-700 dark:text-slate-300 cursor-pointer">
                    <input type="checkbox" name="show_signature_image" value="1" {{ ($setting->show_signature_image ?? true) ? 'checked' : '' }} class="rounded text-indigo-600">
                    <span>Tampilkan TTD Digital / Stempel</span>
                </label>
                <input type="hidden" name="show_homeroom_name" value="0">
                <label class="inline-flex items-center gap-2 font-bold text-slate-700 dark:text-slate-300 cursor-pointer">
                    <input type="checkbox" name="show_homeroom_name" value="1" {{ ($setting->show_homeroom_name ?? true) ? 'checked' : '' }} class="rounded text-indigo-600">
                    <span>Tampil Nama Wali Kelas</span>
                </label>
            </div>
            <div class="col-span-2 flex justify-end">
                <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-sm transition cursor-pointer">
                    💾 Simpan Preferensi Cetak
                </button>
            </div>
        </form>
    </div>
@endif
