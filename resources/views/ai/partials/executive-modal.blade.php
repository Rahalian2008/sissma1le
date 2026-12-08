<!-- Shared Modal AI Executive Analysis Result & Loading -->
<div id="aiModal" class="fixed inset-0 z-50 hidden bg-slate-950/75 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
    <div class="bg-white dark:bg-slate-900 rounded-2xl sm:rounded-3xl shadow-2xl border border-slate-200 dark:border-slate-800 w-full max-w-4xl max-h-[92vh] flex flex-col overflow-hidden">
        <!-- Modal Header -->
        <div class="px-5 sm:px-6 py-4 bg-gradient-to-r from-indigo-950 via-purple-950 to-slate-900 text-white flex items-center justify-between gap-3 shrink-0 border-b border-indigo-800/60">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-9 h-9 rounded-xl bg-purple-500/25 border border-purple-400/40 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-purple-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                </div>
                <div class="min-w-0">
                    <h3 class="font-bold text-sm sm:text-base leading-tight truncate">SIS-SMA1LE AI Assistant &bull; Analisis Eksekutif</h3>
                    <p id="aiModalSubtitle" class="text-[11px] text-purple-200/90 truncate">Memproses data agregat faktual real-time...</p>
                </div>
            </div>
            <button type="button" onclick="closeAiModal()" class="text-purple-200 hover:text-white p-1.5 rounded-lg hover:bg-white/10 cursor-pointer shrink-0" aria-label="Tutup">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>

        <!-- Modal Body -->
        <div id="aiModalBody" class="p-4 sm:p-6 overflow-y-auto space-y-5 text-xs text-slate-700 dark:text-slate-300 leading-relaxed">
            <!-- Loading Indicator -->
            <div id="aiLoading" class="py-14 text-center space-y-3">
                <div class="inline-block animate-spin rounded-full h-10 w-10 border-4 border-indigo-600 border-t-transparent"></div>
                <div class="font-bold text-sm text-slate-800 dark:text-white">Sedang Menganalisis Data Aktual Sekolah...</div>
                <div class="text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto">
                    Mengkalkulasi ground-truth kesiswaan, kepegawaian KP/KGB, realisasi kas BOSP/pajak, disposisi persuratan, sarpras KIB-KIR, gudang BHP, dan layanan publik.
                </div>
            </div>

            <!-- Content Area (populated dynamically) -->
            <div id="aiContent" class="hidden space-y-4"></div>
        </div>

        <!-- Modal Footer -->
        <div id="aiModalFooter" class="px-4 sm:px-6 py-3.5 bg-slate-50 dark:bg-slate-900/90 border-t border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2 shrink-0 hidden">
            <span class="text-[11px] text-slate-500 dark:text-slate-400">Terverifikasi dari database operasional SIS-SMA1LE</span>
            <div class="flex flex-wrap items-center gap-2">
                <a id="aiShowFullBtn" href="{{ route('ai.index') }}" class="px-3 py-1.5 text-xs font-semibold rounded-lg border border-indigo-200 dark:border-indigo-800 bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100 transition">
                    Buka Kajian Lengkap
                </a>
                <button type="button" onclick="copyAiReport()" class="px-3 py-1.5 text-xs font-semibold rounded-lg border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer">
                    Salin Teks
                </button>
                <a id="aiPrintBtn" href="#" target="_blank" class="px-3.5 py-1.5 text-xs font-bold rounded-lg bg-indigo-600 text-white hover:bg-indigo-700 transition">
                    Cetak / PDF
                </a>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    let currentReportText = '';
    let lastAiModule = 'executive_headmaster';

    function escapeAiHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatAiMetricValue(key, val) {
        if (Array.isArray(val)) {
            return escapeAiHtml(val.join(', '));
        }
        if (typeof val === 'number' || (typeof val === 'string' && val !== '' && !isNaN(Number(val)))) {
            const num = Number(val);
            if (key.includes('amount') || key.includes('income') || key.includes('expense') || key.includes('balance') || key.includes('value')) {
                return 'Rp ' + num.toLocaleString('id-ID');
            }
            if (key.includes('pct')) {
                return num + '%';
            }
            return num.toLocaleString('id-ID');
        }
        return escapeAiHtml(val);
    }

    function triggerAiAnalysis(moduleName = 'executive_headmaster', focusPrompt = '') {
        lastAiModule = moduleName;
        const modal = document.getElementById('aiModal');
        const loading = document.getElementById('aiLoading');
        const content = document.getElementById('aiContent');
        const footer = document.getElementById('aiModalFooter');
        const subtitle = document.getElementById('aiModalSubtitle');

        modal.classList.remove('hidden');
        loading.classList.remove('hidden');
        content.classList.add('hidden');
        content.innerHTML = '';
        footer.classList.add('hidden');
        subtitle.textContent = 'Menganalisis modul ' + moduleName + '...';

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

        fetch('{{ route('ai.generate') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                module: moduleName,
                period: 'Tahun Ajaran {{ date('Y') }}/{{ date('Y') + 1 }}',
                focus_prompt: focusPrompt || null
            })
        })
        .then(async res => {
            const json = await res.json().catch(() => null);
            if (!res.ok || !json || !json.success || !json.data) {
                const msg = json?.message || ('HTTP ' + res.status + ' saat memproses analisis AI');
                throw new Error(msg);
            }
            return json;
        })
        .then(res => {
            const d = res.data;
            loading.classList.add('hidden');
            content.classList.remove('hidden');
            footer.classList.remove('hidden');

            const secs = d.latency_ms ? ` (${(d.latency_ms / 1000).toFixed(1)}s)` : '';
            subtitle.textContent = `${d.module_label || moduleName} • ${d.period}${secs}`;

            const printUrl = d.print_url || `{{ url('/ai/reports') }}/${d.id}/print`;
            const showUrl = d.show_url || `{{ url('/ai/reports') }}/${d.id}`;
            document.getElementById('aiPrintBtn').href = printUrl;
            document.getElementById('aiShowFullBtn').href = showUrl;

            currentReportText = `=== RINGKASAN EKSEKUTIF ===\n${d.executive_summary}\n\n=== TEMUAN UTAMA ===\n${d.key_findings}\n\n=== KESIMPULAN ===\n${d.conclusions}\n\n=== PERMASALAHAN ===\n${d.issues_identified}\n\n=== REKOMENDASI ===\n${d.recommendations}\n\n=== RENCANA TINDAK LANJUT ===\n${d.action_plan}`;

            const score = d.health_score ?? d.supporting_data?.operational_health_score ?? null;
            const scoreBadge = score !== null
                ? `<span class="px-2.5 py-1 rounded-full text-[11px] font-black ${score >= 80 ? 'bg-emerald-100 text-emerald-800 border border-emerald-200' : 'bg-amber-100 text-amber-800 border border-amber-200'}">Skor Kesiapan: ${escapeAiHtml(score)}/100</span>`
                : '';

            const engineBadge = `<span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-indigo-100 text-indigo-800 border border-indigo-200">${escapeAiHtml(d.engine_used || 'SIS-SMA1LE Engine')}${secs}</span>`;

            const entries = d.supporting_data && typeof d.supporting_data === 'object'
                ? Object.entries(d.supporting_data).filter(([k]) => !k.startsWith('_') && !k.startsWith('operational_health')).slice(0, 8)
                : [];

            const metricsHtml = entries.length > 0
                ? `<div class="pt-2">
                        <div class="font-bold text-[11px] uppercase tracking-wider text-slate-500 mb-2">Cuplikan Metrik Faktual Database</div>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                            ${entries.map(([k, v]) => `
                                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200/80 dark:border-slate-700">
                                    <div class="text-[10px] font-semibold text-slate-400 uppercase truncate">${escapeAiHtml(k.replace(/_/g, ' '))}</div>
                                    <div class="text-xs font-black text-slate-800 dark:text-white mt-0.5 truncate">${formatAiMetricValue(k, v)}</div>
                                </div>
                            `).join('')}
                        </div>
                   </div>`
                : '';

            content.innerHTML = `
                <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-100 dark:border-slate-800">
                    <div class="flex flex-wrap items-center gap-2">${engineBadge}${scoreBadge}</div>
                </div>

                <div class="p-4 bg-purple-50/80 dark:bg-purple-950/30 border border-purple-200 dark:border-purple-800 rounded-2xl">
                    <div class="font-bold text-xs uppercase tracking-wider text-purple-900 dark:text-purple-300 mb-1">1. Ringkasan Eksekutif</div>
                    <p class="text-purple-950 dark:text-purple-100 font-medium">${escapeAiHtml(d.executive_summary)}</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="p-4 bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 rounded-2xl">
                        <div class="font-bold text-xs uppercase tracking-wider text-blue-900 dark:text-blue-300 mb-1.5">2. Temuan Utama</div>
                        <div class="whitespace-pre-line text-slate-700 dark:text-slate-200 font-medium">${escapeAiHtml(d.key_findings)}</div>
                    </div>
                    <div class="p-4 bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 rounded-2xl">
                        <div class="font-bold text-xs uppercase tracking-wider text-emerald-900 dark:text-emerald-300 mb-1.5">3. Kesimpulan</div>
                        <p class="text-slate-700 dark:text-slate-200 font-medium">${escapeAiHtml(d.conclusions)}</p>
                    </div>
                </div>

                <div class="p-4 bg-rose-50/70 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800 rounded-2xl">
                    <div class="font-bold text-xs uppercase tracking-wider text-rose-900 dark:text-rose-300 mb-1.5">4. Permasalahan &amp; Titik Perhatian</div>
                    <div class="whitespace-pre-line text-rose-950 dark:text-rose-200 font-medium">${escapeAiHtml(d.issues_identified)}</div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="p-4 bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 rounded-2xl">
                        <div class="font-bold text-xs uppercase tracking-wider text-amber-900 dark:text-amber-300 mb-1.5">5. Rekomendasi Tindakan</div>
                        <div class="whitespace-pre-line text-amber-950 dark:text-amber-100 font-medium">${escapeAiHtml(d.recommendations)}</div>
                    </div>
                    <div class="p-4 bg-indigo-50/70 dark:bg-indigo-950/30 border border-indigo-200 dark:border-indigo-800 rounded-2xl">
                        <div class="font-bold text-xs uppercase tracking-wider text-indigo-900 dark:text-indigo-300 mb-1.5">6. Rencana Tindak Lanjut</div>
                        <div class="whitespace-pre-line text-indigo-950 dark:text-indigo-100 font-medium">${escapeAiHtml(d.action_plan)}</div>
                    </div>
                </div>

                ${metricsHtml}
            `;
        })
        .catch(err => {
            loading.classList.add('hidden');
            content.classList.remove('hidden');
            subtitle.textContent = 'Analisis gagal diproses';
            content.innerHTML = `
                <div class="p-5 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-center space-y-3">
                    <div class="text-rose-700 dark:text-rose-300 font-bold text-sm">Gagal Memproses Analisis Eksekutif AI</div>
                    <p class="text-xs text-rose-600 dark:text-rose-200">${escapeAiHtml(err?.message || 'Terjadi gangguan jaringan/server.')}</p>
                    <button type="button" onclick="triggerAiAnalysis(lastAiModule)" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs cursor-pointer">
                        Coba Jalankan Ulang
                    </button>
                </div>
            `;
        });
    }

    function closeAiModal() {
        document.getElementById('aiModal').classList.add('hidden');
    }

    function copyAiReport() {
        navigator.clipboard?.writeText(currentReportText).then(() => {
            alert('Laporan analisis AI berhasil disalin ke clipboard!');
        });
    }
</script>
@endpush
