@extends('layouts.app')

@section('title', 'Hasil Analisis AI Eksekutif - SIS-SMA1LE')

@section('content')
<div class="space-y-6 max-w-6xl mx-auto">
    <!-- Header & Navigation -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-1">
                <a href="{{ route('ai.index') }}" class="text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:underline flex items-center gap-1 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                    Kembali ke Dasbor AI
                </a>
                <span class="text-slate-300 dark:text-slate-700">/</span>
                <span class="text-xs text-slate-500 dark:text-slate-400 font-mono">#AI-{{ str_pad((string) ($report->id ?? 1), 4, '0', STR_PAD_LEFT) }}</span>
                @if(!empty($report->engine_used))
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800">
                        {{ $report->engine_used }}
                        @if(!empty($report->latency_ms))
                            ({{ number_format($report->latency_ms / 1000, 1) }}s)
                        @endif
                    </span>
                @endif
            </div>
            <h1 class="text-xl font-bold text-slate-900 dark:text-white flex items-center gap-2">
                <span class="p-1.5 rounded-xl bg-gradient-to-tr from-indigo-600 to-purple-600 text-white shadow-xs">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                </span>
                Kajian Analisis Eksekutif SIS-SMA1LE AI
            </h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                Modul: <span class="font-bold text-indigo-700 dark:text-indigo-400">{{ $report->module_label ?? ucwords(str_replace('_', ' ', (string) $report->module)) }}</span> •
                Periode: <span class="font-semibold text-slate-800 dark:text-slate-200">{{ $report->period }}</span> •
                Dihasilkan: <span class="text-slate-700 dark:text-slate-300">{{ is_string($report->created_at) ? $report->created_at : $report->created_at?->format('d/m/Y H:i') }}</span>
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if(isset($report->id))
                <form action="{{ route('ai.archive', $report->id) }}" method="POST" onsubmit="return confirm('Simpan dokumen kajian AI ini ke Kearsipan Digital Sekolah?')">
                    @csrf
                    <button type="submit" class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-xl shadow-xs transition cursor-pointer">
                        <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path></svg>
                        Simpan ke Arsip Digital
                    </button>
                </form>

                <a href="{{ route('ai.print', $report->id) }}" target="_blank" class="inline-flex items-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs rounded-xl shadow-xs transition cursor-pointer">
                    <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                    Cetak Dokumen Resmi
                </a>
            @endif
        </div>
    </div>

    <!-- Alert Verification + Health Score Banner -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
        <div class="lg:col-span-9 bg-indigo-50 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-800 rounded-2xl p-4 text-xs text-indigo-900 dark:text-indigo-200 flex items-start gap-3">
            <svg class="w-5 h-5 text-indigo-600 dark:text-indigo-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
            <div>
                <h2 class="font-bold text-slate-900 dark:text-white">Validasi Data Faktual Berbasis Ground-Truth Database</h2>
                <p class="text-slate-600 dark:text-slate-300 mt-0.5">
                    Kajian ini dikalkulasi langsung dari basis data operasional SIS-SMA1LE (Kesiswaan, Kepegawaian PTK, BOSP/BKU, Persuratan &amp; Disposisi, Sarpras KIB-KIR, Gudang BHP, Arsip, Buku Tamu, &amp; Pengaduan) tanpa angka rekaan.
                </p>
                @if(!empty($report->focus_prompt))
                    <p class="mt-2 inline-block px-2.5 py-1 rounded-lg bg-white/80 dark:bg-slate-900/70 border border-indigo-200 dark:border-indigo-700 font-semibold text-indigo-800 dark:text-indigo-300">
                        Fokus Pimpinan: "{{ $report->focus_prompt }}"
                    </p>
                @endif
            </div>
        </div>

        @php
            $scoreVal = $report->health_score ?? ($report->supporting_data['operational_health_score'] ?? null);
            $scoreStatus = $report->supporting_data['operational_health_status'] ?? 'Terkendali';
        @endphp
        @if(!is_null($scoreVal))
        <div class="lg:col-span-3 rounded-2xl p-4 border flex flex-col justify-center items-center text-center {{ $scoreVal >= 80 ? 'bg-emerald-50 dark:bg-emerald-950/30 border-emerald-200 dark:border-emerald-800' : 'bg-amber-50 dark:bg-amber-950/30 border-amber-200 dark:border-amber-800' }}">
            <span class="text-[10px] font-bold uppercase tracking-wider {{ $scoreVal >= 80 ? 'text-emerald-700 dark:text-emerald-300' : 'text-amber-700 dark:text-amber-300' }}">
                Indeks Kesiapan Operasional
            </span>
            <div class="text-3xl font-black mt-1 {{ $scoreVal >= 80 ? 'text-emerald-700 dark:text-emerald-300' : 'text-amber-700 dark:text-amber-300' }}">
                {{ $scoreVal }}<span class="text-sm font-bold">/100</span>
            </div>
            <span class="text-[11px] font-bold mt-0.5 text-slate-700 dark:text-slate-300">{{ $scoreStatus }}</span>
        </div>
        @endif
    </div>

    <!-- 7 Sections Container -->
    <div class="space-y-5">
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-6 sm:p-7 shadow-xs border border-slate-200 dark:border-slate-800">
            <div class="flex items-center gap-2 mb-3 pb-3 border-b border-slate-100 dark:border-slate-800">
                <span class="w-7 h-7 rounded-xl bg-blue-100 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 flex items-center justify-center font-bold text-xs">1</span>
                <h2 class="text-sm font-bold text-slate-900 dark:text-white tracking-tight uppercase">Ringkasan Eksekutif (Executive Summary)</h2>
            </div>
            <p class="text-xs sm:text-sm text-slate-700 dark:text-slate-300 leading-relaxed font-normal">
                {{ $report->executive_summary }}
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div class="bg-white dark:bg-slate-900 rounded-3xl p-6 sm:p-7 shadow-xs border border-slate-200 dark:border-slate-800">
                <div class="flex items-center gap-2 mb-3 pb-3 border-b border-slate-100 dark:border-slate-800">
                    <span class="w-7 h-7 rounded-xl bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 flex items-center justify-center font-bold text-xs">2</span>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white tracking-tight uppercase">Temuan Kunci (Key Findings)</h2>
                </div>
                <div class="text-xs sm:text-sm text-slate-700 dark:text-slate-300 leading-relaxed whitespace-pre-line">{{ trim((string) $report->key_findings) }}</div>
            </div>

            <div class="bg-white dark:bg-slate-900 rounded-3xl p-6 sm:p-7 shadow-xs border border-slate-200 dark:border-slate-800">
                <div class="flex items-center gap-2 mb-3 pb-3 border-b border-slate-100 dark:border-slate-800">
                    <span class="w-7 h-7 rounded-xl bg-violet-100 dark:bg-violet-950/60 text-violet-700 dark:text-violet-300 flex items-center justify-center font-bold text-xs">3</span>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white tracking-tight uppercase">Kesimpulan Manajerial (Conclusions)</h2>
                </div>
                <p class="text-xs sm:text-sm text-slate-700 dark:text-slate-300 leading-relaxed">{{ $report->conclusions }}</p>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-3xl p-6 sm:p-7 shadow-xs border border-slate-200 dark:border-slate-800">
            <div class="flex items-center gap-2 mb-3 pb-3 border-b border-slate-100 dark:border-slate-800">
                <span class="w-7 h-7 rounded-xl bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 flex items-center justify-center font-bold text-xs">4</span>
                <h2 class="text-sm font-bold text-slate-900 dark:text-white tracking-tight uppercase">Identifikasi Permasalahan &amp; Titik Kritis (Issues Identified)</h2>
            </div>
            <div class="text-xs sm:text-sm text-rose-900 dark:text-rose-200 bg-rose-50/70 dark:bg-rose-950/30 p-4 rounded-2xl border border-rose-100 dark:border-rose-900 whitespace-pre-line leading-relaxed">{{ trim((string) $report->issues_identified) }}</div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div class="bg-white dark:bg-slate-900 rounded-3xl p-6 sm:p-7 shadow-xs border border-slate-200 dark:border-slate-800">
                <div class="flex items-center gap-2 mb-3 pb-3 border-b border-slate-100 dark:border-slate-800">
                    <span class="w-7 h-7 rounded-xl bg-amber-100 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 flex items-center justify-center font-bold text-xs">5</span>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white tracking-tight uppercase">Rekomendasi Strategis (Strategic Recommendations)</h2>
                </div>
                <div class="text-xs sm:text-sm text-slate-700 dark:text-slate-300 leading-relaxed whitespace-pre-line">{{ trim((string) $report->recommendations) }}</div>
            </div>

            <div class="bg-white dark:bg-slate-900 rounded-3xl p-6 sm:p-7 shadow-xs border border-slate-200 dark:border-slate-800">
                <div class="flex items-center gap-2 mb-3 pb-3 border-b border-slate-100 dark:border-slate-800">
                    <span class="w-7 h-7 rounded-xl bg-teal-100 dark:bg-teal-950/60 text-teal-700 dark:text-teal-300 flex items-center justify-center font-bold text-xs">6</span>
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white tracking-tight uppercase">Rencana Tindak Lanjut (Action Plan)</h2>
                </div>
                <div class="text-xs sm:text-sm text-slate-700 dark:text-slate-300 leading-relaxed whitespace-pre-line">{{ trim((string) $report->action_plan) }}</div>
            </div>
        </div>

        @php
            $supporting = is_array($report->supporting_data) ? $report->supporting_data : (is_string($report->supporting_data) ? json_decode($report->supporting_data, true) : []);
        @endphp
        @if(!empty($supporting) && is_array($supporting))
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-6 sm:p-7 shadow-xs border border-slate-200 dark:border-slate-800">
            <div class="flex items-center gap-2 mb-3 pb-3 border-b border-slate-100 dark:border-slate-800">
                <span class="w-7 h-7 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 flex items-center justify-center font-bold text-xs">7</span>
                <h2 class="text-sm font-bold text-slate-900 dark:text-white tracking-tight uppercase">Data Metrik Faktual Pendukung (Ground-Truth Database Metrics)</h2>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3">
                @foreach($supporting as $metricKey => $metricValue)
                    @continue(str_starts_with((string) $metricKey, '_'))
                    <div class="p-3.5 bg-slate-50 dark:bg-slate-800/70 border border-slate-100 dark:border-slate-800 rounded-2xl">
                        <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider truncate" title="{{ str_replace('_', ' ', (string) $metricKey) }}">
                            {{ str_replace('_', ' ', (string) $metricKey) }}
                        </div>
                        <div class="text-sm sm:text-base font-black text-slate-800 dark:text-white mt-1 break-words">
                            @if(is_array($metricValue))
                                {{ implode(', ', array_map(static fn ($v): string => is_scalar($v) ? (string) $v : (string) json_encode($v), $metricValue)) }}
                            @elseif(is_bool($metricValue))
                                {{ $metricValue ? 'Ya' : 'Tidak' }}
                            @elseif(is_numeric($metricValue))
                                @if(str_contains((string) $metricKey, 'amount') || str_contains((string) $metricKey, 'income') || str_contains((string) $metricKey, 'expense') || str_contains((string) $metricKey, 'balance') || str_contains((string) $metricKey, 'value'))
                                    Rp {{ number_format((float) $metricValue, 0, ',', '.') }}
                                @elseif(str_contains((string) $metricKey, 'pct'))
                                    {{ $metricValue }}%
                                @else
                                    {{ number_format((float) $metricValue, 0, ',', '.') }}
                                @endif
                            @else
                                {{ $metricValue }}
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
