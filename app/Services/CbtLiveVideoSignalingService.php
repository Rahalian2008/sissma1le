<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class CbtLiveVideoSignalingService
{
    private const MAX_ICE_CANDIDATES = 30;

    /**
     * Daftarkan boot ID sesi player siswa saat membuka lembar ujian.
     */
    public function registerStudentBoot(int $sessionId, string $bootId): void
    {
        $cleanBoot = $this->sanitizeId($bootId);
        if ($sessionId <= 0 || $cleanBoot === '') {
            return;
        }

        Cache::put($this->bootKey($sessionId), $cleanBoot, now()->addMinutes(5));
    }

    /**
     * Ambil boot ID aktif milik siswa untuk mendeteksi reload halaman.
     */
    public function getStudentBoot(int $sessionId): ?string
    {
        $val = Cache::get($this->bootKey($sessionId));

        return is_string($val) && $val !== '' ? $val : null;
    }

    /**
     * Catat stempel waktu frame snapshot/stream terbaru dalam milidetik.
     */
    public function touchLiveFrameTimestamp(int $sessionId): int
    {
        $ts = (int) round(microtime(true) * 1000);
        Cache::put($this->frameTsKey($sessionId), $ts, now()->addSeconds(120));

        return $ts;
    }

    /**
     * Ambil stempel waktu frame terbaru untuk membantu cache-busting stream fallback.
     */
    public function getLiveFrameTimestamp(int $sessionId): int
    {
        return (int) Cache::get($this->frameTsKey($sessionId), 0);
    }

    /**
     * Tandai bahwa seorang pengawas sedang memantau sesi siswa tertentu.
     */
    public function markWatching(int $sessionId, string $viewerId): void
    {
        $cleanViewer = $this->sanitizeId($viewerId);
        if ($sessionId <= 0 || $cleanViewer === '') {
            return;
        }

        $nowTs = time();
        $ttl = (int) config('cbt.webrtc.watch_ttl_seconds', 20);
        $watchers = $this->getActiveWatchers($sessionId, $nowTs, $ttl);

        $existingTs = (int) ($watchers[$cleanViewer] ?? 0);
        if ($existingTs === 0 || ($nowTs - $existingTs) >= 6) {
            $watchers[$cleanViewer] = $nowTs;
            Cache::put($this->watchersKey($sessionId), $watchers, now()->addSeconds($ttl + 10));
        }
    }

    /**
     * Hapus status tonton pengawas saat pindah ruang / menutup modal / menutup halaman.
     *
     * @param  array<int, int>  $sessionIds
     */
    public function removeWatcher(string $viewerId, array $sessionIds): void
    {
        $cleanViewer = $this->sanitizeId($viewerId);
        if ($cleanViewer === '') {
            return;
        }

        $ttl = (int) config('cbt.webrtc.watch_ttl_seconds', 20);
        $nowTs = time();

        foreach (array_slice(array_unique(array_map('intval', $sessionIds)), 0, 50) as $sessionId) {
            if ($sessionId <= 0) {
                continue;
            }
            $watchers = $this->getActiveWatchers($sessionId, $nowTs, $ttl);
            if (isset($watchers[$cleanViewer])) {
                unset($watchers[$cleanViewer]);
                Cache::put($this->watchersKey($sessionId), $watchers, now()->addSeconds($ttl + 10));
            }
            Cache::forget($this->offerKey($sessionId, $cleanViewer));
            Cache::forget($this->answerKey($sessionId, $cleanViewer));
            Cache::forget($this->proctorIceKey($sessionId, $cleanViewer));
            Cache::forget($this->studentIceKey($sessionId, $cleanViewer));
        }
    }

    /**
     * Periksa apakah sesi siswa sedang dipantau secara live oleh minimal 1 pengawas.
     */
    public function isWatched(int $sessionId): bool
    {
        if ($sessionId <= 0) {
            return false;
        }

        $ttl = (int) config('cbt.webrtc.watch_ttl_seconds', 20);

        return count($this->getActiveWatchers($sessionId, time(), $ttl)) > 0;
    }

    /**
     * Hitung jumlah pengawas aktif yang memantau sesi siswa ini.
     */
    public function getWatchersCount(int $sessionId): int
    {
        if ($sessionId <= 0) {
            return 0;
        }

        $ttl = (int) config('cbt.webrtc.watch_ttl_seconds', 20);

        return count($this->getActiveWatchers($sessionId, time(), $ttl));
    }

    /**
     * Periksa apakah sesi siswa sedang dipantau dengan modal Zoom aktif oleh pengawas.
     */
    public function isZoomed(int $sessionId): bool
    {
        if ($sessionId <= 0) {
            return false;
        }

        $ts = (int) Cache::get($this->zoomKey($sessionId), 0);

        return $ts > 0 && (time() - $ts) <= 15;
    }

    /**
     * Sinkronisasi sisi Pengawas: tandai siswa yang dipantau, kirim SDP offer / ICE baru, dan ambil SDP answer / ICE siswa.
     *
     * @param  array<int, int>  $watchSessionIds
     * @param  array<int|string, array<string, mixed>>  $offersBySession
     * @param  array<int|string, array<int, mixed>>  $iceBySession
     * @return array<int, array<string, mixed>>
     */
    public function pullProctorSync(
        string $viewerId,
        array $watchSessionIds,
        array $offersBySession = [],
        array $iceBySession = [],
        ?int $zoomSessionId = null
    ): array {
        $cleanViewer = $this->sanitizeId($viewerId);
        if ($cleanViewer === '') {
            return [];
        }

        $prevZoomSid = (int) Cache::get($this->zoomViewerKey($cleanViewer), 0);
        $targetZoomSid = ($zoomSessionId !== null && $zoomSessionId > 0) ? $zoomSessionId : 0;
        if ($prevZoomSid > 0 && $prevZoomSid !== $targetZoomSid) {
            Cache::forget($this->zoomKey($prevZoomSid));
            Cache::forget($this->zoomViewerKey($cleanViewer));
        }
        if ($targetZoomSid > 0) {
            Cache::put($this->zoomViewerKey($cleanViewer), $targetZoomSid, now()->addSeconds(20));
            Cache::put($this->zoomKey($targetZoomSid), time(), now()->addSeconds(15));
        }

        $signalTtl = now()->addSeconds((int) config('cbt.webrtc.signal_ttl_seconds', 45));
        $normalizedIds = array_slice(
            array_values(array_filter(array_unique(array_map('intval', $watchSessionIds)), fn (int $id): bool => $id > 0)),
            0,
            40
        );

        $results = [];

        foreach ($normalizedIds as $sessionId) {
            $this->markWatching($sessionId, $cleanViewer);

            $offerPayload = $offersBySession[$sessionId] ?? $offersBySession[(string) $sessionId] ?? null;
            if (is_array($offerPayload) && ! empty($offerPayload['sdp']) && ! empty($offerPayload['offer_id'])) {
                $newOfferId = $this->sanitizeId((string) $offerPayload['offer_id']);
                $prevOffer = Cache::get($this->offerKey($sessionId, $cleanViewer));

                if (! is_array($prevOffer) || ($prevOffer['offer_id'] ?? '') !== $newOfferId) {
                    Cache::forget($this->answerKey($sessionId, $cleanViewer));
                    Cache::forget($this->proctorIceKey($sessionId, $cleanViewer));
                    Cache::forget($this->studentIceKey($sessionId, $cleanViewer));
                }

                Cache::put($this->offerKey($sessionId, $cleanViewer), [
                    'offer_id' => $newOfferId,
                    'type' => 'offer',
                    'sdp' => (string) $offerPayload['sdp'],
                    'updated_at' => time(),
                ], $signalTtl);
            }

            $incomingIce = $iceBySession[$sessionId] ?? $iceBySession[(string) $sessionId] ?? [];
            if (is_array($incomingIce) && $incomingIce !== []) {
                $this->appendIceCandidates($this->proctorIceKey($sessionId, $cleanViewer), $incomingIce, $signalTtl);
            }

            $answer = Cache::get($this->answerKey($sessionId, $cleanViewer));
            $studentIce = Cache::get($this->studentIceKey($sessionId, $cleanViewer), []);

            $results[$sessionId] = [
                'answer' => is_array($answer) ? $answer : null,
                'ice_candidates' => is_array($studentIce) ? array_values($studentIce) : [],
                'student_boot_id' => $this->getStudentBoot($sessionId),
                'frame_ts' => $this->getLiveFrameTimestamp($sessionId),
            ];
        }

        return $results;
    }

    /**
     * Sinkronisasi sisi Siswa: simpan answer/ICE siswa, dan kembalikan status pantauan + daftar offer dari pengawas aktif.
     *
     * @param  array<string, array<string, mixed>>  $answersByViewer
     * @param  array<string, array<int, mixed>>  $iceByViewer
     * @return array{watch_active: bool, watchers_count: int, offers: array<int, array<string, mixed>>}
     */
    public function pullStudentSync(
        int $sessionId,
        string $bootId,
        array $answersByViewer = [],
        array $iceByViewer = []
    ): array {
        if ($sessionId <= 0) {
            return ['watch_active' => false, 'watchers_count' => 0, 'offers' => []];
        }

        $cleanBoot = $this->sanitizeId($bootId);
        if ($cleanBoot !== '') {
            $this->registerStudentBoot($sessionId, $cleanBoot);
        }

        $signalTtl = now()->addSeconds((int) config('cbt.webrtc.signal_ttl_seconds', 45));

        foreach ($answersByViewer as $rawViewerId => $answerPayload) {
            $viewerId = $this->sanitizeId((string) $rawViewerId);
            if ($viewerId === '' || ! is_array($answerPayload) || empty($answerPayload['sdp']) || empty($answerPayload['offer_id'])) {
                continue;
            }

            Cache::put($this->answerKey($sessionId, $viewerId), [
                'offer_id' => $this->sanitizeId((string) $answerPayload['offer_id']),
                'type' => 'answer',
                'sdp' => (string) $answerPayload['sdp'],
                'boot_id' => $cleanBoot,
                'updated_at' => time(),
            ], $signalTtl);
        }

        foreach ($iceByViewer as $rawViewerId => $candidates) {
            $viewerId = $this->sanitizeId((string) $rawViewerId);
            if ($viewerId === '' || ! is_array($candidates) || $candidates === []) {
                continue;
            }
            $this->appendIceCandidates($this->studentIceKey($sessionId, $viewerId), $candidates, $signalTtl);
        }

        $ttl = (int) config('cbt.webrtc.watch_ttl_seconds', 20);
        $watchers = $this->getActiveWatchers($sessionId, time(), $ttl);

        $offers = [];
        foreach (array_keys($watchers) as $viewerId) {
            $offer = Cache::get($this->offerKey($sessionId, $viewerId));
            if (! is_array($offer) || empty($offer['sdp'])) {
                continue;
            }
            $proctorIce = Cache::get($this->proctorIceKey($sessionId, $viewerId), []);
            $offers[] = [
                'viewer_id' => $viewerId,
                'offer_id' => $offer['offer_id'] ?? '',
                'sdp' => $offer['sdp'],
                'type' => $offer['type'] ?? 'offer',
                'ice_candidates' => is_array($proctorIce) ? array_values($proctorIce) : [],
            ];
        }

        return [
            'watch_active' => count($watchers) > 0,
            'zoom_active' => $this->isZoomed($sessionId),
            'watchers_count' => count($watchers),
            'offers' => $offers,
        ];
    }

    /**
     * Ambil daftar pengawas aktif dan bersihkan pengawas yang sudah kadaluarsa.
     *
     * @return array<string, int>
     */
    protected function getActiveWatchers(int $sessionId, int $nowTs, int $ttl): array
    {
        $raw = Cache::get($this->watchersKey($sessionId), []);
        if (! is_array($raw) || $raw === []) {
            return [];
        }

        $active = [];
        $expired = false;
        foreach ($raw as $viewerId => $ts) {
            if (is_string($viewerId) && ($nowTs - (int) $ts) <= $ttl) {
                $active[$viewerId] = (int) $ts;
            } else {
                $expired = true;
            }
        }

        if ($expired) {
            if ($active === []) {
                Cache::forget($this->watchersKey($sessionId));
            } else {
                Cache::put($this->watchersKey($sessionId), $active, now()->addSeconds($ttl + 10));
            }
        }

        return $active;
    }

    /**
     * Tambahkan ICE candidate baru tanpa duplikasi dan batasi jumlah maksimum.
     *
     * @param  array<int, mixed>  $candidates
     */
    protected function appendIceCandidates(string $cacheKey, array $candidates, \DateTimeInterface $ttl): void
    {
        $existing = Cache::get($cacheKey, []);
        if (! is_array($existing)) {
            $existing = [];
        }

        $seen = [];
        foreach ($existing as $item) {
            if (is_array($item) && isset($item['candidate'])) {
                $seen[(string) $item['candidate']] = true;
            }
        }

        $changed = false;
        foreach ($candidates as $cand) {
            if (! is_array($cand) || empty($cand['candidate'])) {
                continue;
            }
            $candStr = (string) $cand['candidate'];
            if (isset($seen[$candStr])) {
                continue;
            }
            $seen[$candStr] = true;
            $existing[] = [
                'candidate' => $candStr,
                'sdpMid' => isset($cand['sdpMid']) ? (string) $cand['sdpMid'] : null,
                'sdpMLineIndex' => isset($cand['sdpMLineIndex']) ? (int) $cand['sdpMLineIndex'] : null,
            ];
            $changed = true;
            if (count($existing) >= self::MAX_ICE_CANDIDATES) {
                break;
            }
        }

        if ($changed) {
            Cache::put($cacheKey, array_slice($existing, -self::MAX_ICE_CANDIDATES), $ttl);
        }
    }

    protected function sanitizeId(string $raw): string
    {
        $clean = preg_replace('/[^a-zA-Z0-9_-]/', '', trim($raw)) ?? '';

        return substr($clean, 0, 64);
    }

    protected function watchersKey(int $sessionId): string
    {
        return "cbt:webrtc:watchers:{$sessionId}";
    }

    protected function bootKey(int $sessionId): string
    {
        return "cbt:webrtc:boot:{$sessionId}";
    }

    protected function frameTsKey(int $sessionId): string
    {
        return "cbt:live:frame_ts:{$sessionId}";
    }

    protected function offerKey(int $sessionId, string $viewerId): string
    {
        return "cbt:webrtc:offer:{$sessionId}:{$viewerId}";
    }

    protected function answerKey(int $sessionId, string $viewerId): string
    {
        return "cbt:webrtc:answer:{$sessionId}:{$viewerId}";
    }

    protected function proctorIceKey(int $sessionId, string $viewerId): string
    {
        return "cbt:webrtc:ice_proctor:{$sessionId}:{$viewerId}";
    }

    protected function studentIceKey(int $sessionId, string $viewerId): string
    {
        return "cbt:webrtc:ice_student:{$sessionId}:{$viewerId}";
    }

    protected function zoomKey(int $sessionId): string
    {
        return "cbt:webrtc:zoom:{$sessionId}";
    }

    protected function zoomViewerKey(string $viewerId): string
    {
        return "cbt:webrtc:zoom_viewer:{$viewerId}";
    }
}
