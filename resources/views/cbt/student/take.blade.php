@php
    $playerPayload = [
        'examId' => $exam->id,
        'durationSeconds' => max(0, (int) ($session->remaining_seconds ?? ($exam->duration_minutes * 60))),
        'isBlockedInitial' => (bool) $session->is_blocked,
        'enableSecurity' => (bool) $exam->enable_security_block,
        'enableCamera' => (bool) ($exam->enable_camera ?? true),
        'maxViolations' => (int) ($exam->max_violations ?? 3),
        'violationCount' => (int) ($session->violation_count ?? 0),
        'studentClassName' => $student->schoolClass?->name ?? '-',
        'questions' => $questions->values()->map(function ($q) {
            return [
                'id' => $q->id,
                'question_number' => $q->question_number,
                'question_type' => $q->question_type ?: 'multiple_choice',
                'stimulus' => $q->stimulus,
                'media_path' => $q->media_path,
                'question_text' => $q->question_text,
                'options' => $q->options,
                'normalized_options' => $q->normalized_options,
                'randomized_responses' => $q->getAttribute('randomized_responses_override'),
                'cognitive_level' => $q->cognitive_level,
                'score_weight' => $q->score_weight,
            ];
        })->values()->all(),
        'initialAnswers' => $answers->isEmpty() ? new \stdClass() : $answers->map(function ($a) {
            return [
                'answer' => $a->answer,
                'is_doubtful' => (bool) $a->is_doubtful,
            ];
        })->all(),
        'saveUrl' => route('cbt.student.save_answer', $exam->id, false),
        'cameraSnapshotUrl' => route('cbt.student.camera_snapshot', $exam->id, false),
        'violationUrl' => route('cbt.student.report_violation', $exam->id, false),
        'finishUrl' => route('cbt.student.finish', $exam->id, false),
        'closedUrl' => route('cbt.student.closed', $exam->id, false),
        'portalUrl' => route('cbt.student.index', [], false),
        'webrtcSyncUrl' => route('cbt.student.webrtc_sync', $exam->id, false),
        'webrtcIceServers' => config('cbt.webrtc.ice_servers', []),
        'webrtcMaxBitrateBps' => (int) config('cbt.webrtc.max_video_bitrate_bps', 240000),
        'liveFallbackIntervalMs' => (int) config('cbt.live_stream.fallback_interval_ms', 260),
        'zoomFallbackIntervalMs' => (int) config('cbt.live_stream.zoom_fallback_interval_ms', 150),
        'idleHeartbeatMs' => (int) config('cbt.live_stream.idle_heartbeat_ms', 12000),
        'csrfToken' => csrf_token(),
    ];
