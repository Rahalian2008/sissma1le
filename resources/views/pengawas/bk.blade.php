@extends('layouts.app')

@section('title', 'Monitoring Bimbingan & Konseling - Pengawas Pembina')

@section('content')
<div class="w-full max-w-7xl mx-auto space-y-6 pb-12">
    @include('pengawas.partials.header', [
        'pageTitle' => 'Monitoring Bimbingan & Konseling (BP/BK)',
        'pageSubtitle' => 'Pengawasan mutu dan jangkauan layanan BK (konseling, kunjungan rumah, panggilan orang tua, AKPD, sosiometri, psikotes, dan RPL) dengan tetap menjaga kerahasiaan kasus sensitif.',
    ])

    <!-- KPI 8 Layanan BK -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="text-[11px] font-bold text-slate-400 uppercase">Sesi Konseling</div>
            <div class="text-2xl font-black text-indigo-600 dark:text-indigo-400 mt-1">{{ number_format($bkMetrics['counseling_total']) }}</div>
            <div class="text-[10.5px] text-slate-500 mt-0.5">{{ number_format($bkMetrics['counseling_month']) }} bulan ini</div>
        </div>
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="text-[11px] font-bold text-slate-400 uppercase">Kunjungan Rumah</div>
            <div class="text-2xl font-black text-emerald-600 dark:text-emerald-400 mt-1">{{ number_format($bkMetrics['home_visits']) }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="text-[11px] font-bold text-slate-400 uppercase">Panggilan Ortu</div>
            <div class="text-2xl font-black text-amber-600 dark:text-amber-400 mt-1">{{ number_format($bkMetrics['parent_calls']) }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="text-[11px] font-bold text-slate-400 uppercase">Konferensi &amp; Alih Kasus</div>
            <div class="text-2xl font-black text-rose-600 dark:text-rose-400 mt-1">{{ number_format($bkMetrics['case_conferences'] + $bkMetrics['referrals']) }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="text-[11px] font-bold text-slate-400 uppercase">Curhat Online (Selesai)</div>
            <div class="text-2xl font-black text-sky-600 dark:text-sky-400 mt-1">{{ number_format($bkMetrics['curhat_resolved']) }}/{{ number_format($bkMetrics['curhat_total']) }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xs">
            <div class="text-[11px] font-bold text-slate-400 uppercase">Psikotes &amp; AKPD / RPL</div>
            <div class="text-2xl font-black text-purple-600 dark:text-purple-400 mt-1">{{ number_format($bkMetrics['psych_tests']) }}</div>
            <div class="text-[10.5px] text-slate-500 mt-0.5">{{ $bkMetrics['akpd_active'] }} AKPD • {{ $bkMetrics['rpl_count'] }} RPL</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Bidang Layanan BK -->
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
            <h2 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">🧭 Distribusi Bidang Layanan BK</h2>
            <div class="space-y-2.5 text-xs">
                @forelse($fieldBreakdown as $field => $cnt)
                    <div class="flex items-center justify-between p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                        <span class="font-bold text-slate-800 dark:text-slate-200">{{ $field ?: 'Umum' }}</span>
                        <span class="px-2.5 py-0.5 rounded-full bg-indigo-100 dark:bg-indigo-950 text-indigo-700 dark:text-indigo-300 font-black">{{ number_format($cnt) }} sesi</span>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">Belum ada data sesi konseling.</p>
                @endforelse
            </div>

            <div class="pt-3 border-t border-slate-100 dark:border-slate-800 grid grid-cols-2 gap-2 text-xs">
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60">
                    <div class="text-slate-400 text-[10.5px] font-bold uppercase">Sosiometri Kelas</div>
                    <div class="text-lg font-black text-slate-900 dark:text-white">{{ number_format($bkMetrics['sociometry_count']) }}</div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60">
                    <div class="text-slate-400 text-[10.5px] font-bold uppercase">Tracer Study Alumni</div>
                    <div class="text-lg font-black text-slate-900 dark:text-white">{{ number_format($bkMetrics['tracer_count']) }}</div>
                </div>
            </div>
        </div>

        <!-- Log Aktivitas Layanan Konseling (Kerahasiaan Terjaga) -->
        <div class="lg:col-span-2 bg-white dark:bg-slate-900 rounded-3xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <h2 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">🗂️ Riwayat Layanan Konseling Terbaru</h2>
                <span class="text-[11px] text-slate-500">Detail masalah sensitif dijaga sesuai kode etik kerahasiaan BK</span>
            </div>
            <div class="overflow-x-auto max-h-80">
                <table class="w-full text-xs text-left">
                    <thead class="text-[11px] uppercase text-slate-400 border-b border-slate-100 dark:border-slate-800">
                        <tr>
                            <th class="py-2 pr-3">Kode / Tanggal</th>
                            <th class="py-2 px-2">Bidang &amp; Jenis</th>
                            <th class="py-2 px-2">Guru BK</th>
                            <th class="py-2 pl-2 text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($recentSessions as $ses)
                            <tr>
                                <td class="py-2.5 pr-3">
                                    <div class="font-bold text-slate-900 dark:text-white">{{ $ses->session_code ?? ('#' . $ses->id) }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $ses->date ? \Carbon\Carbon::parse($ses->date)->format('d M Y') : '-' }}</div>
                                </td>
                                <td class="py-2.5 px-2">
                                    <div class="font-semibold text-slate-800 dark:text-slate-200">{{ $ses->field_of_service ?? '-' }} • {{ $ses->session_type ?? '-' }}</div>
                                    <div class="text-[11px] text-slate-500">
                                        {{ $ses->is_confidential ? '🔒 Sesi Rahasia' : ($ses->topic ?? '-') }}
                                    </div>
                                </td>
                                <td class="py-2.5 px-2 text-slate-600 dark:text-slate-300">{{ $ses->counselor->name ?? '-' }}</td>
                                <td class="py-2.5 pl-2 text-right">
                                    <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-[10.5px] font-bold">
                                        {{ $ses->status ?? '-' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-8 text-center text-slate-400">Belum ada sesi konseling tercatat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs space-y-3">
            <h2 class="text-sm font-extrabold text-slate-900 dark:text-white">🏠 Rekap Kunjungan Rumah (Home Visit)</h2>
            <div class="space-y-2 max-h-60 overflow-y-auto">
                @forelse($recentHomeVisits as $hv)
                    <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 text-xs flex items-center justify-between gap-2">
                        <div>
                            <div class="font-bold text-slate-900 dark:text-white">{{ $hv->student->name ?? 'Siswa' }} ({{ $hv->student->schoolClass->name ?? '-' }})</div>
                            <div class="text-[11px] text-slate-500">Guru BK: {{ $hv->counselor->name ?? '-' }} • {{ $hv->visit_date ? \Carbon\Carbon::parse($hv->visit_date)->format('d M Y') : '-' }}</div>
                        </div>
                        <span class="px-2 py-0.5 rounded bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 font-bold text-[10px]">{{ $hv->status ?? '-' }}</span>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">Belum ada catatan home visit.</p>
                @endforelse
            </div>
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 border border-slate-200 dark:border-slate-800 shadow-xs space-y-3">
            <h2 class="text-sm font-extrabold text-slate-900 dark:text-white">📞 Rekap Panggilan Orang Tua / Wali</h2>
            <div class="space-y-2 max-h-60 overflow-y-auto">
                @forelse($recentParentCalls as $pc)
                    <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 text-xs flex items-center justify-between gap-2">
                        <div>
                            <div class="font-bold text-slate-900 dark:text-white">{{ $pc->student->name ?? 'Siswa' }} ({{ $pc->student->schoolClass->name ?? '-' }})</div>
                            <div class="text-[11px] text-slate-500">Guru BK: {{ $pc->counselor->name ?? '-' }} • {{ $pc->call_date ? \Carbon\Carbon::parse($pc->call_date)->format('d M Y') : '-' }}</div>
                        </div>
                        <span class="px-2 py-0.5 rounded bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 font-bold text-[10px]">{{ $pc->status ?? '-' }}</span>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">Belum ada catatan panggilan orang tua.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
