<?php

namespace App\Services;

use App\Models\QuranTadarusLog;
use App\Models\SchoolClass;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class QuranTadarusService
{
    public const DAILY_TARGET_AYAHS = 10;

    /**
     * Memulai atau melanjutkan sesi baca Al-Qur'an Digital untuk pengguna saat ini.
     */
    public function startDigitalSession(
        User $user,
        int $surahNumber,
        int $ayahStart = 1,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): QuranTadarusLog {
        $meta = QuranDataService::getSurah($surahNumber);
        if (! $meta) {
            throw new \InvalidArgumentException('Nomor surat tidak valid.');
        }

        $maxAyah = max(1, (int) $meta['ayah_count']);
        $safeStart = max(1, min($ayahStart, $maxAyah));
        $now = Carbon::now('Asia/Jakarta');
        $today = $now->toDateString();

        // Cari sesi yang masih berjalan untuk user & surah yang sama pada hari ini (maksimal jeda < 2 jam)
        $existing = QuranTadarusLog::query()
            ->where('user_id', $user->id)
            ->where('surah_number', $surahNumber)
            ->where('reading_mode', QuranTadarusLog::MODE_DIGITAL)
            ->where('verification_status', QuranTadarusLog::STATUS_IN_PROGRESS)
            ->where('reading_date', $today)
            ->where('started_at', '>=', $now->copy()->subHours(2))
            ->latest('id')
            ->first();

        if ($existing) {
            $existing->update([
                'last_heartbeat_at' => $now,
                'max_scrolled_ayah' => max((int) $existing->max_scrolled_ayah, $safeStart),
            ]);

            return $existing->fresh();
        }

        $group = QuranTadarusLog::resolveParticipantGroup($user);
        $classId = $group === QuranTadarusLog::GROUP_SISWA ? ($user->student?->class_id) : null;

        return QuranTadarusLog::create([
            'user_id' => $user->id,
            'participant_group' => $group,
            'school_class_id' => $classId,
            'surah_number' => $surahNumber,
            'surah_name' => $meta['name'],
            'juz_number' => (int) ($meta['juz'] ?? 1),
            'ayah_start' => $safeStart,
            'ayah_end' => $safeStart,
            'total_ayahs' => 1,
            'reading_mode' => QuranTadarusLog::MODE_DIGITAL,
            'started_at' => $now,
            'last_heartbeat_at' => $now,
            'reading_date' => $today,
            'active_seconds' => 0,
            'audio_seconds' => 0,
            'min_expected_seconds' => $this->calculateMinExpectedSeconds($surahNumber, $safeStart, $safeStart),
            'max_scrolled_ayah' => $safeStart,
            'scroll_coverage_pct' => 100,
            'validity_score' => 0,
            'verification_status' => QuranTadarusLog::STATUS_IN_PROGRESS,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent ? Str::limit($userAgent, 250, '') : null,
        ]);
    }

    /**
     * Memperbarui sinyal fokus aktif (heartbeat) & progres scroll ayat selama sesi membaca berlangsung.
     */
    public function recordHeartbeat(
        QuranTadarusLog $log,
        int $activeDeltaSeconds,
        int $audioDeltaSeconds = 0,
        ?int $maxScrolledAyah = null
    ): QuranTadarusLog {
        if ($log->verification_status !== QuranTadarusLog::STATUS_IN_PROGRESS) {
            return $log;
        }

        $now = Carbon::now('Asia/Jakarta');
        $meta = QuranDataService::getSurah($log->surah_number);
        $maxAyah = max(1, (int) ($meta['ayah_count'] ?? 1));

        // Cegah manipulasi lonjakan detik jauh melebihi selisih waktu server sejak dimulai
        $wallClockMax = max(0, (int) $log->started_at->diffInSeconds($now)) + 5;
        $safeDelta = max(0, min($activeDeltaSeconds, 65));
        $newActiveSeconds = min((int) $log->active_seconds + $safeDelta, $wallClockMax);

        $safeAudioDelta = max(0, min($audioDeltaSeconds, 65));
        $newAudioSeconds = min((int) $log->audio_seconds + $safeAudioDelta, $wallClockMax);

        $newMaxScrolled = (int) $log->max_scrolled_ayah;
        if ($maxScrolledAyah !== null) {
            $clampedScroll = max(1, min($maxScrolledAyah, $maxAyah));
            $newMaxScrolled = max($newMaxScrolled, $clampedScroll);
        }

        $log->update([
            'last_heartbeat_at' => $now,
            'active_seconds' => $newActiveSeconds,
            'audio_seconds' => $newAudioSeconds,
            'max_scrolled_ayah' => $newMaxScrolled,
        ]);

        return $log->fresh();
    }

    /**
     * Menghitung estimasi durasi minimal realistis (detik) untuk rentang ayat tertentu.
     */
    public function calculateMinExpectedSeconds(int $surahNumber, int $ayahStart, int $ayahEnd): int
    {
        $start = max(1, $ayahStart);
        $end = max($start, $ayahEnd);
        $totalAyahs = ($end - $start) + 1;

        $verses = $this->resolveSurahVersesSafely($surahNumber);
        if (! empty($verses)) {
            $charCount = 0;
            $matchedCount = 0;

            foreach ($verses as $verse) {
                $num = (int) ($verse['number'] ?? 0);
                if ($num >= $start && $num <= $end) {
                    $arabicClean = preg_replace('/\s+/u', '', (string) ($verse['arabic'] ?? ''));
                    $charCount += mb_strlen((string) $arabicClean, 'UTF-8');
                    $matchedCount++;
                }
            }

            if ($matchedCount > 0 && $charCount > 0) {
                // Rata-rata bacaan tartil moderat ~12 karakter Arab/detik, minimal 4 detik per ayat
                $charBased = (int) ceil($charCount / 12);

                return max($totalAyahs * 4, min($totalAyahs * 60, $charBased));
            }
        }

        return max(4, $totalAyahs * 4);
    }

    /**
     * Menghasilkan soal checkpoint anti-palsu bertanda tangan HMAC berdasarkan ayat yang benar-benar dibaca.
     *
     * @return array{checkpoint_ayah: int, arabic_preview: string, question: string, options: array<int, array{key: string, label: string}>, token: string}
     */
    public function generateCheckpointChallenge(QuranTadarusLog $log, int $ayahStart, int $ayahEnd): array
    {
        $meta = QuranDataService::getSurah($log->surah_number);
        $surahName = $meta['name'] ?? $log->surah_name;
        $maxAyah = max(1, (int) ($meta['ayah_count'] ?? $ayahEnd));

        $start = max(1, min($ayahStart, $maxAyah));
        $end = max($start, min($ayahEnd, $maxAyah));

        $verses = $this->resolveSurahVersesSafely($log->surah_number);
        $rangeVerses = array_values(array_filter(
            $verses,
            static fn (array $v): bool => ((int) ($v['number'] ?? 0)) >= $start
                && ((int) ($v['number'] ?? 0)) <= $end
                && mb_strlen(trim((string) ($v['translation'] ?? '')), 'UTF-8') >= 10
        ));

        $targetAyah = $end;
        $arabicPreview = '';
        $question = "Manakah terjemahan yang paling sesuai untuk Surat {$surahName} Ayat ke-{$end}?";
        $correctLabel = '';
        $distractors = [];

        if (! empty($rangeVerses)) {
            // Pilih ayat di sepertiga akhir rentang bacaan agar pembaca harus menyelesaikan bacaannya
            $pickIdx = (int) floor((count($rangeVerses) - 1) * 0.75);
            $targetVerse = $rangeVerses[$pickIdx] ?? end($rangeVerses);

            $targetAyah = (int) $targetVerse['number'];
            $arabicPreview = (string) ($targetVerse['arabic'] ?? '');
            $correctLabel = Str::limit(trim((string) $targetVerse['translation']), 145);
            $question = "Uji Pembacaan: Manakah arti yang tepat untuk Surat {$surahName} Ayat {$targetAyah} di atas?";

            // Pengecoh diambil dari ayat lain dalam surat yang sama
            foreach ($verses as $other) {
                $otherNum = (int) ($other['number'] ?? 0);
                $otherTrans = Str::limit(trim((string) ($other['translation'] ?? '')), 145);
                if ($otherNum !== $targetAyah && mb_strlen($otherTrans, 'UTF-8') >= 10 && $otherTrans !== $correctLabel) {
                    $distractors[$otherTrans] = $otherTrans;
                }
                if (count($distractors) >= 3) {
                    break;
                }
            }
        }

        // Fallback terjemahan dari daftar surah jika API sedang offline atau surat pendek (< 4 ayat)
        if ($correctLabel === '') {
            $surahTranslation = (string) ($meta['translation'] ?? 'Kebenaran Al-Qur\'an');
            $correctLabel = "Surat {$surahName} bermakna \"{$surahTranslation}\" ({$maxAyah} ayat, {$meta['type']})";
            $question = "Konfirmasi Surat Bacaan: Manakah keterangan yang benar tentang Surat {$surahName}?";
            $targetAyah = $end;
        }

        $fallbackPool = $this->getFallbackTranslationDistractors($surahName);
        foreach ($fallbackPool as $cand) {
            if (count($distractors) >= 3) {
                break;
            }
            if ($cand !== $correctLabel && ! isset($distractors[$cand])) {
                $distractors[$cand] = $cand;
            }
        }

        $nonce = Str::random(12);
        $rawOptions = array_merge([$correctLabel], array_slice(array_values($distractors), 0, 3));
        shuffle($rawOptions);

        $options = [];
        $correctKey = '';
        foreach ($rawOptions as $optText) {
            $optKey = $this->hashOptionKey($log->id, $nonce, $optText);
            if ($optText === $correctLabel) {
                $correctKey = $optKey;
            }
            $options[] = [
                'key' => $optKey,
                'label' => $optText,
            ];
        }

        $payload = [
            'log_id' => $log->id,
            'ayah' => $targetAyah,
            'question' => $question,
            'correct_key' => $correctKey,
            'expires_at' => Carbon::now('Asia/Jakarta')->addMinutes(90)->timestamp,
        ];

        $token = $this->encodeSignedToken($payload);

        return [
            'checkpoint_ayah' => $targetAyah,
            'arabic_preview' => $arabicPreview,
            'question' => $question,
            'options' => $options,
            'token' => $token,
        ];
    }

    /**
     * Menyelesaikan sesi membaca Al-Qur'an Digital dan melakukan validasi keabsahan multi-lapis.
     *
     * @return array{log: QuranTadarusLog, summary: string}
     */
    public function completeDigitalSession(
        QuranTadarusLog $log,
        int $ayahStart,
        int $ayahEnd,
        int $reportedActiveSeconds,
        int $reportedAudioSeconds,
        int $maxScrolledAyah,
        ?string $checkpointToken,
        ?string $selectedOptionKey,
        ?string $reflectionNote = null,
        ?string $ipAddress = null
    ): array {
        $now = Carbon::now('Asia/Jakarta');
        $meta = QuranDataService::getSurah($log->surah_number);
        $maxAyah = max(1, (int) ($meta['ayah_count'] ?? $ayahEnd));

        $safeStart = max(1, min($ayahStart, $maxAyah));
        $safeEnd = max($safeStart, min($ayahEnd, $maxAyah));
        $totalAyahs = ($safeEnd - $safeStart) + 1;

        // Batas atas detik yang diakui = waktu berjalan nyata di server sejak started_at
        $wallClockElapsed = max(0, (int) $log->started_at->diffInSeconds($now)) + 5;
        $effectiveActive = min(max((int) $log->active_seconds, max(0, $reportedActiveSeconds)), $wallClockElapsed);
        $effectiveAudio = min(max((int) $log->audio_seconds, max(0, $reportedAudioSeconds)), $wallClockElapsed);

        $safeScrollMax = max((int) $log->max_scrolled_ayah, max($safeStart, min($maxScrolledAyah, $maxAyah)));
        $coveredAyahs = max(1, min($totalAyahs, ($safeScrollMax - $safeStart) + 1));
        $scrollCoveragePct = (int) min(100, round(($coveredAyahs / $totalAyahs) * 100));

        $minExpected = $this->calculateMinExpectedSeconds($log->surah_number, $safeStart, $safeEnd);

        // Evaluasi Uji Pemahaman Ayat (HMAC Token)
        $decodedToken = $this->decodeSignedToken($checkpointToken);
        $checkpointValidToken = $decodedToken !== null
            && (int) ($decodedToken['log_id'] ?? 0) === (int) $log->id
            && (int) ($decodedToken['expires_at'] ?? 0) >= $now->timestamp;

        $checkpointPassed = $checkpointValidToken
            && ! empty($selectedOptionKey)
            && hash_equals((string) ($decodedToken['correct_key'] ?? ''), (string) $selectedOptionKey);

        // Skor Multi-Lapis (Total 100 poin)
        $reasons = [];
        $score = 0;

        // Lapis 1: Durasi Baca Wajar (45 poin)
        $paceRatio = $effectiveActive / max(1, $minExpected);
        if ($paceRatio >= 1.0) {
            $score += 45;
        } elseif ($paceRatio >= 0.75) {
            $score += 38;
        } else {
            $score += (int) round(min(25, $paceRatio * 25));
            $reasons[] = "Durasi baca terlalu cepat ({$effectiveActive} dtk vs minimal wajar {$minExpected} dtk untuk {$totalAyahs} ayat)";
        }

        // Lapis 2: Jangkauan Ayat di Layar atau Audio Murottal (20 poin)
        $hasScrollProof = $totalAyahs <= 3 || $scrollCoveragePct >= 60;
        $hasAudioProof = $effectiveAudio >= (int) floor($minExpected * 0.5);
        if ($hasScrollProof || $hasAudioProof) {
            $score += 20;
        } else {
            $score += 5;
            $reasons[] = "Jangkauan ayat pada layar baru mencapai {$scrollCoveragePct}% (ayat ke-{$safeScrollMax} dari {$safeEnd})";
        }

        // Lapis 3: Lulus Checkpoint Uji Pemahaman Ayat (35 poin)
        if ($checkpointPassed) {
            $score += 35;
        } else {
            $reasons[] = 'Jawaban uji pemahaman ayat checkpoint tidak sesuai atau belum diselesaikan';
        }

        $score = max(0, min(100, $score));

        $meetsMinDuration = $effectiveActive >= max(4, (int) ceil($minExpected * 0.75));
        $isVerified = $meetsMinDuration && $checkpointPassed && ($hasScrollProof || $hasAudioProof);

        $status = $isVerified ? QuranTadarusLog::STATUS_VERIFIED : QuranTadarusLog::STATUS_FLAGGED;
        $flagReason = $isVerified ? null : implode('; ', $reasons);

        $log->update([
            'ayah_start' => $safeStart,
            'ayah_end' => $safeEnd,
            'total_ayahs' => $totalAyahs,
            'completed_at' => $now,
            'reading_date' => $log->reading_date?->toDateString() ?? $now->toDateString(),
            'last_heartbeat_at' => $now,
            'active_seconds' => $effectiveActive,
            'audio_seconds' => $effectiveAudio,
            'min_expected_seconds' => $minExpected,
            'max_scrolled_ayah' => $safeScrollMax,
            'scroll_coverage_pct' => $scrollCoveragePct,
            'checkpoint_ayah' => $decodedToken['ayah'] ?? $safeEnd,
            'checkpoint_question' => $decodedToken['question'] ?? null,
            'checkpoint_passed' => $checkpointPassed,
            'reflection_note' => $reflectionNote ? trim($reflectionNote) : null,
            'validity_score' => $score,
            'verification_status' => $status,
            'flag_reason' => $flagReason,
            'ip_address' => $ipAddress ?? $log->ip_address,
        ]);

        $summary = $isVerified
            ? "Alhamdulillah! Tadarus Surat {$log->surah_name} Ayat {$safeStart}–{$safeEnd} ({$totalAyahs} ayat) TERVERIFIKASI SISTEM (Skor Keabsahan {$score}%)."
            : "Tadarus tercatat sebagai Indikasi Anomali / Perlu Tinjauan ({$flagReason}). Skor keabsahan: {$score}%.";

        return [
            'log' => $log->fresh(),
            'summary' => $summary,
        ];
    }

    /**
     * Mencatat laporan tadarus Mushaf Cetak (non-layar) yang secara jujur masuk antrean Verifikasi Manual Pimpinan/Saksi.
     */
    public function recordManualPrintSession(
        User $user,
        int $surahNumber,
        int $ayahStart,
        int $ayahEnd,
        int $durationMinutes,
        string $witnessName,
        ?string $reflectionNote = null,
        ?string $readingDate = null,
        ?string $ipAddress = null
    ): QuranTadarusLog {
        $meta = QuranDataService::getSurah($surahNumber);
        if (! $meta) {
            throw new \InvalidArgumentException('Nomor surat tidak valid.');
        }

        $maxAyah = max(1, (int) $meta['ayah_count']);
        $safeStart = max(1, min($ayahStart, $maxAyah));
        $safeEnd = max($safeStart, min($ayahEnd, $maxAyah));
        $totalAyahs = ($safeEnd - $safeStart) + 1;
        $activeSeconds = max(60, $durationMinutes * 60);
        $minExpected = $this->calculateMinExpectedSeconds($surahNumber, $safeStart, $safeEnd);

        $now = Carbon::now('Asia/Jakarta');
        $dateStr = $readingDate ?: $now->toDateString();
        $group = QuranTadarusLog::resolveParticipantGroup($user);
        $classId = $group === QuranTadarusLog::GROUP_SISWA ? ($user->student?->class_id) : null;

        // Skor awal laporan mushaf cetak maksimal 65% sampai disetujui oleh pembina/pimpinan
        $initialScore = $activeSeconds >= $minExpected ? 65 : 40;
        $flagNote = 'Laporan Mushaf Cetak (saksi: '.trim($witnessName).') menunggu verifikasi pembina/pimpinan.';

        return QuranTadarusLog::create([
            'user_id' => $user->id,
            'participant_group' => $group,
            'school_class_id' => $classId,
            'surah_number' => $surahNumber,
            'surah_name' => $meta['name'],
            'juz_number' => (int) ($meta['juz'] ?? 1),
            'ayah_start' => $safeStart,
            'ayah_end' => $safeEnd,
            'total_ayahs' => $totalAyahs,
            'reading_mode' => QuranTadarusLog::MODE_CETAK,
            'started_at' => $now->copy()->subSeconds($activeSeconds),
            'last_heartbeat_at' => $now,
            'completed_at' => $now,
            'reading_date' => $dateStr,
            'active_seconds' => $activeSeconds,
            'audio_seconds' => 0,
            'min_expected_seconds' => $minExpected,
            'max_scrolled_ayah' => $safeEnd,
            'scroll_coverage_pct' => 100,
            'checkpoint_ayah' => $safeEnd,
            'checkpoint_question' => null,
            'checkpoint_passed' => null,
            'reflection_note' => $reflectionNote ? trim($reflectionNote) : null,
            'witness_name' => trim($witnessName),
            'validity_score' => $initialScore,
            'verification_status' => QuranTadarusLog::STATUS_PENDING_MANUAL,
            'flag_reason' => $flagNote,
            'ip_address' => $ipAddress,
        ]);
    }

    /**
     * Audit manual oleh Pimpinan / Kepala Sekolah / Koordinator Keagamaan / Wali Kelas.
     */
    public function auditLog(QuranTadarusLog $log, User $reviewer, string $decision, ?string $note = null): QuranTadarusLog
    {
        $now = Carbon::now('Asia/Jakarta');
        $newStatus = $decision === 'approve'
            ? QuranTadarusLog::STATUS_APPROVED
            : QuranTadarusLog::STATUS_REJECTED;

        $log->update([
            'verification_status' => $newStatus,
            'validity_score' => $newStatus === QuranTadarusLog::STATUS_APPROVED ? max(85, (int) $log->validity_score) : 0,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => $now,
            'review_note' => $note ? trim($note) : null,
        ]);

        return $log->fresh(['user', 'reviewer']);
    }

    /**
     * Ringkasan statistik pribadi untuk halaman Dashboard Tadarus Saya.
     *
     * @return array<string, mixed>
     */
    public function getPersonalStats(User $user): array
    {
        $today = Carbon::now('Asia/Jakarta')->toDateString();

        $allCompleted = QuranTadarusLog::query()
            ->where('user_id', $user->id)
            ->where('verification_status', '!=', QuranTadarusLog::STATUS_IN_PROGRESS)
            ->orderByDesc('completed_at')
            ->orderByDesc('id')
            ->get();

        $validLogs = $allCompleted->filter(fn (QuranTadarusLog $l): bool => $l->isCountedValid());

        $todayValidAyahs = (int) $validLogs
            ->filter(fn (QuranTadarusLog $l): bool => $l->reading_date?->toDateString() === $today)
            ->sum('total_ayahs');

        $totalValidAyahs = (int) $validLogs->sum('total_ayahs');
        $totalValidSeconds = (int) $validLogs->sum('active_seconds');
        $uniqueSurahs = $validLogs->pluck('surah_number')->unique()->values();
        $flaggedCount = $allCompleted->whereIn('verification_status', [
            QuranTadarusLog::STATUS_FLAGGED,
            QuranTadarusLog::STATUS_PENDING_MANUAL,
        ])->count();

        // Hitung streak harian berturut-turut (mundur dari hari ini atau kemarin)
        $validDates = $validLogs
            ->map(fn (QuranTadarusLog $l): ?string => $l->reading_date?->toDateString())
            ->filter()
            ->unique()
            ->flip();

        $streak = 0;
        $cursor = Carbon::now('Asia/Jakarta')->startOfDay();
        if (! $validDates->has($cursor->toDateString())) {
            $cursor->subDay();
        }
        while ($validDates->has($cursor->toDateString())) {
            $streak++;
            $cursor->subDay();
        }

        // Progres per surat yang pernah dibaca valid
        $surahProgress = [];
        $allSurahs = QuranDataService::getAllSurahs();
        foreach ($validLogs->groupBy('surah_number') as $surahNum => $logs) {
            $maxEnd = (int) $logs->max('ayah_end');
            $totalAyahInSurah = (int) ($allSurahs[$surahNum]['ayah_count'] ?? $maxEnd);
            $surahProgress[$surahNum] = [
                'surah_number' => (int) $surahNum,
                'surah_name' => $allSurahs[$surahNum]['name'] ?? ($logs->first()->surah_name ?? ''),
                'max_ayah_end' => $maxEnd,
                'total_ayahs_in_surah' => $totalAyahInSurah,
                'pct' => (int) min(100, round(($maxEnd / max(1, $totalAyahInSurah)) * 100)),
                'sessions_count' => $logs->count(),
            ];
        }

        $lastReadLog = $allCompleted->first();

        return [
            'participant_group' => QuranTadarusLog::resolveParticipantGroup($user),
            'participant_group_label' => QuranTadarusLog::participantGroupLabels()[QuranTadarusLog::resolveParticipantGroup($user)] ?? 'Warga Sekolah',
            'daily_target_ayahs' => self::DAILY_TARGET_AYAHS,
            'today_valid_ayahs' => $todayValidAyahs,
            'today_target_pct' => (int) min(100, round(($todayValidAyahs / self::DAILY_TARGET_AYAHS) * 100)),
            'total_valid_ayahs' => $totalValidAyahs,
            'total_valid_sessions' => $validLogs->count(),
            'total_valid_minutes' => (int) round($totalValidSeconds / 60),
            'total_surahs_read' => $uniqueSurahs->count(),
            'streak_days' => $streak,
            'flagged_or_pending_count' => $flaggedCount,
            'surah_progress' => $surahProgress,
            'last_read_log' => $lastReadLog,
            'recent_logs' => $allCompleted->take(25),
        ];
    }

    /**
     * Menghitung rentang tanggal terstruktur untuk filter Laporan Pimpinan (Harian/Mingguan/Bulanan/Rentang).
     *
     * @return array{period: string, start_date: string, end_date: string, label: string}
     */
    public function resolvePeriodRange(string $period, ?string $referenceDate, ?string $startDate, ?string $endDate): array
    {
        $now = Carbon::now('Asia/Jakarta');
        $ref = $this->parseSafeDate($referenceDate, $now);

        if ($period === 'weekly') {
            $start = $ref->copy()->startOfWeek(Carbon::MONDAY);
            $end = $ref->copy()->endOfWeek(Carbon::SUNDAY);

            return [
                'period' => 'weekly',
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'label' => 'Mingguan: '.$start->translatedFormat('d M Y').' s.d. '.$end->translatedFormat('d M Y'),
            ];
        }

        if ($period === 'monthly') {
            $start = $ref->copy()->startOfMonth();
            $end = $ref->copy()->endOfMonth();

            return [
                'period' => 'monthly',
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'label' => 'Bulanan: '.$start->translatedFormat('F Y'),
            ];
        }

        if ($period === 'custom') {
            $s = $this->parseSafeDate($startDate, $now->copy()->startOfMonth());
            $e = $this->parseSafeDate($endDate, $now);
            if ($s->gt($e)) {
                [$s, $e] = [$e, $s];
            }

            return [
                'period' => 'custom',
                'start_date' => $s->toDateString(),
                'end_date' => $e->toDateString(),
                'label' => 'Periode: '.$s->translatedFormat('d M Y').' s.d. '.$e->translatedFormat('d M Y'),
            ];
        }

        return [
            'period' => 'daily',
            'start_date' => $ref->toDateString(),
            'end_date' => $ref->toDateString(),
            'label' => 'Harian: '.$ref->translatedFormat('l, d F Y'),
        ];
    }

    /**
     * Laporan Monitoring & Audit Tadarus Pimpinan (Siswa, Guru, Kepsek, TU) beserta daftar "Belum Tadarus".
     *
     * @param  array{period?: string, date?: string, start_date?: string, end_date?: string, group?: string, class_id?: int|string|null, status?: string, search?: string}  $filters
     * @return array<string, mixed>
     */
    public function getLeadershipReport(User $viewer, array $filters): array
    {
        $range = $this->resolvePeriodRange(
            (string) ($filters['period'] ?? 'daily'),
            $filters['date'] ?? null,
            $filters['start_date'] ?? null,
            $filters['end_date'] ?? null
        );

        $groupFilter = (string) ($filters['group'] ?? 'all');
        $classIdFilter = ! empty($filters['class_id']) ? (int) $filters['class_id'] : null;
        $statusFilter = (string) ($filters['status'] ?? 'all');
        $search = trim((string) ($filters['search'] ?? ''));

        $canAuditAll = $viewer->canAuditAllTadarus();
        $homeroomClassIds = [];
        if (! $canAuditAll && $viewer->hasRole('wali_kelas')) {
            $homeroomClassIds = $viewer->getHomeroomClasses()->pluck('id')->all();
            $groupFilter = QuranTadarusLog::GROUP_SISWA;
            if ($classIdFilter !== null && ! in_array($classIdFilter, $homeroomClassIds, true)) {
                $classIdFilter = $homeroomClassIds[0] ?? 0;
            }
        }

        // Ambil seluruh warga sekolah aktif sesuai cakupan filter
        $population = $this->getActiveSchoolParticipants($groupFilter, $classIdFilter, $homeroomClassIds, $search);
        $populationByGroup = $population->groupBy('participant_group');

        // Query semua log periode terpilih (kecuali in_progress)
        $baseLogQuery = QuranTadarusLog::query()
            ->with(['user.student.schoolClass', 'user.teacher', 'schoolClass', 'reviewer'])
            ->whereDate('reading_date', '>=', $range['start_date'])
            ->whereDate('reading_date', '<=', $range['end_date'])
            ->where('verification_status', '!=', QuranTadarusLog::STATUS_IN_PROGRESS);

        if (! $canAuditAll) {
            $baseLogQuery->where('participant_group', QuranTadarusLog::GROUP_SISWA)
                ->whereIn('school_class_id', ! empty($homeroomClassIds) ? $homeroomClassIds : [0]);
        }

        if ($groupFilter !== 'all') {
            $baseLogQuery->where('participant_group', $groupFilter);
        }

        if ($classIdFilter !== null) {
            $baseLogQuery->where('school_class_id', $classIdFilter);
        }

        if ($search !== '') {
            $baseLogQuery->where(function ($q) use ($search) {
                $q->where('surah_name', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('username', 'like', "%{$search}%")
                            ->orWhere('nip', 'like', "%{$search}%");
                    });
            });
        }

        $periodLogsAll = (clone $baseLogQuery)->orderByDesc('completed_at')->orderByDesc('id')->get();

        // Filter status hanya untuk tabel detail log
        $filteredLogs = match ($statusFilter) {
            'valid' => $periodLogsAll->filter(fn (QuranTadarusLog $l): bool => $l->isCountedValid())->values(),
            'flagged' => $periodLogsAll->whereIn('verification_status', [
                QuranTadarusLog::STATUS_FLAGGED,
                QuranTadarusLog::STATUS_PENDING_MANUAL,
            ])->values(),
            'rejected' => $periodLogsAll->where('verification_status', QuranTadarusLog::STATUS_REJECTED)->values(),
            default => $periodLogsAll->values(),
        };

        // Hitung keikutsertaan unik berbasis log yang valid vs sedang/butuh review
        $validLogs = $periodLogsAll->filter(fn (QuranTadarusLog $l): bool => $l->isCountedValid());
        $validUserIds = $validLogs->pluck('user_id')->unique()->flip();
        $attemptedUserIds = $periodLogsAll->pluck('user_id')->unique()->flip();

        // Ringkasan per Unsur Warga Sekolah (Siswa, Guru, Kepala Sekolah, Staf TU)
        $groupBreakdown = [];
        foreach (QuranTadarusLog::participantGroupLabels() as $key => $label) {
            if (! $canAuditAll && $key !== QuranTadarusLog::GROUP_SISWA) {
                continue;
            }
            $members = $populationByGroup->get($key, collect());
            $totalMembers = $members->count();
            $groupLogs = $periodLogsAll->where('participant_group', $key);
            $groupValidLogs = $validLogs->where('participant_group', $key);
            $participatingValid = $members->filter(fn (array $m): bool => $validUserIds->has($m['user_id']))->count();

            // Jika log berasal dari user yang masih valid tetapi belum masuk list filter class/active, tetap hitung
            if ($participatingValid === 0 && $groupValidLogs->isNotEmpty() && $totalMembers === 0) {
                $participatingValid = $groupValidLogs->pluck('user_id')->unique()->count();
            }

            $groupBreakdown[$key] = [
                'key' => $key,
                'label' => $label,
                'total_members' => $totalMembers,
                'valid_participants' => $participatingValid,
                'not_yet_count' => max(0, $totalMembers - $participatingValid),
                'participation_pct' => $totalMembers > 0 ? (int) round(($participatingValid / $totalMembers) * 100) : ($participatingValid > 0 ? 100 : 0),
                'valid_sessions' => $groupValidLogs->count(),
                'valid_ayahs' => (int) $groupValidLogs->sum('total_ayahs'),
                'valid_minutes' => (int) round($groupValidLogs->sum('active_seconds') / 60),
                'flagged_sessions' => $groupLogs->whereIn('verification_status', [
                    QuranTadarusLog::STATUS_FLAGGED,
                    QuranTadarusLog::STATUS_PENDING_MANUAL,
                ])->count(),
            ];
        }

        // Daftar warga sekolah yang BELUM melaksanakan tadarus terverifikasi pada periode ini
        $notYetParticipants = $population
            ->filter(fn (array $m): bool => ! $validUserIds->has($m['user_id']))
            ->map(function (array $m) use ($attemptedUserIds): array {
                $m['has_unverified_attempt'] = $attemptedUserIds->has($m['user_id']);

                return $m;
            })
            ->values();

        // Daftar pembaca paling aktif (Leaderboard Periode)
        $topReaders = $validLogs
            ->groupBy('user_id')
            ->map(function (Collection $logs): array {
                /** @var QuranTadarusLog $first */
                $first = $logs->first();
                $u = $first->user;

                return [
                    'user_id' => $first->user_id,
                    'name' => $u?->getOfficialName() ?: ($u?->name ?? 'Warga Sekolah'),
                    'group' => $first->participant_group,
                    'group_label' => $first->group_label,
                    'class_name' => $first->schoolClass?->name ?? $u?->student?->schoolClass?->name,
                    'sessions_count' => $logs->count(),
                    'total_ayahs' => (int) $logs->sum('total_ayahs'),
                    'total_minutes' => (int) round($logs->sum('active_seconds') / 60),
                    'avg_validity' => (int) round($logs->avg('validity_score')),
                ];
            })
            ->sortByDesc('total_ayahs')
            ->take(12)
            ->values();

        $totalMembers = $population->count();
        $totalValidParticipants = $population->filter(fn (array $m): bool => $validUserIds->has($m['user_id']))->count();

        $summary = [
            'total_members' => $totalMembers,
            'valid_participants' => $totalValidParticipants,
            'not_yet_participants' => max(0, $totalMembers - $totalValidParticipants),
            'participation_pct' => $totalMembers > 0 ? (int) round(($totalValidParticipants / $totalMembers) * 100) : 0,
            'total_sessions' => $periodLogsAll->count(),
            'valid_sessions' => $validLogs->count(),
            'valid_ayahs' => (int) $validLogs->sum('total_ayahs'),
            'valid_minutes' => (int) round($validLogs->sum('active_seconds') / 60),
            'flagged_sessions' => $periodLogsAll->whereIn('verification_status', [
                QuranTadarusLog::STATUS_FLAGGED,
                QuranTadarusLog::STATUS_PENDING_MANUAL,
            ])->count(),
            'rejected_sessions' => $periodLogsAll->where('verification_status', QuranTadarusLog::STATUS_REJECTED)->count(),
        ];

        $classesQuery = SchoolClass::query()->orderBy('name');
        if (! $canAuditAll) {
            $classesQuery->whereIn('id', ! empty($homeroomClassIds) ? $homeroomClassIds : [0]);
        }

        return [
            'range' => $range,
            'filters' => [
                'period' => $range['period'],
                'date' => $range['start_date'],
                'start_date' => $range['start_date'],
                'end_date' => $range['end_date'],
                'group' => $groupFilter,
                'class_id' => $classIdFilter,
                'status' => $statusFilter,
                'search' => $search,
            ],
            'can_audit_all' => $canAuditAll,
            'classes' => $classesQuery->get(),
            'summary' => $summary,
            'group_breakdown' => $groupBreakdown,
            'logs' => $filteredLogs,
            'not_yet_participants' => $notYetParticipants,
            'top_readers' => $topReaders,
        ];
    }

    /**
     * Daftar warga sekolah aktif (Siswa, Guru, Kepala Sekolah, TU) untuk mengukur partisipasi & daftar Belum Tadarus.
     *
     * @param  array<int, int>  $homeroomClassIds
     * @return Collection<int, array<string, mixed>>
     */
    protected function getActiveSchoolParticipants(
        string $groupFilter,
        ?int $classIdFilter,
        array $homeroomClassIds,
        string $search
    ): Collection {
        $users = User::query()
            ->where(function ($q) {
                $q->where('is_active', true)->orWhereNull('is_active');
            })
            ->with(['student.schoolClass', 'teacher', 'employee', 'roles'])
            ->orderBy('name')
            ->get();

        $result = collect();
        foreach ($users as $u) {
            // Abaikan akun orang tua murni
            if ($u->isParent() && ! $u->isStudent() && ! $u->teacher && ! $u->employee && ! $u->isAdmin()) {
                continue;
            }

            // Abaikan siswa non-aktif/alumni atau PTK non-aktif
            if ($u->student && $u->student->is_active === false && ! $u->teacher && ! $u->employee) {
                continue;
            }
            if ($u->teacher && $u->teacher->is_active === false && ! $u->student && ! $u->isAdmin()) {
                continue;
            }

            $group = QuranTadarusLog::resolveParticipantGroup($u);
            $classId = $group === QuranTadarusLog::GROUP_SISWA ? ($u->student?->class_id) : null;
            $className = $group === QuranTadarusLog::GROUP_SISWA ? ($u->student?->schoolClass?->name) : null;

            if (! empty($homeroomClassIds) && $group === QuranTadarusLog::GROUP_SISWA && ! in_array((int) $classId, $homeroomClassIds, true)) {
                continue;
            }
            if ($groupFilter !== 'all' && $group !== $groupFilter) {
                continue;
            }
            if ($classIdFilter !== null && (int) $classId !== $classIdFilter) {
                continue;
            }

            $displayName = $u->getOfficialName();
            if ($displayName === 'Petugas' || $displayName === '') {
                $displayName = $u->name;
            }

            $identifier = $u->student?->nisn ?? $u->teacher?->nip ?? $u->employee?->nip ?? $u->nip ?? $u->username ?? '-';

            if ($search !== '') {
                $haystack = strtolower($displayName.' '.$u->name.' '.$identifier.' '.($className ?? ''));
                if (! str_contains($haystack, strtolower($search))) {
                    continue;
                }
            }

            $result->push([
                'user_id' => $u->id,
                'name' => $displayName,
                'identifier' => $identifier,
                'participant_group' => $group,
                'group_label' => QuranTadarusLog::participantGroupLabels()[$group] ?? ucfirst($group),
                'school_class_id' => $classId,
                'class_name' => $className,
            ]);
        }

        return $result;
    }

    /**
     * Ambil ayat surah tanpa gagal apabila koneksi eksternal lambat atau sedang offline.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function resolveSurahVersesSafely(int $surahNumber): array
    {
        $cached = Cache::get('quran_surah_detail_v5_'.$surahNumber);
        if (is_array($cached) && ! empty($cached['verses'])) {
            return $cached['verses'];
        }

        // Di lingkungan test CLI/offline jangan memicu timeout HTTP 7+6 detik jika belum ter-cache
        if (app()->runningUnitTests()) {
            return [];
        }

        $detail = QuranDataService::getSurahDetail($surahNumber);

        return is_array($detail) && isset($detail['verses']) && is_array($detail['verses'])
            ? $detail['verses']
            : [];
    }

    /**
     * Daftar kalimat pengecoh statis saat surah pendek atau mode offline.
     *
     * @return array<int, string>
     */
    protected function getFallbackTranslationDistractors(string $surahName): array
    {
        return [
            'Dengan nama Allah Yang Maha Pengasih lagi Maha Penyayang atas nikmat ilmu dan ketenangan hati.',
            'Sesungguhnya manusia berada dalam kerugian kecuali mereka yang beriman, beramal saleh, dan saling menasihati dalam kebenaran.',
            'Katakanlah (Muhammad): Dialah Allah Yang Maha Esa, tempat bergantung segala sesuatu, dan tidak ada sesuatu pun yang setara dengan-Nya.',
            'Tunjukilah kami jalan yang lurus, yaitu jalan orang-orang yang Engkau beri nikmat, bukan jalan mereka yang dimurkai.',
            'Bacalah dengan menyebut nama Tuhanmu yang menciptakan, Dia telah menciptakan manusia dari segumpal darah.',
            'Sesungguhnya bersama kesulitan pasti ada kemudahan; maka apabila engkau telah selesai dari suatu urusan, kerjakanlah urusan lain.',
        ];
    }

    protected function hashOptionKey(int $logId, string $nonce, string $optionLabel): string
    {
        $secret = (string) (config('app.key') ?: 'sis-sma1le-tadarus-secret');

        return substr(hash_hmac('sha256', "{$logId}|{$nonce}|{$optionLabel}", $secret), 0, 20);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function encodeSignedToken(array $payload): string
    {
        $secret = (string) (config('app.key') ?: 'sis-sma1le-tadarus-secret');
        $json = base64_encode((string) json_encode($payload, JSON_UNESCAPED_UNICODE));
        $sig = hash_hmac('sha256', $json, $secret);

        return $json.'.'.$sig;
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function decodeSignedToken(?string $token): ?array
    {
        if (! $token || ! str_contains($token, '.')) {
            return null;
        }

        [$json, $sig] = explode('.', $token, 2);
        $secret = (string) (config('app.key') ?: 'sis-sma1le-tadarus-secret');
        $expectedSig = hash_hmac('sha256', $json, $secret);

        if (! hash_equals($expectedSig, $sig)) {
            return null;
        }

        $decoded = json_decode((string) base64_decode($json, true), true);

        return is_array($decoded) ? $decoded : null;
    }

    protected function parseSafeDate(?string $value, Carbon $fallback): Carbon
    {
        if (! $value) {
            return $fallback->copy();
        }

        try {
            return Carbon::parse($value, 'Asia/Jakarta');
        } catch (\Throwable) {
            return $fallback->copy();
        }
    }

    /**
     * Peringkat Mingguan & Bulanan Tadarus Al-Qur'an berdasarkan JUMLAH AYAT TERVERIFIKASI terbanyak
     * untuk kategori Peserta Didik (Siswa), Dewan Guru, dan Staf Tata Usaha (TU).
     *
     * @param  array{period?: string, date?: string|null, category?: string|null}  $filters
     * @return array<string, mixed>
     */
    public function getRankingLeaderboard(array $filters): array
    {
        $period = ($filters['period'] ?? 'weekly') === 'monthly' ? 'monthly' : 'weekly';
        $range = $this->resolvePeriodRange($period, $filters['date'] ?? null, null, null);
        $selectedCategory = (string) ($filters['category'] ?? 'all');

        $validLogs = QuranTadarusLog::query()
            ->with(['user.student.schoolClass', 'user.teacher', 'user.employee', 'schoolClass'])
            ->whereDate('reading_date', '>=', $range['start_date'])
            ->whereDate('reading_date', '<=', $range['end_date'])
            ->whereIn('verification_status', QuranTadarusLog::countedStatuses())
            ->get();

        $awardCategories = [
            QuranTadarusLog::GROUP_SISWA => [
                'key' => QuranTadarusLog::GROUP_SISWA,
                'title' => 'Kategori Peserta Didik (Siswa)',
                'short_label' => 'Siswa',
                'badge_color' => 'emerald',
                'rows' => collect(),
            ],
            QuranTadarusLog::GROUP_GURU => [
                'key' => QuranTadarusLog::GROUP_GURU,
                'title' => 'Kategori Dewan Guru (Pendidik)',
                'short_label' => 'Dewan Guru',
                'badge_color' => 'indigo',
                'rows' => collect(),
            ],
            QuranTadarusLog::GROUP_TU => [
                'key' => QuranTadarusLog::GROUP_TU,
                'title' => 'Kategori Staf Tata Usaha (TU)',
                'short_label' => 'Staf TU',
                'badge_color' => 'amber',
                'rows' => collect(),
            ],
        ];

        $groupedByUser = $validLogs->groupBy('user_id');

        foreach ($groupedByUser as $userId => $logs) {
            /** @var QuranTadarusLog $first */
            $first = $logs->first();
            $u = $first->user;
            if (! $u) {
                continue;
            }

            $group = $first->participant_group;
            if (! isset($awardCategories[$group])) {
                continue;
            }

            $displayName = $u->getOfficialName();
            if ($displayName === 'Petugas' || $displayName === '') {
                $displayName = $u->name;
            }

            $identifier = $u->student?->nisn
                ?? $u->teacher?->nip
                ?? $u->employee?->nip
                ?? $u->nip
                ?? $u->username
                ?? '-';

            $className = $first->schoolClass?->name ?? $u->student?->schoolClass?->name;

            $awardCategories[$group]['rows']->push([
                'user_id' => (int) $userId,
                'name' => $displayName,
                'identifier' => $identifier,
                'group' => $group,
                'group_label' => $awardCategories[$group]['short_label'],
                'class_name' => $className,
                'subtitle' => $className ? "Kelas {$className}" : ($u->teacher?->title ?: ($awardCategories[$group]['short_label'].' SMAN 1 Lengkong')),
                'total_ayahs' => (int) $logs->sum('total_ayahs'),
                'active_seconds' => (int) $logs->sum('active_seconds'),
                'total_minutes' => (int) round($logs->sum('active_seconds') / 60),
                'sessions_count' => $logs->count(),
                'surahs_count' => $logs->pluck('surah_number')->unique()->count(),
                'avg_validity' => (int) round($logs->avg('validity_score')),
            ]);
        }

        foreach ($awardCategories as $key => $cat) {
            $sorted = $cat['rows']
                ->sort(function (array $a, array $b): int {
                    if ($b['total_ayahs'] !== $a['total_ayahs']) {
                        return $b['total_ayahs'] <=> $a['total_ayahs'];
                    }
                    if ($b['active_seconds'] !== $a['active_seconds']) {
                        return $b['active_seconds'] <=> $a['active_seconds'];
                    }

                    return $b['avg_validity'] <=> $a['avg_validity'];
                })
                ->values()
                ->map(function (array $row, int $index): array {
                    $row['rank'] = $index + 1;
                    $row['is_winner'] = $row['rank'] <= 3;

                    return $row;
                });

            $awardCategories[$key]['rows'] = $sorted;
            $awardCategories[$key]['top_three'] = $sorted->take(3);
            $awardCategories[$key]['total_participants'] = $sorted->count();
            $awardCategories[$key]['total_ayahs'] = (int) $sorted->sum('total_ayahs');
        }

        return [
            'period' => $period,
            'range' => $range,
            'filters' => [
                'period' => $period,
                'date' => $range['start_date'],
                'category' => $selectedCategory,
            ],
            'categories' => $awardCategories,
        ];
    }

    /**
     * Menyiapkan data resmi Piagam Penghargaan Tadarus Ayat Terbanyak bagi pemenang Mingguan/Bulanan.
     *
     * @return array<string, mixed>|null
     */
    public function getCertificateData(
        User $targetUser,
        string $period = 'weekly',
        ?string $date = null,
        ?string $categoryGroup = null
    ): ?array {
        $ranking = $this->getRankingLeaderboard([
            'period' => $period,
            'date' => $date,
        ]);

        $preferredGroup = $categoryGroup ?: QuranTadarusLog::resolveParticipantGroup($targetUser);
        $matchedRow = null;
        $matchedCategory = null;

        if (isset($ranking['categories'][$preferredGroup])) {
            $matchedRow = $ranking['categories'][$preferredGroup]['rows']->firstWhere('user_id', (int) $targetUser->id);
            $matchedCategory = $ranking['categories'][$preferredGroup];
        }

        if (! $matchedRow) {
            foreach ($ranking['categories'] as $cat) {
                $found = $cat['rows']->firstWhere('user_id', (int) $targetUser->id);
                if ($found) {
                    $matchedRow = $found;
                    $matchedCategory = $cat;
                    break;
                }
            }
        }

        if (! $matchedRow || (int) $matchedRow['total_ayahs'] <= 0) {
            return null;
        }

        $periodStart = Carbon::parse($ranking['range']['start_date'], 'Asia/Jakarta');
        $periodCode = $ranking['period'] === 'monthly' ? 'BLN' : 'MGG';
        $certNumber = sprintf(
            '421.3/%03d/TDR-%s/%s/%s',
            $matchedRow['rank'],
            $periodCode,
            $periodStart->format('Ym'),
            str_pad((string) $targetUser->id, 4, '0', STR_PAD_LEFT)
        );

        $rankTitle = match ((int) $matchedRow['rank']) {
            1 => 'PERINGKAT I (TERBAIK 1)',
            2 => 'PERINGKAT II (TERBAIK 2)',
            3 => 'PERINGKAT III (TERBAIK 3)',
            default => 'PERINGKAT KE-'.$matchedRow['rank'],
        };

        return [
            'certificate_number' => $certNumber,
            'period' => $ranking['period'],
            'period_title' => $ranking['period'] === 'monthly' ? 'Program Tadarus Bulanan' : 'Program Tadarus Mingguan',
            'range' => $ranking['range'],
            'category' => $matchedCategory,
            'entry' => $matchedRow,
            'rank_title' => $rankTitle,
            'issued_at' => Carbon::now('Asia/Jakarta'),
        ];
    }
}