@endphp
<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>TKA-CBT | {{ $exam->title }} - SMAN 1 Lengkong</title>
    <link rel="icon" type="image/png" href="{{ $schoolFaviconUrl ?? asset('images/logo.png') }}">
    <link rel="shortcut icon" href="{{ $schoolFaviconUrl ?? asset('images/logo.png') }}">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800,900&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Noto+Naskh+Arabic:wght@400;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="{{ asset('js/alpine.min.js') }}"></script>
    <script src="{{ asset('js/cbt-live-video.js') }}?v=3"></script>

    <!-- KaTeX with mhchem Extension for Math, Chemistry, Physics & Biology Formulas -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/katex.min.css">
    <script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/katex.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/contrib/mhchem.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/contrib/auto-render.min.js"></script>

    <style>
        body {
            user-select: none;
            -webkit-user-select: none;
            -ms-user-select: none;
            background-color: #eef2f6;
            color: #0f172a;
        }
        [x-cloak] { display: none !important; }
        .tka-header {
            background: linear-gradient(135deg, #1d4f91 0%, #153b6e 100%);
            color: #ffffff;
        }
        .tka-badge-no {
            background-color: #1d4f91;
            color: #ffffff;
        }
        .tka-overlay-z75 { z-index: 75; background-color: rgba(76, 5, 25, 0.96); }
        .tka-overlay-z80 { z-index: 80; }
        .tka-overlay-z65 { z-index: 65; background-color: rgba(15, 23, 42, 0.96); }
        .tka-overlay-z68 { z-index: 68; background-color: rgba(15, 23, 42, 0.88); }
        .tka-overlay-z69 { z-index: 69; background-color: rgba(15, 23, 42, 0.78); }
        .tka-overlay-z70 { z-index: 70; background-color: rgba(2, 6, 23, 0.98); }
        .tka-overlay-z71 { z-index: 71; background-color: rgba(2, 6, 23, 0.98); }
        .tka-primary-text, .text-\[\#1d4f91\] { color: #1d4f91; }
        .tka-primary-bg, .bg-\[\#1d4f91\] { background-color: #1d4f91; }
        .tka-primary-border, .border-\[\#1d4f91\] { border-color: #1d4f91; }
        .focus\:border-\[\#1d4f91\]:focus { border-color: #1d4f91; outline: none; }
        .focus\:ring-\[\#1d4f91\]:focus { box-shadow: 0 0 0 3px rgba(29, 79, 145, 0.28); }
        .z-\[65\] { z-index: 65; }
        .z-\[68\] { z-index: 68; }
        .z-\[69\] { z-index: 69; }
        .z-\[71\] { z-index: 71; }
        .z-\[75\] { z-index: 75; }
        .z-\[80\] { z-index: 80; }
        .bg-slate-950\/98 { background-color: rgba(2, 6, 23, 0.98); }
        .bg-amber-300 { background-color: #fcd34d; }
        .border-blue-800 { border-color: #1e40af; }
        .border-blue-900\/50 { border-color: rgba(30, 58, 138, 0.5); }
        .py-0\.2 { padding-top: 0.125rem; padding-bottom: 0.125rem; }
        .flex-row { flex-direction: row; }
        .order-first { order: -9999; }
        .tka-cam-sidebar { order: -1; }
        button:disabled, .disabled\:opacity-45:disabled { opacity: 0.45; cursor: not-allowed; }
        @media (min-width: 640px) {
            .sm\:max-w-lg { max-width: 32rem; }
            .sm\:px-7 { padding-left: 1.75rem; padding-right: 1.75rem; }
        }
        @media (min-width: 1024px) {
            .lg\:order-last { order: 9999; }
            .lg\:w-full { width: 100%; }
            .lg\:h-36 { height: 9rem; }
            .lg\:items-stretch { align-items: stretch; }
            .lg\:self-start { align-self: flex-start; }
        }
        @media (min-width: 1280px) {
            .xl\:w-52 { width: 13rem; }
        }
        .tka-split-pane {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1rem;
        }
        @media (min-width: 1024px) {
            .tka-split-pane.has-stimulus {
                grid-template-columns: 1.05fr 0.95fr;
                align-items: stretch;
            }
            .tka-scroll-panel {
                max-height: calc(100vh - 210px);
                overflow-y: auto;
            }
            .tka-cam-sidebar {
                order: 99;
                width: 13rem;
                flex-shrink: 0;
                align-self: flex-start;
            }
            .tka-cam-video-box {
                width: 100%;
                height: 9rem;
            }
        }
        .tka-qbox {
            position: relative;
            height: 2.65rem;
            border-radius: 0.45rem;
            font-weight: 800;
            font-size: 0.8rem;
            border: 1.5px solid #cbd5e1;
            background-color: #ffffff;
            color: #0f172a;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .tka-qbox.is-answered {
            background-color: #0f172a;
            color: #ffffff;
            border-color: #0f172a;
        }
        .tka-qbox.is-doubtful {
            background-color: #facc15;
            color: #0f172a;
            border-color: #eab308;
        }
        .tka-qbox.is-active {
            box-shadow: 0 0 0 3px #2563eb;
            border-color: #1d4f91;
        }
        .tka-qbox-tag {
            position: absolute;
            top: -6px;
            right: -6px;
            min-width: 17px;
            height: 17px;
            padding: 0 4px;
            border-radius: 9999px;
            background-color: #ffffff;
            color: #0f172a;
            border: 1.5px solid #0f172a;
            font-size: 9px;
            font-weight: 900;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .tka-font-sm { font-size: 0.85rem; line-height: 1.6; }
        .tka-font-md { font-size: 0.97rem; line-height: 1.7; }
        .tka-font-lg { font-size: 1.12rem; line-height: 1.75; }
        .cbt-arabic-text {
            font-family: 'Amiri', 'Noto Naskh Arabic', 'Traditional Arabic', serif;
            font-size: 1.3em;
            line-height: 2.15;
            unicode-bidi: plaintext;
        }
    </style>

    <script id="cbt-player-payload" type="application/json">@json($playerPayload)</script>
    <script>
        window.cbtPlayer = function cbtPlayer() {
            let config = {};
            try {
                const payloadEl = document.getElementById('cbt-player-payload');
                if (payloadEl && payloadEl.textContent) {
                    config = JSON.parse(payloadEl.textContent);
                }
            } catch (err) {
                console.error('Gagal membaca konfigurasi soal CBT:', err);
            }

            return {
                examId: config.examId,
                remainingSeconds: Number(config.durationSeconds || 0),
                isBlocked: Boolean(config.isBlockedInitial),
                enableSecurity: Boolean(config.enableSecurity),
                enableCamera: Boolean(config.enableCamera),
                maxViolations: Number(config.maxViolations || 3),
                violationCount: Number(config.violationCount || 0),
                studentClassName: config.studentClassName || '-',
                questions: Array.isArray(config.questions) ? config.questions : [],
                answersMap: (config.initialAnswers && !Array.isArray(config.initialAnswers)) ? config.initialAnswers : {},
                saveUrl: config.saveUrl || '',
                cameraSnapshotUrl: config.cameraSnapshotUrl || '',
                webrtcSyncUrl: config.webrtcSyncUrl || '',
                webrtcIceServers: Array.isArray(config.webrtcIceServers) ? config.webrtcIceServers : [],
                webrtcMaxBitrateBps: Number(config.webrtcMaxBitrateBps || 240000),
                liveFallbackIntervalMs: Number(config.liveFallbackIntervalMs || 260),
                zoomFallbackIntervalMs: Number(config.zoomFallbackIntervalMs || 150),
                idleHeartbeatMs: Number(config.idleHeartbeatMs || 12000),
                violationUrl: config.violationUrl || '',
                finishUrl: config.finishUrl || '',
                closedUrl: config.closedUrl || '',
                portalUrl: config.portalUrl || '/cbt/portal',
                csrfToken: config.csrfToken || '',
                liveVideoClient: null,

                currentIndex: 0,
                fontSize: 'md',
                saving: false,
                togglePalette: false,
                hasEnteredFullscreen: false,
                hasUsedFullscreenApi: false,
                isFullscreenActive: false,
                showFullscreenLock: false,
                antiCheatArmedAt: 0,
                cameraReady: false,
                cameraOfflineLock: false,
                cameraError: '',
                cameraUploadNote: 'Menunggu kirim foto...',
                mediaStream: null,
                cameraInterval: null,
                cameraWatchInterval: null,
                showFinishModal: false,
                confirmFinishChecked: false,
                submittingFinish: false,
                isFinishing: false,
                examClosed: false,
                showViolationAlert: false,
                violationMessage: '',
                timerInterval: null,
                _blurDebounce: null,

                get currentQuestion() {
                    return this.questions[this.currentIndex] || null;
                },

                get currentAnswer() {
                    if (!this.currentQuestion) return null;
                    const ansObj = this.answersMap[this.currentQuestion.id];
                    return ansObj ? ansObj.answer : null;
                },

                set currentAnswer(val) {
                    if (!this.currentQuestion) return;
                    if (!this.answersMap[this.currentQuestion.id]) {
                        this.answersMap[this.currentQuestion.id] = { answer: null, is_doubtful: false };
                    }
                    this.answersMap[this.currentQuestion.id].answer = val;
                },

                get isCurrentDoubtful() {
                    if (!this.currentQuestion) return false;
                    const ansObj = this.answersMap[this.currentQuestion.id];
                    return ansObj ? !!ansObj.is_doubtful : false;
                },

                set isCurrentDoubtful(val) {
                    if (!this.currentQuestion) return;
                    if (!this.answersMap[this.currentQuestion.id]) {
                        this.answersMap[this.currentQuestion.id] = { answer: null, is_doubtful: false };
                    }
                    this.answersMap[this.currentQuestion.id].is_doubtful = val;
                },

                initPlayer() {
                    this.setupAntiCheat();
                    if (this.enableCamera) {
                        this.startCameraStream();
                    }
                    this.$watch('currentIndex', () => {
                        this.renderMath();
                    });
                    setTimeout(() => this.renderMath(), 200);
                },

                enterFullscreenExam() {
                    if (this.enableCamera && !this.cameraReady) {
                        this.startCameraStream().then(() => {
                            if (this.cameraReady) {
                                // Kamera baru aktif setelah prompt; siswa siap tekan Mulai dengan gesture fresh
                                this.cameraError = '';
                            }
                        });
                        return;
                    }

                    // Panggil requestFullscreen SYNCHRONOUSLY di baris pertama agar user-gesture tidak hangus
                    const fsAttempt = this.requestStrictFullscreen();

                    Promise.resolve(fsAttempt).finally(() => {
                        this.isFullscreenActive = Boolean(document.fullscreenElement || document.webkitFullscreenElement);
                        this.hasEnteredFullscreen = true;
                        this.showFullscreenLock = false;
                        this.antiCheatArmedAt = Date.now() + 1800;

                        this.lockExamKeys();

                        if (!this.timerInterval) {
                            this.startTimer();
                        }

                        if (this.enableCamera) {
                            this.$nextTick(() => {
                                this.attachLivePiPStream();
                                this.captureFirstSnapshotWithRetry(0);
                                this.startCameraProctoringLoop();
                            });
                        }

                        this.renderMath();
                    });
                },

                captureFirstSnapshotWithRetry(attempt = 0) {
                    if (this.isFinishing || this.examClosed || !this.hasEnteredFullscreen) return;
                    const uploaded = this.sendCameraSnapshot();
                    if (!uploaded && attempt < 8) {
                        setTimeout(() => this.captureFirstSnapshotWithRetry(attempt + 1), 450);
                    }
                },

                async startCameraStream() {
                    this.cameraError = '';
                    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                        this.cameraReady = false;
                        this.cameraError = 'Perangkat/browser tidak mendukung akses kamera atau halaman tidak diakses via HTTPS.';
                        this.notifyCameraStatus('denied');
                        return;
                    }
                    try {
                        if (this.mediaStream) {
                            this.mediaStream.getTracks().forEach((t) => t.stop());
                        }
                        const stream = await navigator.mediaDevices.getUserMedia({
                            video: {
                                facingMode: 'user',
                                width: { ideal: 320 },
                                height: { ideal: 240 },
                                frameRate: { ideal: 24, max: 30 }
                            },
                            audio: false
                        });
                        this.mediaStream = stream;
                        this.cameraReady = true;
                        this.cameraOfflineLock = false;

                        this.$nextTick(() => {
                            if (this.$refs.previewVideo) {
                                this.$refs.previewVideo.srcObject = stream;
                                this.$refs.previewVideo.play().catch(() => {});
                            }
                            this.attachLivePiPStream();
                        });

                        const videoTrack = stream.getVideoTracks()[0];
                        if (videoTrack) {
                            videoTrack.addEventListener('ended', () => {
                                if (!this.isFinishing && !this.examClosed && this.hasEnteredFullscreen) {
                                    this.onCameraLost();
                                }
                            });
                        }
                    } catch (e) {
                        this.cameraReady = false;
                        this.cameraError = 'Izin kamera ditolak atau sedang digunakan aplikasi lain. Pastikan kamera depan aktif lalu klik Aktifkan Kamera.';
                        this.notifyCameraStatus('denied');
                    }
                },

                attachLivePiPStream() {
                    if (this.mediaStream && this.$refs.livePiPVideo) {
                        if (this.$refs.livePiPVideo.srcObject !== this.mediaStream) {
                            this.$refs.livePiPVideo.srcObject = this.mediaStream;
                        }
                        this.$refs.livePiPVideo.play().catch(() => {});
                    }
                },

                startCameraProctoringLoop() {
                    if (this.cameraInterval) clearTimeout(this.cameraInterval);
                    if (this.cameraWatchInterval) clearInterval(this.cameraWatchInterval);
                    if (this.liveVideoClient) {
                        this.liveVideoClient.stop();
                        this.liveVideoClient = null;
                    }

                    if (typeof window.CbtLiveVideoStudent === 'function' && this.webrtcSyncUrl) {
                        this.liveVideoClient = new window.CbtLiveVideoStudent({
                            syncUrl: this.webrtcSyncUrl,
                            snapshotUrl: this.cameraSnapshotUrl,
                            csrfToken: this.csrfToken,
                            iceServers: this.webrtcIceServers,
                            maxBitrateBps: this.webrtcMaxBitrateBps,
                            fallbackIntervalMs: this.liveFallbackIntervalMs,
                            zoomFallbackIntervalMs: this.zoomFallbackIntervalMs,
                            idleHeartbeatMs: this.idleHeartbeatMs,
                            getMediaStream: () => this.mediaStream,
                            isReadyToStream: () => this.hasEnteredFullscreen && !this.isFinishing && !this.examClosed && this.isCameraTrackHealthy(),
                            getCaptureElements: () => {
                                const pip = this.$refs.livePiPVideo;
                                const preview = this.$refs.previewVideo;
                                const video = (pip && pip.videoWidth > 0 && pip.videoHeight > 0)
                                    ? pip
                                    : ((preview && preview.videoWidth > 0 && preview.videoHeight > 0) ? preview : null);
                                return { video, canvas: this.$refs.snapshotCanvas || null };
                            },
                            onStatusChange: (status) => {
                                if (status.mode === 'webrtc_video') {
                                    this.cameraUploadNote = 'Live Video CCTV (' + status.webrtcConnectedCount + ' Pengawas)';
                                } else if (status.mode === 'live_stream') {
                                    this.cameraUploadNote = 'Live Stream CCTV Aktif';
                                } else {
                                    this.cameraUploadNote = 'Live (' + new Date().toLocaleTimeString('id-ID', { hour12: false }) + ')';
                                }
                            }
                        });
                        this.liveVideoClient.start();
                    } else {
                        this.scheduleNextCameraSnapshot();
                    }

                    this.cameraWatchInterval = setInterval(() => {
                        if (this.isFinishing || this.examClosed || !this.hasEnteredFullscreen) return;
                        if (!this.isCameraTrackHealthy() && !this.cameraOfflineLock) {
                            this.onCameraLost();
                        }
                    }, 3000);
                },

                scheduleNextCameraSnapshot() {
                    if (this.cameraInterval) clearTimeout(this.cameraInterval);
                    const jitterMs = Math.floor(Math.random() * 2000);
                    this.cameraInterval = setTimeout(() => {
                        if (this.isFinishing || this.examClosed) return;
                        if (this.hasEnteredFullscreen && this.isCameraTrackHealthy()) {
                            this.sendCameraSnapshot();
                        }
                        this.scheduleNextCameraSnapshot();
                    }, 10000 + Math.floor(Math.random() * 3000));
                },

                isCameraTrackHealthy() {
                    if (!this.mediaStream) return false;
                    const tracks = this.mediaStream.getVideoTracks();
                    if (!tracks || tracks.length === 0) return false;
                    const track = tracks[0];
                    return track.readyState === 'live' && track.enabled;
                },

                onCameraLost() {
                    this.cameraReady = false;
                    this.cameraOfflineLock = true;
                    this.notifyCameraStatus('off');
                    this.handleViolation('camera_off', 'Kamera wajah dimatikan atau dicabut saat mengerjakan ujian');
                },

                reEnableCamera() {
                    this.requestStrictFullscreen();
                    this.startCameraStream().then(() => {
                        if (this.cameraReady) {
                            this.captureFirstSnapshotWithRetry(0);
                        }
                    });
                },

                sendCameraSnapshot() {
                    if (!this.cameraSnapshotUrl || !this.isCameraTrackHealthy()) return false;
                    const pip = this.$refs.livePiPVideo;
                    const preview = this.$refs.previewVideo;
                    const video = (pip && pip.videoWidth > 0 && pip.videoHeight > 0)
                        ? pip
                        : ((preview && preview.videoWidth > 0 && preview.videoHeight > 0) ? preview : null);
                    const canvas = this.$refs.snapshotCanvas;
                    if (!video || !canvas) return false;

                    const ctx = canvas.getContext('2d');
                    if (!ctx) return false;
                    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

                    const uploadJsonFallback = () => {
                        try {
                            const dataUrl = canvas.toDataURL('image/jpeg', 0.45);
                            fetch(this.cameraSnapshotUrl, {
                                method: 'POST',
                                credentials: 'same-origin',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': this.csrfToken,
                                    'Accept': 'application/json'
                                },
                                body: JSON.stringify({
                                    camera_status: 'active',
                                    image_data: dataUrl
                                })
                            }).then((res) => {
                                if (res.ok) {
                                    this.cameraUploadNote = 'Live (' + new Date().toLocaleTimeString('id-ID', { hour12: false }) + ')';
                                }
                            }).catch(() => {});
                        } catch (e) {}
                    };

                    if (typeof canvas.toBlob === 'function') {
                        canvas.toBlob((blob) => {
                            if (!blob) {
                                uploadJsonFallback();
                                return;
                            }
                            const formData = new FormData();
                            formData.append('camera_status', 'active');
                            formData.append('snapshot', blob, 'cam.jpg');

                            fetch(this.cameraSnapshotUrl, {
                                method: 'POST',
                                credentials: 'same-origin',
                                headers: {
                                    'X-CSRF-TOKEN': this.csrfToken,
                                    'Accept': 'application/json'
                                },
                                body: formData
                            }).then((res) => {
                                if (res.ok) {
                                    this.cameraUploadNote = 'Live (' + new Date().toLocaleTimeString('id-ID', { hour12: false }) + ')';
                                }
                            }).catch(() => {});
                        }, 'image/jpeg', 0.45);
                        return true;
                    }

                    uploadJsonFallback();
                    return true;
                },

                notifyCameraStatus(status) {
                    if (!this.cameraSnapshotUrl) return;
                    fetch(this.cameraSnapshotUrl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ camera_status: status })
                    }).catch(() => {});
                },

                stopCameraStream() {
                    if (this.cameraInterval) clearTimeout(this.cameraInterval);
                    if (this.cameraWatchInterval) clearInterval(this.cameraWatchInterval);
                    if (this.liveVideoClient) {
                        this.liveVideoClient.stop();
                        this.liveVideoClient = null;
                    }
                    if (this.mediaStream) {
                        this.mediaStream.getTracks().forEach((t) => t.stop());
                        this.mediaStream = null;
                    }
                },

                reEnterFullscreenLock() {
                    const fsAttempt = this.requestStrictFullscreen();
                    this.antiCheatArmedAt = Date.now() + 1200;
                    Promise.resolve(fsAttempt).finally(() => {
                        this.isFullscreenActive = Boolean(document.fullscreenElement || document.webkitFullscreenElement);
                        this.lockExamKeys();
                        this.showFullscreenLock = false;
                    });
                },

                requestStrictFullscreen() {
                    const docEl = document.documentElement;
                    try {
                        if (document.fullscreenElement || document.webkitFullscreenElement) {
                            this.hasUsedFullscreenApi = true;
                            this.isFullscreenActive = true;
                            return Promise.resolve();
                        }
                        if (typeof docEl.requestFullscreen === 'function') {
                            let p;
                            try {
                                p = docEl.requestFullscreen({ navigationUI: 'hide' });
                            } catch (optErr) {
                                p = docEl.requestFullscreen();
                            }
                            return Promise.resolve(p).then(() => {
                                this.hasUsedFullscreenApi = true;
                                this.isFullscreenActive = true;
                            }).catch(() => {
                                this.isFullscreenActive = false;
                            });
                        }
                        if (typeof docEl.webkitRequestFullscreen === 'function') {
                            docEl.webkitRequestFullscreen();
                            this.hasUsedFullscreenApi = true;
                            this.isFullscreenActive = true;
                        }
                    } catch (e) {
                        this.isFullscreenActive = false;
                    }
                    return Promise.resolve();
                },

                async lockExamKeys() {
                    try {
                        if (navigator.keyboard && typeof navigator.keyboard.lock === 'function') {
                            await navigator.keyboard.lock(['Escape', 'Tab', 'F11', 'MetaLeft', 'MetaRight']);
                        }
                    } catch (e) {}
                },

                unlockExamKeys() {
                    try {
                        if (navigator.keyboard && typeof navigator.keyboard.unlock === 'function') {
                            navigator.keyboard.unlock();
                        }
                    } catch (e) {}
                },

                renderMath() {
                    this.$nextTick(() => {
                        setTimeout(() => {
                            const el = document.getElementById('question-content-container');
                            if (el && typeof renderMathInElement === 'function') {
                                renderMathInElement(el, {
                                    delimiters: [
                                        {left: '$$', right: '$$', display: true},
                                        {left: '$', right: '$', display: false},
                                        {left: '\\(', right: '\\)', display: false},
                                        {left: '\\[', right: '\\]', display: true}
                                    ],
                                    throwOnError: false
                                });
                            }
                        }, 30);
                    });
                },

                renderRichContent(raw) {
                    if (raw === null || raw === undefined) return '';
                    const text = String(raw);
                    if (text.trim() === '') return '';

                    const escapeStr = (str) => str
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;')
                        .replace(/'/g, '&#039;');

                    const tokenRegex = /(\[IMG:\/storage\/cbt_questions\/[a-zA-Z0-9_\/\.-]+\.(?:png|jpe?g|gif|webp)\])/ig;
                    const arabicRegex = /[\u0600-\u06FF\u0750-\u077F\u08A0-\u08FF\uFB50-\uFDFF\uFE70-\uFEFF]/;
                    const parts = text.split(tokenRegex);

                    let html = '';
                    for (const part of parts) {
                        const imgMatch = part.match(/^\[IMG:(\/storage\/cbt_questions\/[a-zA-Z0-9_\/\.-]+\.(?:png|jpe?g|gif|webp))\]$/i);
                        if (imgMatch) {
                            const src = escapeStr(imgMatch[1]);
                            html += `<img src="${src}" alt="Gambar Soal" class="my-2 max-h-72 rounded-xl border border-slate-200 object-contain block">`;
                            continue;
                        }

                        const lines = part.split(/\r\n|\n|\r/);
                        html += lines.map((line) => {
                            const escapedLine = escapeStr(line);
                            if (arabicRegex.test(line)) {
                                return `<span dir="auto" class="cbt-arabic-text inline-block max-w-full">${escapedLine}</span>`;
                            }
                            return escapedLine;
                        }).join('<br>');
                    }
                    return html;
                },

                startTimer() {
                    this.timerInterval = setInterval(() => {
                        if (this.isFinishing || this.examClosed) return;
                        if (this.remainingSeconds > 0) {
                            this.remainingSeconds--;
                            if (this.remainingSeconds % 60 === 0) {
                                this.saveCurrentAnswer(true);
                            }
                        } else {
                            clearInterval(this.timerInterval);
                            this.submitAndCloseExam(true);
                        }
                    }, 1000);
                },

                formatTimer(sec) {
                    const h = Math.floor(sec / 3600);
                    const m = Math.floor((sec % 3600) / 60);
                    const s = sec % 60;
                    return String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
                },

                goToQuestion(index) {
                    if (index >= 0 && index < this.questions.length) {
                        this.currentIndex = index;
                    }
                },

                nextQuestion() {
                    if (this.currentIndex < this.questions.length - 1) {
                        this.currentIndex++;
                    }
                },

                prevQuestion() {
                    if (this.currentIndex > 0) {
                        this.currentIndex--;
                    }
                },

                openFinishModal() {
                    this.confirmFinishChecked = false;
                    this.showFinishModal = true;
                },

                getQuestionTypeName(type) {
                    const names = {
                        'multiple_choice': 'Pilihan Ganda',
                        'complex_multiple_choice': 'Pilihan Ganda Kompleks',
                        'true_false': 'Kategori / Benar - Salah',
                        'matching': 'Menjodohkan',
                        'short_answer': 'Isian Singkat',
                        'essay': 'Uraian / Esai'
                    };
                    return names[type] || 'Soal';
                },

                toggleComplexOption(key) {
                    let cur = Array.isArray(this.currentAnswer) ? [...this.currentAnswer] : [];
                    const pos = cur.indexOf(key);
                    if (pos > -1) {
                        cur.splice(pos, 1);
                    } else {
                        cur.push(key);
                    }
                    this.currentAnswer = cur;
                    this.saveCurrentAnswer();
                },

                setTrueFalse(statementIdx, val) {
                    let cur = (this.currentAnswer && typeof this.currentAnswer === 'object') ? {...this.currentAnswer} : {};
                    cur[statementIdx] = val;
                    this.currentAnswer = cur;
                    this.saveCurrentAnswer();
                },

                setMatching(premiseIdx, responseVal) {
                    let cur = (this.currentAnswer && typeof this.currentAnswer === 'object') ? {...this.currentAnswer} : {};
                    cur[premiseIdx] = responseVal;
                    this.currentAnswer = cur;
                    this.saveCurrentAnswer();
                },

                saveCurrentAnswer(silent = false) {
                    if (!this.currentQuestion || this.isFinishing) return;
                    if (!silent) this.saving = true;

                    fetch(this.saveUrl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            question_id: this.currentQuestion.id,
                            answer: this.currentAnswer,
                            is_doubtful: this.isCurrentDoubtful,
                            remaining_seconds: this.remainingSeconds,
                            timer_only: silent ? 1 : 0
                        })
                    })
                    .then(res => res.json())
                    .then(data => {
                        this.saving = false;
                        if (data.is_blocked) {
                            this.isBlocked = true;
                        }
                    })
                    .catch(() => {
                        this.saving = false;
                    });
                },

                async submitAndCloseExam(forceAuto = false) {
                    if (!forceAuto && !this.confirmFinishChecked) return;
                    this.submittingFinish = true;
                    this.isFinishing = true;
                    window.onbeforeunload = null;
                    this.stopCameraStream();

                    if (this.timerInterval) {
                        clearInterval(this.timerInterval);
                    }

                    try {
                        const res = await fetch(this.finishUrl, {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': this.csrfToken,
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({ auto_submit: forceAuto })
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            this.showFinishModal = false;
                            this.showFullscreenLock = false;
                            this.showViolationAlert = false;
                            this.examClosed = true;
                            this.questions = [];
                            this.answersMap = {};

                            this.unlockExamKeys();
                            try {
                                if (document.fullscreenElement && document.exitFullscreen) {
                                    await document.exitFullscreen();
                                }
                            } catch (e) {}

                            try {
                                if (window.opener && !window.opener.closed) {
                                    window.opener.location.reload();
                                }
                            } catch (e) {}

                            try { window.close(); } catch (e) {}

                            setTimeout(() => {
                                try { window.close(); } catch (e) {}
                                window.location.replace(data.close_url || this.closedUrl);
                            }, 180);
                            return;
                        }
                    } catch (e) {}

                    document.getElementById('cbt-finish-fallback-form').submit();
                },

                countAnswered() {
                    let count = 0;
                    for (const q of this.questions) {
                        const ansObj = this.answersMap[q.id];
                        if (this.hasAnswerValue(ansObj)) {
                            count++;
                        }
                    }
                    return count;
                },

                countDoubtful() {
                    let count = 0;
                    for (const q of this.questions) {
                        const ansObj = this.answersMap[q.id];
                        if (ansObj && ansObj.is_doubtful) {
                            count++;
                        }
                    }
                    return count;
                },

                hasAnswerValue(ansObj) {
                    if (!ansObj) return false;
                    const v = ansObj.answer;
                    if (v === null || v === undefined || v === '') return false;
                    if (Array.isArray(v)) return v.length > 0;
                    if (typeof v === 'object') return Object.keys(v).length > 0;
                    return true;
                },

                getPaletteBoxClass(q, idx) {
                    const isCurrent = this.currentIndex === idx;
                    const ansObj = this.answersMap[q.id];
                    const hasAnswer = this.hasAnswerValue(ansObj);
                    const isDoubtful = ansObj && ansObj.is_doubtful;

                    const classes = [];
                    if (isDoubtful) {
                        classes.push('is-doubtful');
                    } else if (hasAnswer) {
                        classes.push('is-answered');
                    }
                    if (isCurrent) {
                        classes.push('is-active');
                    }
                    return classes.join(' ');
                },

                getShortAnswerMarker(q) {
                    const ansObj = this.answersMap[q.id];
                    if (!this.hasAnswerValue(ansObj)) return '';
                    if (typeof ansObj.answer === 'string' && ansObj.answer.length <= 2) {
                        const rawKey = ansObj.answer.toUpperCase();
                        if (q && Array.isArray(q.normalized_options)) {
                            const matched = q.normalized_options.find((opt) => String(opt.key || '').toUpperCase() === rawKey);
                            if (matched && matched.display_key) {
                                return String(matched.display_key).toUpperCase();
                            }
                        }
                        return rawKey;
                    }
                    return '✓';
                },

                setupAntiCheat() {
                    window.onbeforeunload = (e) => {
                        if (!this.isFinishing && !this.examClosed && this.hasEnteredFullscreen) {
                            e.preventDefault();
                            e.returnValue = '';
                            return '';
                        }
                    };

                    const onFullscreenExit = () => {
                        const fsNow = Boolean(document.fullscreenElement || document.webkitFullscreenElement);
                        this.isFullscreenActive = fsNow;
                        if (this.isFinishing || this.examClosed || !this.hasEnteredFullscreen) return;
                        if (Date.now() < this.antiCheatArmedAt) return;
                        if (this.hasUsedFullscreenApi && !fsNow) {
                            this.showFullscreenLock = true;
                            this.handleViolation('fullscreen_exit', 'Keluar dari mode layar penuh atau meminimalkan layar ujian');
                        }
                    };
                    document.addEventListener('fullscreenchange', onFullscreenExit);
                    document.addEventListener('webkitfullscreenchange', onFullscreenExit);

                    window.addEventListener('blur', () => {
                        if (this.isFinishing || this.examClosed || !this.hasEnteredFullscreen) return;
                        if (Date.now() < this.antiCheatArmedAt) return;
                        if (document.activeElement && document.activeElement.tagName === 'SELECT') return;
                        clearTimeout(this._blurDebounce);
                        this._blurDebounce = setTimeout(() => {
                            if (this.isFinishing || this.examClosed || !this.hasEnteredFullscreen) return;
                            if (!document.hasFocus()) {
                                this.showFullscreenLock = true;
                                this.handleViolation('tab_switch', 'Meninggalkan jendela ujian atau meminimalkan aplikasi');
                            }
                        }, 180);
                    });

                    document.addEventListener('visibilitychange', () => {
                        if (document.hidden && !this.isFinishing && !this.examClosed && this.hasEnteredFullscreen) {
                            if (Date.now() < this.antiCheatArmedAt) return;
                            this.showFullscreenLock = true;
                            this.handleViolation('tab_switch', 'Membuka tab lain atau meminimalkan browser saat ujian');
                        }
                    });

                    window.addEventListener('resize', () => {
                        if (this.isFinishing || this.examClosed || !this.hasEnteredFullscreen) return;
                        if (Date.now() < this.antiCheatArmedAt) return;
                        if (this.hasUsedFullscreenApi && window.screen?.availHeight && window.outerHeight < window.screen.availHeight * 0.72) {
                            this.showFullscreenLock = true;
                        }
                    });

                    window.addEventListener('keydown', (e) => {
                        if (this.isFinishing || this.examClosed) return;
                        if (e.key === 'Escape' || e.key === 'F11') {
                            e.preventDefault();
                        }
                        if (e.key === 'F12' || (e.ctrlKey && e.shiftKey && ['I', 'J', 'C'].includes(e.key.toUpperCase())) || (e.ctrlKey && ['u', 's', 'p', 'w', 't', 'n'].includes(e.key.toLowerCase()))) {
                            e.preventDefault();
                            if (this.hasEnteredFullscreen) {
                                this.handleViolation('devtools', 'Mencoba shortcut terlarang atau inspect element saat ujian');
                            }
                        }
                        if (e.key === 'F5' || (e.ctrlKey && e.key.toLowerCase() === 'r')) {
                            e.preventDefault();
                        }
                    });

                    window.addEventListener('contextmenu', (e) => e.preventDefault());
                },

                handleViolation(type, description) {
                    if (!this.enableSecurity || this.isBlocked || this.isFinishing || this.examClosed) return;

                    fetch(this.violationUrl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            type: type,
                            description: description
                        })
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            this.violationCount = data.violation_count;
                            this.violationMessage = data.message;
                            if (data.is_blocked) {
                                this.isBlocked = true;
                                this.showViolationAlert = false;
                                this.showFullscreenLock = false;
                            } else {
                                this.showViolationAlert = true;
                            }
                        }
                    })
                    .catch(() => {});
                },

                dismissViolationAlert() {
                    this.showViolationAlert = false;
                    this.reEnterFullscreenLock();
                }
            };
        };
    </script>
