<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\QuranTadarusLog;
use App\Models\SchoolSetting;
use App\Models\Teacher;
use App\Models\User;
use App\Services\QuranDataService;
use App\Services\QuranTadarusService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class QuranTadarusController extends Controller
{
    public function __construct(
        private readonly QuranTadarusService $tadarusService,
    ) {}

    /**
     * Dashboard Tadarus Pribadi (Semua Warga Sekolah: Siswa, Guru, Kepala Sekolah, Staf TU).
     */
    public function index(): View
    {
        $user = Auth::user();
        $stats = $this->tadarusService->getPersonalStats($user);
        $allSurahs = QuranDataService::getAllSurahs();
        $featuredSurahs = QuranDataService::getFeaturedSurahs();
        $canViewReport = $user->canViewTadarusLeadershipReport();

        return view('quran.tadarus.index', compact(
            'user',
            'stats',
            'allSurahs',
            'featuredSurahs',
            'canViewReport',
        ));
    }

    /**
     * Memulai atau melanjutkan sesi tadarus digital aktif pada halaman Mushaf Digital.
     */
    public function start(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'surah_number' => ['required', 'integer', 'min:1', 'max:114'],
            'ayah_start' => ['nullable', 'integer', 'min:1', 'max:300'],
        ]);

        $user = Auth::user();
        $log = $this->tadarusService->startDigitalSession(
            $user,
            (int) $validated['surah_number'],
            (int) ($validated['ayah_start'] ?? 1),
            $request->ip(),
            $request->userAgent(),
        );

        return response()->json([
            'success' => true,
            'log' => [
                'id' => $log->id,
                'surah_number' => $log->surah_number,
                'surah_name' => $log->surah_name,
                'ayah_start' => $log->ayah_start,
                'active_seconds' => $log->active_seconds,
                'audio_seconds' => $log->audio_seconds,
                'max_scrolled_ayah' => $log->max_scrolled_ayah,
                'started_at' => $log->started_at?->toIso8601String(),
            ],
        ]);
    }

    /**
     * Memperbarui sinyal fokus baca aktif & progres scroll ayat.
     */
    public function heartbeat(Request $request, QuranTadarusLog $log): JsonResponse
    {
        $this->authorizeOwner($log);

        $validated = $request->validate([
            'active_delta_seconds' => ['required', 'integer', 'min:0', 'max:65'],
            'audio_delta_seconds' => ['nullable', 'integer', 'min:0', 'max:65'],
            'max_scrolled_ayah' => ['nullable', 'integer', 'min:1', 'max:300'],
        ]);

        $updated = $this->tadarusService->recordHeartbeat(
            $log,
            (int) $validated['active_delta_seconds'],
            (int) ($validated['audio_delta_seconds'] ?? 0),
            isset($validated['max_scrolled_ayah']) ? (int) $validated['max_scrolled_ayah'] : null,
        );

        return response()->json([
            'success' => true,
            'active_seconds' => $updated->active_seconds,
            'audio_seconds' => $updated->audio_seconds,
            'max_scrolled_ayah' => $updated->max_scrolled_ayah,
        ]);
    }

    /**
     * Menghasilkan soal verifikasi acak bertanda tangan HMAC dari rentang ayat yang dibaca.
     */
    public function checkpoint(Request $request, QuranTadarusLog $log): JsonResponse
    {
        $this->authorizeOwner($log);

        $meta = QuranDataService::getSurah($log->surah_number);
        $maxAyah = max(1, (int) ($meta['ayah_count'] ?? 300));

        $ayahStart = max(1, min((int) $request->query('ayah_start', $log->ayah_start), $maxAyah));
        $ayahEnd = max($ayahStart, min((int) $request->query('ayah_end', max($log->max_scrolled_ayah, $ayahStart)), $maxAyah));

        $challenge = $this->tadarusService->generateCheckpointChallenge($log, $ayahStart, $ayahEnd);
        $minExpectedSeconds = $this->tadarusService->calculateMinExpectedSeconds($log->surah_number, $ayahStart, $ayahEnd);

        return response()->json([
            'success' => true,
            'challenge' => $challenge,
            'active_seconds' => $log->active_seconds,
            'min_expected_seconds' => $minExpectedSeconds,
        ]);
    }

    /**
     * Menyelesaikan & mengevaluasi sesi baca Al-Qur'an Digital dengan validasi multi-lapis.
     */
    public function complete(Request $request, QuranTadarusLog $log): JsonResponse
    {
        $this->authorizeOwner($log);

        $validated = $request->validate([
            'ayah_start' => ['required', 'integer', 'min:1', 'max:300'],
            'ayah_end' => ['required', 'integer', 'min:1', 'max:300', 'gte:ayah_start'],
            'active_seconds' => ['required', 'integer', 'min:0', 'max:86400'],
            'audio_seconds' => ['nullable', 'integer', 'min:0', 'max:86400'],
            'max_scrolled_ayah' => ['required', 'integer', 'min:1', 'max:300'],
            'checkpoint_token' => ['nullable', 'string'],
            'selected_option_key' => ['nullable', 'string'],
            'reflection_note' => ['nullable', 'string', 'max:500'],
        ]);

        $result = $this->tadarusService->completeDigitalSession(
            $log,
            (int) $validated['ayah_start'],
            (int) $validated['ayah_end'],
            (int) $validated['active_seconds'],
            (int) ($validated['audio_seconds'] ?? 0),
            (int) $validated['max_scrolled_ayah'],
            $validated['checkpoint_token'] ?? null,
            $validated['selected_option_key'] ?? null,
            $validated['reflection_note'] ?? null,
            $request->ip(),
        );

        /** @var QuranTadarusLog $savedLog */
        $savedLog = $result['log'];

        return response()->json([
            'success' => true,
            'summary' => $result['summary'],
            'log' => [
                'id' => $savedLog->id,
                'verification_status' => $savedLog->verification_status,
                'status_label' => $savedLog->status_label,
                'validity_score' => $savedLog->validity_score,
                'flag_reason' => $savedLog->flag_reason,
                'total_ayahs' => $savedLog->total_ayahs,
                'active_seconds' => $savedLog->active_seconds,
                'min_expected_seconds' => $savedLog->min_expected_seconds,
                'checkpoint_passed' => $savedLog->checkpoint_passed,
            ],
        ]);
    }

    /**
     * Catat laporan tadarus Mushaf Cetak (non-layar) dengan status jujur Menunggu Verifikasi Manual.
     */
    public function storeManual(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'surah_number' => ['required', 'integer', 'min:1', 'max:114'],
            'ayah_start' => ['required', 'integer', 'min:1', 'max:300'],
            'ayah_end' => ['required', 'integer', 'min:1', 'max:300', 'gte:ayah_start'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:240'],
            'witness_name' => ['required', 'string', 'min:3', 'max:120'],
            'reflection_note' => ['nullable', 'string', 'max:500'],
            'reading_date' => ['nullable', 'date', 'before_or_equal:today'],
        ]);

        $meta = QuranDataService::getSurah((int) $validated['surah_number']);
        $maxAyah = (int) ($meta['ayah_count'] ?? 300);
        if ((int) $validated['ayah_end'] > $maxAyah) {
            return back()
                ->withInput()
                ->with('error', "Surat {$meta['name']} hanya memiliki {$maxAyah} ayat.");
        }

        $log = $this->tadarusService->recordManualPrintSession(
            Auth::user(),
            (int) $validated['surah_number'],
            (int) $validated['ayah_start'],
            (int) $validated['ayah_end'],
            (int) $validated['duration_minutes'],
            $validated['witness_name'],
            $validated['reflection_note'] ?? null,
            $validated['reading_date'] ?? null,
            $request->ip(),
        );

        return redirect()
            ->route('quran.tadarus.index')
            ->with('success', "Laporan Tadarus Mushaf Cetak ({$log->surah_name} Ayat {$log->ayah_start}–{$log->ayah_end}) berhasil dicatat dan menunggu verifikasi Pembina/Pimpinan.");
    }

    /**
     * Laporan Monitoring & Audit Tadarus Pimpinan (Siswa, Guru, Kepala Sekolah, Staf TU).
     */
    public function report(Request $request): View
    {
        $user = Auth::user();
        if (! $user->canViewTadarusLeadershipReport()) {
            abort(403, 'Hanya Kepala Sekolah, Koordinator Keagamaan, Wakasek, Wali Kelas, atau Admin yang dapat mengakses Laporan Tadarus Pimpinan.');
        }

        $filters = $request->only([
            'period',
            'date',
            'start_date',
            'end_date',
            'group',
            'class_id',
            'status',
            'search',
        ]);

        $report = $this->tadarusService->getLeadershipReport($user, $filters);

        return view('quran.tadarus.report', array_merge($report, [
            'user' => $user,
            'groupLabels' => QuranTadarusLog::participantGroupLabels(),
            'statusLabels' => QuranTadarusLog::verificationStatusLabels(),
        ]));
    }

    /**
     * Cetak Laporan Resmi Tadarus Al-Qur'an Warga Sekolah (A4 / F4 dengan KOP Resmi).
     */
    public function printReport(Request $request): View
    {
        $user = Auth::user();
        if (! $user->canViewTadarusLeadershipReport()) {
            abort(403, 'Anda tidak memiliki izin mencetak Laporan Tadarus Pimpinan.');
        }

        $filters = $request->only([
            'period',
            'date',
            'start_date',
            'end_date',
            'group',
            'class_id',
            'status',
            'search',
        ]);

        $report = $this->tadarusService->getLeadershipReport($user, $filters);
        $signatories = $this->resolvePrintSignatories();

        return view('quran.tadarus.print_report', array_merge($report, $signatories, [
            'user' => $user,
            'groupLabels' => QuranTadarusLog::participantGroupLabels(),
            'statusLabels' => QuranTadarusLog::verificationStatusLabels(),
        ]));
    }

    /**
     * Halaman Ranking Mingguan, Bulanan & Rentang Tanggal Tadarus (Ayat Terbanyak) untuk Siswa, Guru, dan Staf TU.
     */
    public function ranking(Request $request): View
    {
        $user = Auth::user();
        $filters = $request->only(['period', 'date', 'start_date', 'end_date', 'category']);
        $ranking = $this->tadarusService->getRankingLeaderboard($filters);
        $roleContext = $this->tadarusService->resolveRoleDashboardContext($user);
        $canIssueCertificates = $user->canViewTadarusLeadershipReport();

        return view('quran.tadarus.ranking', array_merge($ranking, [
            'user' => $user,
            'roleContext' => $roleContext,
            'canIssueCertificates' => $canIssueCertificates,
        ]));
    }

    /**
     * Cetak Piagam Penghargaan Resmi Ayat Terbanyak (Tadarus Award SMAN 1 Lengkong).
     */
    public function printCertificate(Request $request, User $user): View|RedirectResponse
    {
        $viewer = Auth::user();
        $rawPeriod = (string) $request->query('period', '');
        $date = $request->query('date');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');
        $categoryGroup = $request->query('category');

        if ($rawPeriod === 'custom' || ($rawPeriod === '' && ($startDate || $endDate))) {
            $period = 'custom';
        } elseif ($rawPeriod === 'monthly') {
            $period = 'monthly';
        } else {
            $period = 'weekly';
        }

        if ($request->boolean('auto_winner') && $viewer->canViewTadarusLeadershipReport()) {
            $ranking = $this->tadarusService->getRankingLeaderboard([
                'period' => $period,
                'date' => $date,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ]);
            $targetCat = $categoryGroup && isset($ranking['categories'][$categoryGroup])
                ? $categoryGroup
                : QuranTadarusLog::resolveParticipantGroup($user);
            $winner = isset($ranking['categories'][$targetCat])
                ? $ranking['categories'][$targetCat]['rows']->first()
                : null;

            if (! $winner || (int) ($winner['total_ayahs'] ?? 0) <= 0) {
                return redirect()
                    ->route('quran.tadarus.ranking', [
                        'period' => $period,
                        'date' => $date,
                        'start_date' => $startDate,
                        'end_date' => $endDate,
                        'category' => $targetCat,
                    ])
                    ->with('error', 'Belum ada peserta dengan capaian ayat terverifikasi pada rentang tanggal tersebut untuk kategori ini.');
            }

            if ((int) $winner['user_id'] !== (int) $user->id) {
                return redirect()
                    ->route('quran.tadarus.certificate', [
                        'user' => $winner['user_id'],
                        'period' => $period,
                        'date' => $date,
                        'start_date' => $startDate,
                        'end_date' => $endDate,
                        'category' => $targetCat,
                    ])
                    ->with('info', "Menampilkan piagam peraih peringkat #1 pada periode terpilih: {$winner['name']}.");
            }
        }

        $certData = $this->tadarusService->getCertificateData(
            $user,
            $period,
            $date,
            $categoryGroup,
            $startDate,
            $endDate
        );

        if (! $certData) {
            return redirect()
                ->route('quran.tadarus.ranking', [
                    'period' => $period,
                    'date' => $date,
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'category' => $categoryGroup ?: 'all',
                ])
                ->with('error', 'Peserta belum memiliki capaian ayat terverifikasi pada periode tersebut untuk dicetak piagam.');
        }

        $isTopThreeSelf = (int) $viewer->id === (int) $user->id && (int) ($certData['entry']['rank'] ?? 99) <= 3;
        if (! $viewer->canViewTadarusLeadershipReport() && ! $isTopThreeSelf) {
            abort(403, 'Hanya Pimpinan/Koordinator Keagamaan atau peraih Peringkat 3 Besar bersangkutan yang dapat mencetak Piagam Penghargaan.');
        }

        $signatories = $this->resolvePrintSignatories();

        return view('quran.tadarus.certificate_print', array_merge($certData, $signatories, [
            'canSwitchWinner' => $viewer->canViewTadarusLeadershipReport(),
        ]));
    }

    /**
     * Mengambil metadata sekolah serta penandatangan resmi Kepala Sekolah & Koordinator Keagamaan.
     *
     * @return array{school: array<string, mixed>, headmasterName: string, headmasterNip: string, coordinatorName: string, coordinatorNip: string, printedAt: Carbon}
     */
    protected function resolvePrintSignatories(): array
    {
        $school = SchoolSetting::allAsAssoc();

        // Utamakan pengaturan resmi Kepala Sekolah (SchoolSetting), fallback ke Master PTK bila kosong
        $headmasterRecord = Teacher::query()
            ->where('is_active', true)
            ->where('position', 'like', '%Kepala Sekolah%')
            ->first();

        $headmasterName = SchoolSetting::get('headmaster_name')
            ?: ($school['headmaster_name'] ?? $headmasterRecord?->formatted_name ?: 'Pian Sopian, S.Pd., M.M.Pd');
        $headmasterNip = SchoolSetting::get('headmaster_nip')
            ?: ($school['headmaster_nip'] ?? $headmasterRecord?->nip ?: '198009132008011005');

        $coordinatorUser = User::query()
            ->where('is_active', true)
            ->where(function ($q) {
                $q->where('role', 'koordinator_keagamaan')
                    ->orWhere('roles', 'like', '%koordinator_keagamaan%')
                    ->orWhereHas('roles', fn ($rq) => $rq->where('name', 'koordinator_keagamaan'));
            })
            ->with(['teacher', 'roles'])
            ->first();

        $coordinatorName = $coordinatorUser?->getOfficialName() ?: 'Koordinator Program Keagamaan';
        $coordinatorNip = $coordinatorUser?->getOfficialNip() ?: '-';

        return [
            'school' => $school,
            'headmasterName' => $headmasterName,
            'headmasterNip' => $headmasterNip,
            'coordinatorName' => $coordinatorName,
            'coordinatorNip' => $coordinatorNip,
            'printedAt' => Carbon::now('Asia/Jakarta'),
        ];
    }

    /**
     * Audit manual (Setujui atau Tolak) oleh Pimpinan / Koordinator Keagamaan / Wali Kelas.
     */
    public function review(Request $request, QuranTadarusLog $log): RedirectResponse
    {
        $user = Auth::user();
        if (! $this->canAuditLog($user, $log)) {
            abort(403, 'Anda tidak memiliki kewenangan mengaudit log tadarus ini.');
        }

        $validated = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'review_note' => ['nullable', 'string', 'max:255'],
        ]);

        $oldStatus = $log->verification_status;
        $updated = $this->tadarusService->auditLog(
            $log,
            $user,
            $validated['decision'],
            $validated['review_note'] ?? null,
        );

        AuditLog::log(
            'TADARUS_AUDIT',
            QuranTadarusLog::class,
            $updated->id,
            ['verification_status' => $oldStatus],
            [
                'verification_status' => $updated->verification_status,
                'review_note' => $updated->review_note,
            ]
        );

        $label = $validated['decision'] === 'approve' ? 'disetujui' : 'ditolak';

        return back()->with('success', "Catatan tadarus atas nama {$updated->user?->name} ({$updated->surah_name}) berhasil {$label}.");
    }

    protected function authorizeOwner(QuranTadarusLog $log): void
    {
        if ((int) $log->user_id !== (int) Auth::id()) {
            abort(403, 'Sesi tadarus ini bukan milik akun Anda.');
        }
    }

    protected function canAuditLog(User $user, QuranTadarusLog $log): bool
    {
        return $user->canAuditTadarusLog($log);
    }
}
