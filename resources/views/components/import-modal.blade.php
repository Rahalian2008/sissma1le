@props([
    'type',
    'title',
    'modalId' => null,
])

@php
    $mId = $modalId ?? ('modal-import-' . $type);
@endphp

<!-- Tombol Trigger Import CSV -->
<button type="button" onclick="document.getElementById('{{ $mId }}').classList.remove('hidden')" class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-xl shadow-xs transition cursor-pointer">
    <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
    Import CSV
</button>

<!-- Modal Import CSV -->
<div id="{{ $mId }}" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-xs flex items-end sm:items-center justify-center z-50 p-2 sm:p-4 overflow-y-auto">
    <div class="bg-white dark:bg-slate-900 rounded-t-3xl sm:rounded-3xl max-w-md w-full max-h-[92dvh] my-auto flex flex-col overflow-hidden shadow-2xl border border-slate-100 dark:border-slate-800 animate-in fade-in zoom-in duration-200">
        <div class="flex items-center justify-between p-4 sm:p-6 pb-3 border-b border-slate-100 dark:border-slate-800 shrink-0">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-9 h-9 rounded-xl bg-emerald-100 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center font-bold shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path></svg>
                </div>
                <div class="min-w-0">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white truncate">Import CSV: {{ $title }}</h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">Unggah berkas spreadsheet CSV sesuai template</p>
                </div>
            </div>
            <button type="button" onclick="document.getElementById('{{ $mId }}').classList.add('hidden')" class="p-1.5 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 transition shrink-0 cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>

        <div class="p-4 sm:p-6 overflow-y-auto space-y-4">
            <div class="p-3.5 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 rounded-2xl text-emerald-900 dark:text-emerald-200 text-xs">
                <div class="font-bold flex items-center gap-1 mb-1">
                    <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <span>Format Kolom CSV</span>
                </div>
                <p class="text-[11px] text-emerald-700 dark:text-emerald-300 leading-relaxed mb-2.5">
                    Pastikan nama kolom pada berkas CSV Anda sesuai dengan standar sistem. Unduh template resmi di bawah ini:
                </p>
                <a href="{{ route('import.template', $type) }}" class="inline-flex items-center px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] rounded-lg shadow-xs transition">
                    <svg class="w-3.5 h-3.5 mr-1 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                    Unduh Contoh Template CSV
                </a>
            </div>

            <form action="{{ route('import.process', $type) }}" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Pilih Berkas CSV (.csv) <span class="text-rose-500">*</span></label>
                    <input type="file" name="csv_file" accept=".csv, text/csv, application/vnd.ms-excel" required class="w-full text-xs text-slate-500 dark:text-slate-300 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-blue-50 dark:file:bg-blue-950 file:text-blue-700 dark:file:text-blue-300 hover:file:bg-blue-100 border border-slate-300 dark:border-slate-700 rounded-xl cursor-pointer">
                </div>

                <div class="pt-3 flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 dark:border-slate-800">
                    <button type="button" onclick="document.getElementById('{{ $mId }}').classList.add('hidden')" class="px-4 py-2 border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-300 font-semibold rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800 transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl shadow-sm transition cursor-pointer">
                        Mulai Import
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