</head>
<body class="h-full antialiased font-sans flex flex-col justify-between overflow-x-hidden"
      x-data="cbtPlayer()"
      x-init="initPlayer()">

    <!-- OVERLAY 0: KONFIRMASI TES ALA TKA PUSMENDIK (AKTIVASI LAYAR PENUH TERKUNCI) -->
    <div x-show="!hasEnteredFullscreen && !isBlocked && !examClosed" x-cloak
         class="fixed inset-0 tka-overlay-z65 z-[65] bg-slate-900/95 flex items-center justify-center p-4 overflow-y-auto">
        <div class="bg-white rounded-2xl max-w-xl w-full overflow-hidden shadow-2xl border border-slate-200 text-slate-800">
            <div class="tka-header px-6 py-4 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <img src="{{ $schoolFaviconUrl ?? asset('images/logo.png') }}" alt="Logo Sekolah" class="w-10 h-10 rounded-xl bg-white p-1 object-contain shrink-0">
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-widest text-blue-200">PUSAT ASESMEN SMAN 1 LENGKONG • MODE TKA-CBT</div>
                        <h2 class="text-base sm:text-lg font-black text-white">Konfirmasi Tes Peserta</h2>
                    </div>
                </div>
                <span class="px-2.5 py-1 rounded-lg bg-white/15 text-[11px] font-bold text-white">LAYAR PENUH</span>
            </div>

            <div class="p-6 space-y-5">
                <div class="border border-slate-200 rounded-xl overflow-hidden text-xs sm:text-sm">
                    <div class="grid grid-cols-3 border-b border-slate-200">
                        <div class="px-4 py-2.5 bg-slate-50 font-bold text-slate-600">Nama Peserta</div>
                        <div class="col-span-2 px-4 py-2.5 font-extrabold text-slate-900">{{ $student->name }} ({{ $student->nis }})</div>
                    </div>
                    <div class="grid grid-cols-3 border-b border-slate-200">
                        <div class="px-4 py-2.5 bg-slate-50 font-bold text-slate-600">Kelas / Ruang</div>
                        <div class="col-span-2 px-4 py-2.5 font-bold text-slate-800">{{ $student->schoolClass?->name ?? '-' }} &bull; {{ $session->room_name ?? 'Ruang 01' }}</div>
                    </div>
                    <div class="grid grid-cols-3 border-b border-slate-200">
                        <div class="px-4 py-2.5 bg-slate-50 font-bold text-slate-600">Mata Uji / Tes</div>
                        <div class="col-span-2 px-4 py-2.5 font-bold text-[#1d4f91]">{{ $exam->subject?->name ?? 'Asesmen' }} — {{ $exam->title }}</div>
                    </div>
                    <div class="grid grid-cols-3 border-b border-slate-200">
                        <div class="px-4 py-2.5 bg-slate-50 font-bold text-slate-600">Status Tes</div>
                        <div class="col-span-2 px-4 py-2.5 font-bold text-emerald-700">{{ $questions->count() }} Butir Soal &bull; {{ $exam->duration_minutes }} Menit</div>
                    </div>
                    <div class="grid grid-cols-3">
                        <div class="px-4 py-2.5 bg-slate-50 font-bold text-slate-600">Sisa Waktu</div>
                        <div class="col-span-2 px-4 py-2.5 font-mono font-black text-slate-900" x-text="formatTimer(remainingSeconds)"></div>
                    </div>
                </div>

                <template x-if="enableCamera">
                    <div class="p-3.5 rounded-xl border text-xs space-y-2.5"
                         :class="cameraReady ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-rose-50 border-rose-200 text-rose-900'">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-extrabold flex items-center gap-1.5">
                                <span>📹</span>
                                <span>Verifikasi Kamera Wajah (Wajib Aktif)</span>
                            </span>
                            <span class="px-2 py-0.5 rounded font-black text-[10px]"
                                  :class="cameraReady ? 'bg-emerald-600 text-white' : 'bg-rose-600 text-white'"
                                  x-text="cameraReady ? 'KAMERA SIAP' : 'WAJIB NYALA'"></span>
                        </div>
                        <div class="flex flex-col sm:flex-row items-center gap-3">
                            <video x-ref="previewVideo" autoplay muted playsinline class="w-36 h-24 rounded-lg bg-slate-900 object-cover border border-slate-300 shrink-0"></video>
                            <div class="space-y-2 flex-1">
                                <p class="text-[11px] leading-relaxed" x-text="cameraReady ? 'Kamera wajah aktif dan siap dipantau langsung oleh Admin / Wakasek Kurikulum / Pengawas selama ujian berlangsung.' : (cameraError || 'Silakan izinkan akses kamera depan perangkat Anda agar tombol MULAI TES dapat ditekan.')"></p>
                                <button type="button" @click="startCameraStream()" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white font-bold text-[11px] cursor-pointer">
                                    📹 Aktifkan / Uji Kamera Wajah
                                </button>
                            </div>
                        </div>
                    </div>
                </template>

                <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900 space-y-1">
                    <div class="font-extrabold">Perhatian Sebelum Memulai:</div>
                    <p class="leading-relaxed text-[11px]">
                        Saat tombol <strong>Mulai</strong> ditekan, tampilan ujian langsung dikunci dalam <strong>Layar Penuh</strong> dan tidak dapat di-minimize. Ketika seluruh soal selesai dan Anda memilih <strong>Finish / Submit</strong>, layar ujian otomatis tertutup.
                    </p>
                </div>

                <button type="button" @click="enterFullscreenExam()"
                        :disabled="enableCamera && !cameraReady"
                        class="w-full py-3.5 px-6 rounded-xl text-white font-black text-sm tracking-wide shadow-lg transition cursor-pointer flex items-center justify-center gap-2 disabled:opacity-45 disabled:cursor-not-allowed"
                        style="background-color: #1d4f91;">
                    <span>▶</span>
                    <span>MULAI TES (MASUK LAYAR PENUH)</span>
                </button>
            </div>
        </div>
    </div>

    <!-- HEADER TKA-CBT RESMI -->
    <header class="tka-header shadow-md sticky top-0 z-30 px-3 sm:px-6 py-2.5 border-b border-blue-900/50">
        <div class="max-w-[1600px] mx-auto flex flex-wrap items-center justify-between gap-3">
            <!-- IDENTITAS APLIKASI & MATA UJI -->
            <div class="flex items-center gap-3 min-w-0">
                <img src="{{ $schoolFaviconUrl ?? asset('images/logo.png') }}" alt="Logo" class="w-9 h-9 rounded-lg bg-white p-0.5 object-contain shrink-0">
                <div class="min-w-0">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-blue-200 truncate">
                        TKA-CBT SMAN 1 LENGKONG &bull; {{ $exam->subject?->name ?? 'MATA UJI' }}
                    </div>
                    <h1 class="font-extrabold text-sm sm:text-base text-white leading-tight truncate max-w-[220px] sm:max-w-lg">
                        {{ $exam->title }}
                    </h1>
                </div>
            </div>

            <!-- KONTROL TKA: FONT SIZE, PESERTA, TIMER, DAFTAR SOAL -->
            <div class="flex items-center gap-2 sm:gap-3 flex-wrap">
                <!-- Pengatur Ukuran Font ala Pusmendik -->
                <div class="hidden md:flex items-center gap-1 bg-white/10 rounded-lg px-2 py-1 border border-white/15 text-xs">
                    <span class="text-[10px] text-blue-100 font-semibold mr-1">Ukuran Soal:</span>
                    <button type="button" @click="fontSize = 'sm'" :class="fontSize === 'sm' ? 'bg-white text-[#1d4f91]' : 'text-white hover:bg-white/15'" class="px-1.5 py-0.5 rounded font-bold cursor-pointer">A-</button>
                    <button type="button" @click="fontSize = 'md'" :class="fontSize === 'md' ? 'bg-white text-[#1d4f91]' : 'text-white hover:bg-white/15'" class="px-1.5 py-0.5 rounded font-bold cursor-pointer">A</button>
                    <button type="button" @click="fontSize = 'lg'" :class="fontSize === 'lg' ? 'bg-white text-[#1d4f91]' : 'text-white hover:bg-white/15'" class="px-1.5 py-0.5 rounded font-bold cursor-pointer">A+</button>
                </div>

                <!-- Identitas Peserta & Auto-Save -->
                <div class="hidden sm:flex flex-col text-right leading-tight px-2">
                    <span class="text-xs font-extrabold text-white truncate max-w-[160px]">{{ $student->name }}</span>
                    <span class="text-[10px] flex items-center justify-end gap-1" :class="saving ? 'text-amber-300' : 'text-emerald-300'">
                        <span class="w-1.5 h-1.5 rounded-full" :class="saving ? 'bg-amber-300 animate-ping' : 'bg-emerald-300'"></span>
                        <span x-show="saving">Menyimpan...</span>
                        <span x-show="!saving">{{ $student->schoolClass?->name ?? '-' }} &bull; Tersimpan</span>
                    </span>
                </div>

                <!-- Sisa Waktu (Timer TKA) -->
                <div class="px-3 py-1.5 rounded-lg border font-mono font-black text-xs sm:text-sm flex items-center gap-1.5 shadow-xs transition"
                     :class="remainingSeconds < 300 ? 'bg-rose-600 text-white border-rose-300 animate-pulse' : 'bg-white text-slate-900 border-blue-200'">
                    <span class="text-[10px] font-sans font-bold uppercase hidden sm:inline opacity-75">Sisa Waktu</span>
                    <span x-text="formatTimer(remainingSeconds)"></span>
                </div>

                <!-- Tombol Buka/Tutup Daftar Soal Khas TKA -->
                <button type="button" @click="togglePalette = !togglePalette"
                        class="px-3 py-1.5 rounded-lg bg-white text-[#1d4f91] hover:bg-blue-50 text-xs font-black flex items-center gap-1.5 shadow-xs cursor-pointer">
                    <span>☷ Daftar Soal</span>
                    <span class="px-1.5 py-0.2 rounded bg-blue-100 text-[#1d4f91] text-[10px]" x-text="countAnswered() + '/' + questions.length"></span>
                </button>
            </div>
        </div>
    </header>

    <!-- SUB-BAR STATUS SOAL -->
    <div class="bg-white border-b border-slate-200 px-3 sm:px-6 py-2 shadow-2xs">
        <div class="max-w-[1600px] mx-auto flex flex-wrap items-center justify-between gap-2 text-xs">
            <div class="flex items-center gap-2.5">
                <span class="tka-badge-no px-3 py-1 rounded-lg font-black text-xs sm:text-sm tracking-wide">
                    SOAL NO. <span x-text="questions.length > 0 ? (currentIndex + 1) : 0"></span>
                </span>
                <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 font-bold" x-text="currentQuestion ? getQuestionTypeName(currentQuestion.question_type) : 'Belum Ada Soal'"></span>
                <template x-if="currentQuestion && currentQuestion.cognitive_level">
                    <span class="hidden sm:inline-block px-2 py-0.5 rounded bg-blue-50 text-[#1d4f91] border border-blue-200 font-bold text-[11px]" x-text="currentQuestion.cognitive_level"></span>
                </template>
            </div>
            <div class="flex items-center gap-2 text-[11px] font-semibold text-slate-500">
                <template x-if="enableCamera">
                    <span class="px-2.5 py-0.5 rounded-md font-bold border"
                          :class="cameraReady && !cameraOfflineLock ? 'text-cyan-700 bg-cyan-50 border-cyan-200' : 'text-rose-700 bg-rose-50 border-rose-200'"
                          x-text="cameraReady && !cameraOfflineLock ? '📹 Kamera Aktif' : '⚠️ Kamera Terputus'"></span>
                </template>
                <button type="button" x-show="hasEnteredFullscreen && !isFullscreenActive" @click="reEnterFullscreenLock()"
                        class="px-2.5 py-0.5 rounded-md font-bold bg-amber-100 text-amber-800 border border-amber-300 cursor-pointer">
                    ⛶ Klik Masuk Layar Penuh
                </button>
                <span x-show="isFullscreenActive" class="hidden sm:inline text-emerald-700 bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 rounded-md font-bold">
                    🔒 Mode Layar Penuh Aktif
                </span>
                <span>Soal <strong class="text-slate-900" x-text="questions.length > 0 ? (currentIndex + 1) : 0"></strong> dari <strong class="text-slate-900" x-text="questions.length"></strong></span>
            </div>
        </div>
    </div>

    <!-- MAIN EXAM WORKSPACE -->
    <main class="max-w-[1600px] mx-auto w-full px-3 sm:px-6 py-4 flex-1 flex flex-col lg:flex-row gap-4 items-stretch">
        <div class="flex-1 min-w-0 flex flex-col">
            <template x-if="questions.length === 0">
                <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-8 text-center space-y-4 max-w-xl mx-auto my-auto">
                    <div class="text-4xl">📄</div>
                    <h2 class="text-lg font-black text-slate-900">Belum Ada Butir Soal Tersedia</h2>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Paket ujian <strong>{{ $exam->title }}</strong> saat ini memiliki 0 butir soal. Silakan hubungi Guru / Pengawas Ruang untuk menambahkan soal terlebih dahulu.
                    </p>
                    <a :href="portalUrl" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#1d4f91] text-white text-xs font-bold">
                        Kembali ke Portal CBT
                    </a>
                </div>
            </template>

            <template x-if="currentQuestion">
                <div id="question-content-container"
                     class="tka-split-pane flex-1"
                     :class="{ 'has-stimulus': Boolean(currentQuestion.stimulus || currentQuestion.media_path) }">

                <!-- PANEL KIRI (STIMULUS / WACANA / MEDIA) -->
                <template x-if="currentQuestion.stimulus || currentQuestion.media_path">
                    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5 sm:p-6 space-y-4 tka-scroll-panel">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                            <span class="text-xs font-black uppercase tracking-wider text-[#1d4f91]">Wacana / Stimulus Soal</span>
                            <span class="text-[11px] text-slate-400">Baca cermat teks atau data di bawah ini</span>
                        </div>
                        <template x-if="currentQuestion.media_path">
                            <div class="rounded-xl overflow-hidden border border-slate-200 bg-slate-50">
                                <img :src="'/storage/' + currentQuestion.media_path" alt="Ilustrasi Soal" class="w-full h-auto object-contain max-h-96 mx-auto">
                            </div>
                        </template>
                        <template x-if="currentQuestion.stimulus">
                            <div class="text-slate-800 font-sans"
                                 :class="'tka-font-' + fontSize"
                                 x-html="renderRichContent(currentQuestion.stimulus)"></div>
                        </template>
                    </div>
                </template>

                <!-- PANEL KANAN / UTAMA (PERTANYAAN & LEMBAR JAWABAN) -->
                <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5 sm:p-7 flex flex-col justify-between tka-scroll-panel"
                     :class="{ 'max-w-4xl mx-auto w-full': !(currentQuestion.stimulus || currentQuestion.media_path) }">
                    <div class="space-y-5">
                        <div class="text-slate-900 font-semibold leading-relaxed"
                             :class="'tka-font-' + fontSize"
                             x-html="renderRichContent(currentQuestion.question_text)"></div>

                        <div class="pt-2 space-y-3">
                            <!-- 1. PILIHAN GANDA -->
                            <template x-if="currentQuestion.question_type === 'multiple_choice'">
                                <div class="space-y-2.5">
                                    <template x-for="(opt, idx) in (currentQuestion.normalized_options || [])" :key="currentQuestion.id + '_mc_' + idx">
                                        <label class="flex items-center gap-3.5 p-3.5 rounded-xl border-2 cursor-pointer transition"
                                               :class="currentAnswer === opt.key ? 'bg-blue-50 border-[#1d4f91] text-slate-950 shadow-2xs' : 'bg-white border-slate-200 hover:border-blue-300 hover:bg-slate-50 text-slate-800'">
                                            <input type="radio" :name="'mc_' + currentQuestion.id" :value="opt.key" x-model="currentAnswer" @change="saveCurrentAnswer()" class="sr-only">
                                            <span class="w-8 h-8 rounded-full font-black text-xs flex items-center justify-center shrink-0 border-2 transition"
                                                  :class="currentAnswer === opt.key ? 'bg-[#1d4f91] border-[#1d4f91] text-white' : 'bg-slate-50 border-slate-300 text-slate-700'"
                                                  x-text="opt.display_key || String.fromCharCode(65 + idx)"></span>
                                            <span class="font-medium flex-1" :class="'tka-font-' + fontSize" x-html="renderRichContent(opt.text)"></span>
                                        </label>
                                    </template>
                                </div>
                            </template>

                            <!-- 2. PILIHAN GANDA KOMPLEKS -->
                            <template x-if="currentQuestion.question_type === 'complex_multiple_choice'">
                                <div class="space-y-2.5">
                                    <div class="px-3 py-1.5 rounded-lg bg-blue-50 border border-blue-200 text-xs font-bold text-[#1d4f91]">
                                        Pilihan Ganda Kompleks: Pilih lebih dari satu jawaban yang benar (tanda centang).
                                    </div>
                                    <template x-for="(opt, idx) in (currentQuestion.normalized_options || [])" :key="currentQuestion.id + '_cmc_' + idx">
                                        <label class="flex items-center gap-3.5 p-3.5 rounded-xl border-2 cursor-pointer transition"
                                               :class="(Array.isArray(currentAnswer) && currentAnswer.includes(opt.key)) ? 'bg-blue-50 border-[#1d4f91] text-slate-950' : 'bg-white border-slate-200 hover:border-blue-300 hover:bg-slate-50 text-slate-800'">
                                            <input type="checkbox" :value="opt.key" :checked="Array.isArray(currentAnswer) && currentAnswer.includes(opt.key)" @change="toggleComplexOption(opt.key)" class="w-5 h-5 rounded text-[#1d4f91] border-slate-300 focus:ring-[#1d4f91]">
                                            <span class="font-black text-[#1d4f91] w-6 shrink-0 text-sm" x-text="(opt.display_key || String.fromCharCode(65 + idx)) + '.'"></span>
                                            <span class="font-medium flex-1" :class="'tka-font-' + fontSize" x-html="renderRichContent(opt.text)"></span>
                                        </label>
                                    </template>
                                </div>
                            </template>

                            <!-- 3. PGK KATEGORI / BENAR-SALAH -->
                            <template x-if="currentQuestion.question_type === 'true_false'">
                                <div class="space-y-3">
                                    <div class="px-3 py-1.5 rounded-lg bg-blue-50 border border-blue-200 text-xs font-bold text-[#1d4f91]">
                                        Pilih kolom Benar atau Salah untuk setiap pernyataan di bawah ini.
                                    </div>
                                    <div class="overflow-x-auto border border-slate-300 rounded-xl">
                                        <table class="w-full text-left border-collapse">
                                            <thead class="bg-[#1d4f91] text-white text-xs font-bold">
                                                <tr>
                                                    <th class="py-3 px-4 border-r border-blue-800">Pernyataan</th>
                                                    <th class="py-3 px-4 text-center w-24 border-r border-blue-800">Benar</th>
                                                    <th class="py-3 px-4 text-center w-24">Salah</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-slate-200 text-xs sm:text-sm">
                                                <template x-for="(stmt, idx) in (currentQuestion.normalized_options || [])" :key="currentQuestion.id + '_tf_' + idx">
                                                    <tr class="hover:bg-slate-50">
                                                        <td class="py-3 px-4 font-medium text-slate-800 border-r border-slate-200" :class="'tka-font-' + fontSize" x-html="renderRichContent(stmt.statement)"></td>
                                                        <td class="py-3 px-4 text-center border-r border-slate-200">
                                                            <input type="radio" :name="'tf_' + currentQuestion.id + '_' + idx" value="true" :checked="currentAnswer && currentAnswer[idx] === 'true'" @change="setTrueFalse(idx, 'true')" class="w-4 h-4 text-[#1d4f91] cursor-pointer">
                                                        </td>
                                                        <td class="py-3 px-4 text-center">
                                                            <input type="radio" :name="'tf_' + currentQuestion.id + '_' + idx" value="false" :checked="currentAnswer && currentAnswer[idx] === 'false'" @change="setTrueFalse(idx, 'false')" class="w-4 h-4 text-[#1d4f91] cursor-pointer">
                                                        </td>
                                                    </tr>
                                                </template>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </template>

                            <!-- 4. MENJODOHKAN -->
                            <template x-if="currentQuestion.question_type === 'matching'">
                                <div class="space-y-3">
                                    <div class="px-3 py-1.5 rounded-lg bg-blue-50 border border-blue-200 text-xs font-bold text-[#1d4f91]">
                                        Pasangkan setiap pernyataan di sisi kiri dengan jawaban tepat di sisi kanan.
                                    </div>
                                    <div class="space-y-2.5">
                                        <template x-for="(pair, idx) in (currentQuestion.normalized_options || [])" :key="currentQuestion.id + '_m_' + idx">
                                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 p-3 rounded-xl bg-slate-50 border border-slate-200">
                                                <span class="font-semibold text-slate-800 sm:w-1/2" :class="'tka-font-' + fontSize" x-text="pair.premise"></span>
                                                <select :value="currentAnswer ? currentAnswer[idx] : ''" @change="setMatching(idx, $event.target.value)" class="text-xs sm:text-sm rounded-lg bg-white border border-slate-300 py-2 px-3 text-slate-900 sm:w-1/2 font-semibold">
                                                    <option value="">-- Pilih Pasangan Jawaban --</option>
                                                    <template x-for="(target, tIdx) in (currentQuestion.randomized_responses || currentQuestion.normalized_options || [])" :key="currentQuestion.id + '_mt_' + tIdx">
                                                        <option :value="target.response" x-text="target.response"></option>
                                                    </template>
                                                </select>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>

                            <!-- 5. ISIAN SINGKAT -->
                            <template x-if="currentQuestion.question_type === 'short_answer'">
                                <div class="space-y-2">
                                    <label class="block text-xs font-bold text-slate-700">Ketikkan jawaban singkat Anda:</label>
                                    <input type="text" x-model="currentAnswer" @input.debounce.500ms="saveCurrentAnswer()" placeholder="Tulis jawaban di sini..." class="w-full text-sm rounded-xl bg-white border-2 border-slate-300 py-3 px-4 font-bold text-slate-900 focus:border-[#1d4f91] focus:outline-none">
                                </div>
                            </template>

                            <!-- 6. URAIAN / ESAI -->
                            <template x-if="currentQuestion.question_type === 'essay'">
                                <div class="space-y-2">
                                    <label class="block text-xs font-bold text-slate-700">Tuliskan uraian jawaban lengkap Anda:</label>
                                    <textarea rows="6" x-model="currentAnswer" @input.debounce.600ms="saveCurrentAnswer()" placeholder="Tuliskan langkah penyelesaian atau uraian jawaban..." class="w-full text-sm rounded-xl bg-white border-2 border-slate-300 p-4 text-slate-900 focus:border-[#1d4f91] focus:outline-none leading-relaxed"></textarea>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
                </div>
            </template>
        </div>

        <!-- SPACE KHUSUS KAMERA PENGAWAS (TERPISAH AGAR TIDAK MENUTUPI SOAL) -->
        <template x-if="enableCamera">
            <aside x-show="hasEnteredFullscreen && !cameraOfflineLock && !isBlocked && !examClosed" x-cloak
                   aria-label="Ruang Kamera Pengawasan Siswa"
                   class="tka-cam-sidebar order-first lg:order-last w-full lg:w-48 xl:w-52 shrink-0 flex flex-row lg:flex-col items-center lg:items-stretch gap-3 p-3 rounded-2xl bg-white border border-slate-200 shadow-xs lg:self-start">
                <div class="tka-cam-video-box relative w-28 h-20 lg:w-full lg:h-36 rounded-xl overflow-hidden bg-slate-900 border-2 shrink-0"
                     :class="cameraReady ? 'border-emerald-500' : 'border-rose-500'">
                    <video x-ref="livePiPVideo"
                           autoplay muted playsinline
                           class="w-full h-full object-cover"></video>
                    <span class="absolute top-1.5 left-1.5 px-1.5 py-0.5 rounded bg-slate-950/80 text-white text-[9px] font-black tracking-wider flex items-center gap-1">
                        <span class="w-1.5 h-1.5 rounded-full" :class="cameraReady ? 'bg-emerald-400 animate-pulse' : 'bg-rose-500'"></span>
                        REC
                    </span>
                </div>
                <div class="flex-1 min-w-0 space-y-1 text-[11px]">
                    <div class="font-extrabold text-slate-900 flex items-center gap-1">
                        <span>📹</span>
                        <span>Kamera Pengawas</span>
                    </div>
                    <p class="text-[10px] text-slate-500 leading-snug">
                        Wajah terekam aktif. Status: <strong class="text-emerald-700" x-text="cameraUploadNote"></strong>
                    </p>
                    <div class="pt-1 flex flex-wrap gap-1 text-[10px] font-bold">
                        <span class="px-2 py-0.5 rounded bg-indigo-50 text-[#1d4f91] border border-indigo-200">
                            {{ $session->room_name ?? 'Ruang 01' }}
                        </span>
                        <template x-if="enableSecurity">
                            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700"
                                  x-text="'Pelanggaran: ' + violationCount + '/' + maxViolations"></span>
                        </template>
                    </div>
                </div>
                <canvas x-ref="snapshotCanvas" width="240" height="180" class="hidden"></canvas>
            </aside>
        </template>
    </main>

    <!-- FOOTER NAVIGASI TOMBOL STANDAR TKA -->
    <footer class="bg-white border-t border-slate-300 sticky bottom-0 z-20 px-3 sm:px-6 py-3 shadow-lg">
        <div class="max-w-[1600px] mx-auto flex items-center justify-between gap-2 sm:gap-4">
            <button type="button" @click="prevQuestion()" :disabled="currentIndex === 0 || questions.length === 0"
                    class="px-4 sm:px-6 py-2.5 rounded-xl bg-slate-700 hover:bg-slate-800 disabled:opacity-40 disabled:cursor-not-allowed text-white text-xs sm:text-sm font-black transition cursor-pointer flex items-center gap-1.5">
                <span>‹</span>
                <span>Soal Sebelumnya</span>
            </button>

            <label class="flex items-center gap-2 cursor-pointer text-xs sm:text-sm font-black select-none px-4 sm:px-6 py-2.5 rounded-xl border-2 transition"
                   :class="isCurrentDoubtful ? 'bg-amber-400 text-slate-950 border-amber-500 shadow-xs' : 'bg-amber-100 text-amber-900 border-amber-300 hover:bg-amber-200'">
                <input type="checkbox" x-model="isCurrentDoubtful" @change="saveCurrentAnswer()" class="w-4 h-4 rounded text-slate-900 focus:ring-amber-500">
                <span>Ragu-Ragu</span>
            </label>

            <div class="flex items-center gap-2">
                <template x-if="currentIndex < questions.length - 1">
                    <button type="button" @click="nextQuestion()"
                            class="px-5 sm:px-7 py-2.5 rounded-xl text-white text-xs sm:text-sm font-black transition cursor-pointer flex items-center gap-1.5 shadow-sm"
                            style="background-color: #1d4f91;">
                        <span>Soal Berikutnya</span>
                        <span>›</span>
                    </button>
                </template>

                <template x-if="questions.length > 0 && currentIndex >= questions.length - 1">
                    <button type="button" @click="openFinishModal()"
                            class="px-5 sm:px-7 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs sm:text-sm font-black transition cursor-pointer flex items-center gap-1.5 shadow-md">
                        <span>✓</span>
                        <span>Selesai / Finish</span>
                    </button>
                </template>
            </div>
        </div>
    </footer>

    <!-- DRAWER POPUP DAFTAR SOAL KHAS TKA -->
    <div x-show="togglePalette" x-cloak class="fixed inset-0 z-40 bg-slate-900/60 backdrop-blur-xs flex justify-end">
        <div class="bg-white w-full max-w-md h-full shadow-2xl flex flex-col border-l border-slate-200" @click.away="togglePalette = false">
            <div class="tka-header px-5 py-4 flex items-center justify-between">
                <div>
                    <h3 class="font-black text-white text-sm sm:text-base">Daftar Nomor Soal TKA-CBT</h3>
                    <p class="text-[11px] text-blue-200">Ketuk nomor untuk melompat langsung ke soal</p>
                </div>
                <button type="button" @click="togglePalette = false" class="text-white/80 hover:text-white text-2xl font-bold leading-none cursor-pointer">&times;</button>
            </div>

            <div class="p-4 border-b border-slate-200 bg-slate-50 grid grid-cols-3 gap-2 text-[11px] font-bold text-slate-700">
                <div class="flex items-center gap-1.5">
                    <span class="w-4 h-4 rounded bg-slate-900 inline-block"></span>
                    <span>Dijawab (<span x-text="countAnswered()"></span>)</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="w-4 h-4 rounded bg-yellow-400 border border-yellow-500 inline-block"></span>
                    <span>Ragu (<span x-text="countDoubtful()"></span>)</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="w-4 h-4 rounded bg-white border border-slate-400 inline-block"></span>
                    <span>Kosong (<span x-text="questions.length - countAnswered()"></span>)</span>
                </div>
            </div>

            <div class="flex-1 overflow-y-auto p-5">
                <div class="grid grid-cols-5 gap-3">
                    <template x-for="(q, idx) in questions" :key="q.id">
                        <button type="button" @click="goToQuestion(idx); togglePalette = false;"
                                class="tka-qbox"
                                :class="getPaletteBoxClass(q, idx)">
                            <span x-text="idx + 1"></span>
                            <template x-if="getShortAnswerMarker(q)">
                                <span class="tka-qbox-tag" x-text="getShortAnswerMarker(q)"></span>
                            </template>
                        </button>
                    </template>
                </div>
            </div>

            <div class="p-4 border-t border-slate-200 bg-slate-50">
                <button type="button" @click="togglePalette = false; openFinishModal()"
                        class="w-full py-3 px-4 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-black text-xs sm:text-sm cursor-pointer shadow-sm">
                    ✓ Finish / Kumpulkan Jawaban Ujian
                </button>
            </div>
        </div>
    </div>

    <!-- OVERLAY WAJIB KAMERA AKTIF -->
    <div x-show="hasEnteredFullscreen && enableCamera && cameraOfflineLock && !isBlocked && !examClosed" x-cloak
         class="fixed inset-0 tka-overlay-z71 z-[71] bg-slate-950/98 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 sm:p-7 shadow-2xl border-2 border-rose-500 text-center space-y-4">
            <div class="w-16 h-16 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center mx-auto text-3xl">📹</div>
            <div>
                <h3 class="text-lg font-black text-slate-900">Kamera Wajah Wajib Menyala!</h3>
                <p class="text-xs text-slate-600 mt-1.5 leading-relaxed">
                    Kamera Anda terdeteksi mati, terhalang, atau izinnya dicabut. Nyalakan kembali kamera depan agar wajah Anda dapat dipantau pengawas dan Anda dapat melanjutkan ujian.
                </p>
            </div>
            <button type="button" @click="reEnableCamera()"
                    class="w-full py-3 px-4 rounded-xl text-white font-black text-xs sm:text-sm cursor-pointer shadow-md"
                    style="background-color: #1d4f91;">
                📹 Nyalakan Kembali Kamera &amp; Lanjut Ujian
            </button>
        </div>
    </div>

    <!-- OVERLAY KUNCI LAYAR PENUH -->
    <div x-show="hasEnteredFullscreen && showFullscreenLock && !isBlocked && !examClosed" x-cloak
         class="fixed inset-0 tka-overlay-z70 z-[70] bg-slate-950/98 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 sm:p-7 shadow-2xl border-2 border-amber-400 text-center space-y-4">
            <div class="w-16 h-16 rounded-2xl bg-amber-100 text-amber-600 flex items-center justify-center mx-auto text-3xl">🔒</div>
            <div>
                <h3 class="text-lg font-black text-slate-900">Mode Layar Penuh Wajib Aktif!</h3>
                <p class="text-xs text-slate-600 mt-1.5 leading-relaxed">
                    Ujian tidak dapat di-minimize atau dikerjakan di luar mode layar penuh. Silakan kembali ke layar penuh untuk melanjutkan ujian.
                </p>
                <template x-if="violationMessage">
                    <p class="text-xs font-bold text-rose-600 mt-2" x-text="violationMessage"></p>
                </template>
            </div>
            <button type="button" @click="reEnterFullscreenLock()"
                    class="w-full py-3 px-4 rounded-xl text-white font-black text-xs sm:text-sm cursor-pointer shadow-md"
                    style="background-color: #1d4f91;">
                Kembali ke Layar Penuh &amp; Lanjut Ujian
            </button>
        </div>
    </div>

    <!-- MODAL PERINGATAN PELANGGARAN KEAMANAN -->
    <div x-show="showViolationAlert && !isBlocked && !examClosed" x-cloak class="fixed inset-0 tka-overlay-z68 z-[68] overflow-y-auto bg-slate-900/85 backdrop-blur-md flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-rose-300 text-center space-y-4">
            <div class="w-16 h-16 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center mx-auto">
                <svg class="w-9 h-9" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            </div>
            <div>
                <h3 class="text-lg font-black text-slate-900">Peringatan Keamanan CBT!</h3>
                <p class="text-xs text-rose-600 font-bold mt-1" x-text="violationMessage"></p>
                <p class="text-xs text-slate-500 mt-2">
                    Pelanggaran Ke-<span class="font-bold text-slate-900" x-text="violationCount"></span> dari batas toleransi <span class="font-bold text-slate-900" x-text="maxViolations"></span>x.
                </p>
            </div>
            <button type="button" @click="dismissViolationAlert()" class="w-full py-2.5 px-4 rounded-xl bg-slate-900 text-white font-bold text-xs transition cursor-pointer">
                Saya Mengerti &amp; Kembali ke Layar Penuh
            </button>
        </div>
    </div>

    <!-- OVERLAY TERBLOKIR OTOMATIS -->
    <div x-show="isBlocked" x-cloak class="fixed inset-0 tka-overlay-z75 z-[75] bg-rose-950/95 backdrop-blur-lg flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-lg w-full p-8 shadow-2xl border border-rose-500 text-center space-y-5">
            <div class="w-20 h-20 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center mx-auto animate-bounce">
                <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
            </div>
            <div>
                <span class="px-3 py-1 rounded-full bg-rose-100 text-rose-700 text-xs font-black uppercase tracking-wider">Akses Terkunci Otomatis</span>
                <h3 class="text-2xl font-black text-slate-900 mt-2">Ujian Anda Telah Terblokir</h3>
                <p class="text-xs text-slate-600 mt-2 leading-relaxed">
                    Sistem mendeteksi pelanggaran keamanan sebanyak <span class="font-bold text-rose-600" x-text="violationCount"></span> kali. Silakan lapor kepada Pengawas Ruang Ujian untuk pembukaan blokir.
                </p>
            </div>
            <div class="pt-2">
                <button type="button" onclick="window.location.reload()" class="px-5 py-2.5 rounded-xl bg-slate-900 text-white font-bold text-xs cursor-pointer">
                    Cek Status Pembukaan Blokir
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL KONFIRMASI SELESAI -->
    <div x-show="showFinishModal && !examClosed" x-cloak class="fixed inset-0 tka-overlay-z69 z-[69] overflow-y-auto bg-slate-900/75 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-md w-full overflow-hidden shadow-2xl border border-slate-200 text-left" @click.away="showFinishModal = false">
            <div class="tka-header px-5 py-3.5">
                <h3 class="text-base font-black text-white">Konfirmasi Tes Selesai</h3>
                <p class="text-[11px] text-blue-200">Periksa ringkasan pengerjaan sebelum menutup aplikasi</p>
            </div>

            <div class="p-5 space-y-4">
                <div class="bg-slate-50 p-4 rounded-xl border border-slate-200 text-xs space-y-2">
                    <div class="flex justify-between">
                        <span class="text-slate-500">Total Butir Soal:</span>
                        <strong class="font-bold text-slate-900" x-text="questions.length"></strong>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-emerald-700 font-semibold">Sudah Dijawab:</span>
                        <strong class="font-bold text-emerald-700" x-text="countAnswered()"></strong>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-amber-600 font-semibold">Ditandai Ragu-Ragu:</span>
                        <strong class="font-bold text-amber-600" x-text="countDoubtful()"></strong>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-rose-600 font-semibold">Belum Dijawab:</span>
                        <strong class="font-bold text-rose-600" x-text="questions.length - countAnswered()"></strong>
                    </div>
                </div>

                <label class="flex items-start gap-2.5 p-3 rounded-xl bg-blue-50 border border-blue-200 text-xs text-slate-800 cursor-pointer">
                    <input type="checkbox" x-model="confirmFinishChecked" class="mt-0.5 w-4 h-4 rounded text-[#1d4f91]">
                    <span class="font-bold leading-snug">Saya yakin ingin mengakhiri ujian, mengirimkan seluruh jawaban ke server, dan menutup aplikasi ujian.</span>
                </label>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="showFinishModal = false" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 cursor-pointer">
                        Kembali ke Soal
                    </button>
                    <button type="button"
                            @click="submitAndCloseExam()"
                            :disabled="!confirmFinishChecked || submittingFinish"
                            class="px-5 py-2.5 rounded-xl text-xs font-black bg-rose-600 hover:bg-rose-700 disabled:opacity-45 disabled:cursor-not-allowed text-white shadow-md transition cursor-pointer">
                        <span x-text="submittingFinish ? 'Mengirim...' : '✓ Finish / Submit & Tutup'"></span>
                    </button>
                </div>

                <form id="cbt-finish-fallback-form" method="POST" :action="finishUrl" class="hidden">
                    @csrf
                </form>
            </div>
        </div>
    </div>

    <!-- LAYAR TRANSISI PENUTUPAN OTOMATIS -->
    <div x-show="examClosed" x-cloak class="fixed inset-0 tka-overlay-z80 z-[80] bg-slate-950 text-white flex items-center justify-center p-6">
        <div class="text-center space-y-3 max-w-sm">
            <div class="w-16 h-16 rounded-2xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center mx-auto text-3xl font-black">✓</div>
            <h2 class="text-lg font-black">Ujian Selesai &amp; Tersimpan</h2>
            <p class="text-xs text-slate-300">Menutup aplikasi ujian dari layar...</p>
        </div>
    </div>
</body>
</html>
