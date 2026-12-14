(function (global) {
    'use strict';

    function makeRandomId(prefix) {
        try {
            if (global.crypto && typeof global.crypto.randomUUID === 'function') {
                return prefix + '_' + global.crypto.randomUUID().replace(/-/g, '').slice(0, 24);
            }
        } catch (e) {}
        return prefix + '_' + Math.random().toString(36).slice(2, 12) + Date.now().toString(36);
    }

    function serializeCandidate(cand) {
        if (!cand || !cand.candidate) {
            return null;
        }
        return {
            candidate: String(cand.candidate),
            sdpMid: cand.sdpMid !== undefined && cand.sdpMid !== null ? String(cand.sdpMid) : null,
            sdpMLineIndex: cand.sdpMLineIndex !== undefined && cand.sdpMLineIndex !== null ? Number(cand.sdpMLineIndex) : null
        };
    }

    function waitForInitialIce(pc, timeoutMs) {
        if (!pc || pc.iceGatheringState === 'complete') {
            return Promise.resolve();
        }
        return new Promise((resolve) => {
            let done = false;
            const finish = () => {
                if (done) return;
                done = true;
                try { pc.removeEventListener('icegatheringstatechange', onChange); } catch (e) {}
                resolve();
            };
            const onChange = () => {
                if (pc.iceGatheringState === 'complete') {
                    finish();
                }
            };
            try {
                pc.addEventListener('icegatheringstatechange', onChange);
            } catch (e) {}
            setTimeout(finish, timeoutMs || 260);
        });
    }

    function isPeerConnected(pc) {
        if (!pc) return false;
        const cs = pc.connectionState || '';
        const ice = pc.iceConnectionState || '';
        return cs === 'connected' || ice === 'connected' || ice === 'completed';
    }

    let _webpSupportedCache = null;
    function encodeCanvasFrame(canvas, quality, callback) {
        if (typeof canvas.toBlob !== 'function') {
            callback(null, null);
            return;
        }

        const preferWebp = _webpSupportedCache !== false;
        const mime = preferWebp ? 'image/webp' : 'image/jpeg';

        canvas.toBlob((blob) => {
            if (blob && blob.type === 'image/webp') {
                _webpSupportedCache = true;
                callback(blob, 'cam.webp');
                return;
            }
            if (preferWebp) {
                _webpSupportedCache = false;
                canvas.toBlob((jpgBlob) => {
                    callback(jpgBlob || null, 'cam.jpg');
                }, 'image/jpeg', quality);
                return;
            }
            callback(blob || null, 'cam.jpg');
        }, mime, quality);
    }

    /**
     * Sisi Siswa: Live Video WebRTC Low-Latency (<150ms) + Adaptive WebP/JPEG Fallback (~150-260ms).
     */
    class CbtLiveVideoStudent {
        constructor(options) {
            this.syncUrl = options.syncUrl || '';
            this.snapshotUrl = options.snapshotUrl || '';
            this.csrfToken = options.csrfToken || '';
            this.bootId = options.bootId || makeRandomId('boot');
            this.iceServers = Array.isArray(options.iceServers) ? options.iceServers : [{ urls: 'stun:stun.l.google.com:19302' }];
            this.maxBitrateBps = Number(options.maxBitrateBps) > 0 ? Number(options.maxBitrateBps) : 240000;
            this.fallbackIntervalMs = Math.max(150, Number(options.fallbackIntervalMs) || 260);
            this.zoomFallbackIntervalMs = Math.max(100, Number(options.zoomFallbackIntervalMs) || 150);
            this.idleHeartbeatMs = Math.max(5000, Number(options.idleHeartbeatMs) || 12000);
            this.getMediaStream = typeof options.getMediaStream === 'function' ? options.getMediaStream : () => null;
            this.getCaptureElements = typeof options.getCaptureElements === 'function' ? options.getCaptureElements : () => ({ video: null, canvas: null });
            this.isReadyToStream = typeof options.isReadyToStream === 'function' ? options.isReadyToStream : () => false;
            this.onStatusChange = typeof options.onStatusChange === 'function' ? options.onStatusChange : () => {};

            this.peers = new Map();
            this.watchActive = false;
            this.zoomActive = false;
            this.watchersCount = 0;
            this.running = false;
            this.syncTimer = null;
            this.frameTimer = null;
            this.syncInFlight = false;
            this.resyncRequested = false;
            this.frameInFlight = false;
            this.pendingAnswers = {};
            this.pendingLocalIce = {};
            this.immediateSyncDebounce = null;
        }

        start() {
            if (this.running) return;
            this.running = true;
            this.syncNow();
            this.scheduleNextFrameUpload(120);
        }

        stop() {
            this.running = false;
            this.resyncRequested = false;
            if (this.syncTimer) {
                clearTimeout(this.syncTimer);
                this.syncTimer = null;
            }
            if (this.frameTimer) {
                clearTimeout(this.frameTimer);
                this.frameTimer = null;
            }
            if (this.immediateSyncDebounce) {
                clearTimeout(this.immediateSyncDebounce);
                this.immediateSyncDebounce = null;
            }
            for (const entry of this.peers.values()) {
                this.disposePeer(entry);
            }
            this.peers.clear();
            this.watchActive = false;
            this.zoomActive = false;
            this.watchersCount = 0;
        }

        hasConnectedWebRtcPeer() {
            if (this.peers.size === 0) return false;
            for (const entry of this.peers.values()) {
                if (isPeerConnected(entry.pc)) {
                    return true;
                }
            }
            return false;
        }

        hasPendingNegotiation() {
            for (const entry of this.peers.values()) {
                const cs = entry.pc ? (entry.pc.connectionState || 'new') : 'new';
                if (cs === 'new' || cs === 'connecting') {
                    return true;
                }
            }
            return false;
        }

        emitStatus() {
            let connectedCount = 0;
            for (const entry of this.peers.values()) {
                if (isPeerConnected(entry.pc)) {
                    connectedCount++;
                }
            }
            this.onStatusChange({
                watchActive: this.watchActive,
                zoomActive: this.zoomActive,
                watchersCount: this.watchersCount,
                webrtcConnectedCount: connectedCount,
                mode: connectedCount > 0 ? 'webrtc_video' : (this.watchActive ? 'live_stream' : 'heartbeat')
            });
        }

        applySenderTuning() {
            const targetBitrate = this.zoomActive ? Math.max(420000, this.maxBitrateBps * 2) : this.maxBitrateBps;
            for (const entry of this.peers.values()) {
                const sender = entry && entry.sender;
                if (!sender || typeof sender.getParameters !== 'function' || typeof sender.setParameters !== 'function') {
                    continue;
                }
                try {
                    const params = sender.getParameters() || {};
                    if (!Array.isArray(params.encodings) || params.encodings.length === 0) {
                        params.encodings = [{}];
                    }
                    if (params.encodings[0].maxBitrate !== targetBitrate) {
                        params.encodings[0].maxBitrate = targetBitrate;
                        params.encodings[0].maxFramerate = 24;
                        params.degradationPreference = 'maintain-framerate';
                        sender.setParameters(params).catch(() => {});
                    }
                } catch (e) {}
            }
        }

        disposePeer(entry) {
            if (!entry || !entry.pc) return;
            try {
                entry.pc.onicecandidate = null;
                entry.pc.onconnectionstatechange = null;
                entry.pc.oniceconnectionstatechange = null;
                entry.pc.close();
            } catch (e) {}
            entry.sender = null;
        }

        scheduleImmediateSync(delayMs) {
            if (!this.running) return;
            if (this.syncInFlight) {
                this.resyncRequested = true;
                return;
            }
            if (this.immediateSyncDebounce) {
                clearTimeout(this.immediateSyncDebounce);
            }
            this.immediateSyncDebounce = setTimeout(() => {
                this.immediateSyncDebounce = null;
                this.syncNow();
            }, typeof delayMs === 'number' ? delayMs : 35);
        }

        scheduleNextSync() {
            if (!this.running) return;
            if (this.syncTimer) clearTimeout(this.syncTimer);
            const hasPending = this.hasPendingNegotiation() || Object.keys(this.pendingAnswers).length > 0;
            let delay = 2800;
            if (this.watchActive) {
                delay = hasPending || !this.hasConnectedWebRtcPeer() ? 600 : 3000;
            }
            this.syncTimer = setTimeout(() => this.syncNow(), delay);
        }

        async syncNow() {
            if (!this.running || !this.syncUrl) return;
            if (this.syncInFlight) {
                this.resyncRequested = true;
                return;
            }
            this.syncInFlight = true;
            this.resyncRequested = false;

            const answersSnapshot = { ...this.pendingAnswers };
            const iceSnapshot = {};
            for (const [vid, list] of Object.entries(this.pendingLocalIce)) {
                if (Array.isArray(list) && list.length > 0) {
                    iceSnapshot[vid] = [...list];
                }
            }

            try {
                const res = await fetch(this.syncUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        boot_id: this.bootId,
                        answers: answersSnapshot,
                        ice_candidates: iceSnapshot
                    })
                });

                if (res.ok) {
                    const data = await res.json();
                    for (const vid of Object.keys(answersSnapshot)) {
                        if (this.pendingAnswers[vid] && this.pendingAnswers[vid].offer_id === answersSnapshot[vid].offer_id) {
                            delete this.pendingAnswers[vid];
                        }
                    }
                    for (const [vid, sent] of Object.entries(iceSnapshot)) {
                        if (Array.isArray(this.pendingLocalIce[vid])) {
                            this.pendingLocalIce[vid].splice(0, sent.length);
                        }
                    }

                    const wasWatchActive = this.watchActive;
                    const wasZoomActive = this.zoomActive;
                    this.watchActive = Boolean(data.watch_active);
                    this.zoomActive = Boolean(data.zoom_active);
                    this.watchersCount = Number(data.watchers_count || 0);

                    if ((this.watchActive && !wasWatchActive) || (this.zoomActive && !wasZoomActive)) {
                        this.scheduleNextFrameUpload(30);
                    }
                    if (this.zoomActive !== wasZoomActive) {
                        this.applySenderTuning();
                    }

                    const offers = Array.isArray(data.offers) ? data.offers : [];
                    await this.handleOffers(offers);
                    this.emitStatus();
                }
            } catch (e) {
            } finally {
                this.syncInFlight = false;
                if (this.resyncRequested) {
                    this.resyncRequested = false;
                    setTimeout(() => this.syncNow(), 15);
                } else {
                    this.scheduleNextSync();
                }
            }
        }

        async handleOffers(offers) {
            const activeViewerIds = new Set();
            for (const offerItem of offers) {
                if (!offerItem || !offerItem.viewer_id || !offerItem.sdp || !offerItem.offer_id) continue;
                const viewerId = String(offerItem.viewer_id);
                const offerId = String(offerItem.offer_id);
                activeViewerIds.add(viewerId);

                let entry = this.peers.get(viewerId);
                if (!entry || entry.offerId !== offerId || (entry.pc && entry.pc.connectionState === 'failed')) {
                    if (entry) {
                        this.disposePeer(entry);
                        this.peers.delete(viewerId);
                    }
                    entry = await this.createAnswerPeer(viewerId, offerId, offerItem.sdp);
                }

                if (entry && entry.pc && Array.isArray(offerItem.ice_candidates)) {
                    for (const cand of offerItem.ice_candidates) {
                        if (!cand || !cand.candidate) continue;
                        const key = String(cand.candidate);
                        if (entry.appliedIce.has(key)) continue;
                        entry.appliedIce.add(key);
                        try {
                            await entry.pc.addIceCandidate(cand);
                        } catch (e) {}
                    }
                }
            }

            const now = Date.now();
            for (const [viewerId, entry] of this.peers.entries()) {
                if (activeViewerIds.has(viewerId)) {
                    entry.lastSeenAt = now;
                } else if (now - entry.lastSeenAt > 15000) {
                    this.disposePeer(entry);
                    this.peers.delete(viewerId);
                }
            }
        }

        async createAnswerPeer(viewerId, offerId, offerSdp) {
            const stream = this.getMediaStream();
            if (!stream || typeof global.RTCPeerConnection !== 'function') {
                return null;
            }

            const tracks = stream.getVideoTracks();
            if (!tracks || tracks.length === 0) {
                return null;
            }

            const track = tracks[0];
            try {
                if ('contentHint' in track) {
                    track.contentHint = 'motion';
                }
            } catch (e) {}

            const pc = new global.RTCPeerConnection({ iceServers: this.iceServers });
            const entry = {
                viewerId,
                offerId,
                pc,
                sender: null,
                appliedIce: new Set(),
                lastSeenAt: Date.now()
            };
            this.peers.set(viewerId, entry);
            this.pendingLocalIce[viewerId] = [];

            try {
                entry.sender = pc.addTrack(track, stream);
                this.applySenderTuning();
            } catch (e) {
                this.disposePeer(entry);
                this.peers.delete(viewerId);
                return null;
            }

            pc.onicecandidate = (event) => {
                const cand = serializeCandidate(event.candidate);
                if (cand) {
                    if (!this.pendingLocalIce[viewerId]) {
                        this.pendingLocalIce[viewerId] = [];
                    }
                    this.pendingLocalIce[viewerId].push(cand);
                    this.scheduleImmediateSync(40);
                }
            };

            const onState = () => {
                this.emitStatus();
            };
            pc.onconnectionstatechange = onState;
            pc.oniceconnectionstatechange = onState;

            try {
                await pc.setRemoteDescription({ type: 'offer', sdp: offerSdp });
                const answer = await pc.createAnswer();
                await pc.setLocalDescription(answer);
                await waitForInitialIce(pc, 260);

                if (pc.localDescription && pc.localDescription.sdp) {
                    this.pendingAnswers[viewerId] = {
                        offer_id: offerId,
                        type: 'answer',
                        sdp: pc.localDescription.sdp
                    };
                    this.resyncRequested = true;
                }
                return entry;
            } catch (e) {
                this.disposePeer(entry);
                this.peers.delete(viewerId);
                return null;
            }
        }

        scheduleNextFrameUpload(explicitDelayMs) {
            if (!this.running) return;
            if (this.frameTimer) clearTimeout(this.frameTimer);

            let delayMs = explicitDelayMs;
            if (typeof delayMs !== 'number') {
                const needsFastFallback = this.watchActive && !this.hasConnectedWebRtcPeer();
                if (needsFastFallback) {
                    delayMs = this.zoomActive ? this.zoomFallbackIntervalMs : this.fallbackIntervalMs;
                } else {
                    delayMs = this.idleHeartbeatMs + Math.floor(Math.random() * 2500);
                }
            }

            this.frameTimer = setTimeout(() => {
                this.uploadCameraFrame();
            }, delayMs);
        }

        uploadCameraFrame() {
            if (!this.running) return;
            if (!this.snapshotUrl || !this.isReadyToStream() || this.frameInFlight) {
                this.scheduleNextFrameUpload();
                return;
            }

            const { video, canvas } = this.getCaptureElements();
            if (!video || !canvas || !video.videoWidth || !video.videoHeight) {
                this.scheduleNextFrameUpload(350);
                return;
            }

            const ctx = canvas.getContext('2d');
            if (!ctx) {
                this.scheduleNextFrameUpload();
                return;
            }

            const isLiveFrame = this.watchActive && !this.hasConnectedWebRtcPeer();
            const quality = isLiveFrame ? (this.zoomActive ? 0.45 : 0.36) : 0.48;
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

            const finishUpload = (resData) => {
                this.frameInFlight = false;
                if (resData && typeof resData.watch_active === 'boolean') {
                    const turnedOn = resData.watch_active && !this.watchActive;
                    this.watchActive = resData.watch_active;
                    this.zoomActive = Boolean(resData.zoom_active);
                    this.watchersCount = Number(resData.watchers_count || 0);
                    if (turnedOn) {
                        this.scheduleImmediateSync(10);
                    }
                    this.emitStatus();
                }
                this.scheduleNextFrameUpload();
            };

            this.frameInFlight = true;

            const sendJsonFallback = () => {
                try {
                    const dataUrl = canvas.toDataURL('image/jpeg', quality);
                    fetch(this.snapshotUrl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            camera_status: 'active',
                            is_live_frame: isLiveFrame ? 1 : 0,
                            image_data: dataUrl
                        })
                    })
                        .then((r) => (r.ok ? r.json() : null))
                        .then(finishUpload)
                        .catch(() => finishUpload(null));
                } catch (e) {
                    finishUpload(null);
                }
            };

            encodeCanvasFrame(canvas, quality, (blob, filename) => {
                if (!blob) {
                    sendJsonFallback();
                    return;
                }
                const formData = new FormData();
                formData.append('camera_status', 'active');
                formData.append('is_live_frame', isLiveFrame ? '1' : '0');
                formData.append('snapshot', blob, filename || 'cam.jpg');

                fetch(this.snapshotUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'X-CSRF-TOKEN': this.csrfToken,
                        'Accept': 'application/json'
                    },
                    body: formData
                })
                    .then((r) => (r.ok ? r.json() : null))
                    .then(finishUpload)
                    .catch(() => finishUpload(null));
            });
        }
    }

    /**
     * Sisi Pengawas: WebRTC Zero-Buffer Video Receiver + Stream ETag/createImageBitmap Cepat Tanpa Delay.
     */
    class CbtLiveVideoProctor {
        constructor(options) {
            this.syncUrl = options.syncUrl || '/cbt/webrtc/proctor-sync';
            this.csrfToken = options.csrfToken || '';
            this.viewerId = makeRandomId('view');
            this.iceServers = Array.isArray(options.iceServers) ? options.iceServers : [{ urls: 'stun:stun.l.google.com:19302' }];
            this.maxStreams = Math.max(1, Number(options.maxStreams) || 12);
            this.fallbackIntervalMs = Math.max(150, Number(options.fallbackIntervalMs) || 260);
            this.zoomIntervalMs = Math.max(100, Number(options.zoomIntervalMs) || 150);
            this.getVisibleSessions = typeof options.getVisibleSessions === 'function' ? options.getVisibleSessions : () => [];
            this.getZoomSessionId = typeof options.getZoomSessionId === 'function' ? options.getZoomSessionId : () => null;
            this.onStreamUpdate = typeof options.onStreamUpdate === 'function' ? options.onStreamUpdate : () => {};

            this.peers = new Map();
            this.sessionMeta = new Map();
            this.canvasStates = new Map();
            this.running = false;
            this.syncTimer = null;
            this.canvasTimer = null;
            this.syncInFlight = false;
            this.resyncRequested = false;
            this.pendingStopIds = new Set();

            this._boundUnload = () => this.notifyUnload();
        }

        start() {
            if (this.running) return;
            this.running = true;
            global.addEventListener('beforeunload', this._boundUnload);
            this.syncNow();
            this.startCanvasLoop();
        }

        stop() {
            this.running = false;
            this.resyncRequested = false;
            global.removeEventListener('beforeunload', this._boundUnload);
            if (this.syncTimer) {
                clearTimeout(this.syncTimer);
                this.syncTimer = null;
            }
            if (this.canvasTimer) {
                clearTimeout(this.canvasTimer);
                this.canvasTimer = null;
            }
            this.notifyUnload();
            for (const peer of this.peers.values()) {
                this.disposePeer(peer);
            }
            this.peers.clear();
            this.canvasStates.clear();
        }

        notifyUnload() {
            const ids = Array.from(this.peers.keys());
            if (ids.length === 0 || !this.syncUrl) return;
            try {
                if (navigator.sendBeacon) {
                    const blob = new Blob([JSON.stringify({
                        _token: this.csrfToken,
                        viewer_id: this.viewerId,
                        watch_session_ids: [],
                        stop_session_ids: ids
                    })], { type: 'application/json' });
                    navigator.sendBeacon(this.syncUrl, blob);
                }
            } catch (e) {}
        }

        setIceServers(servers) {
            if (Array.isArray(servers) && servers.length > 0) {
                this.iceServers = servers;
            }
        }

        disposePeer(peer) {
            if (!peer) return;
            try {
                if (peer.pc) {
                    peer.pc.onicecandidate = null;
                    peer.pc.ontrack = null;
                    peer.pc.onconnectionstatechange = null;
                    peer.pc.oniceconnectionstatechange = null;
                    peer.pc.close();
                }
            } catch (e) {}
            peer.stream = null;
        }

        getWatchedOnlineSessions() {
            const all = this.getVisibleSessions() || [];
            const zoomId = this.getZoomSessionId();
            const map = new Map();
            const online = [];

            for (const item of all) {
                const sid = Number(item && item.sessionId);
                if (!sid || !item.isOnline) continue;
                this.sessionMeta.set(sid, item);
                if (!map.has(sid)) {
                    map.set(sid, item);
                    online.push(item);
                }
            }

            if (zoomId && map.has(Number(zoomId))) {
                const zoomed = map.get(Number(zoomId));
                online.sort((a, b) => (Number(a.sessionId) === Number(zoomed.sessionId) ? -1 : (Number(b.sessionId) === Number(zoomed.sessionId) ? 1 : 0)));
            }

            return online.slice(0, this.maxStreams);
        }

        refreshViewports(rootEl = document) {
            const zoomId = Number(this.getZoomSessionId() || 0);
            const containers = rootEl.querySelectorAll('[data-live-viewport][data-session-id]');

            containers.forEach((box) => {
                const sid = Number(box.getAttribute('data-session-id'));
                const isOnline = box.getAttribute('data-is-online') === '1';
                const videoEl = box.querySelector('[data-live-video]');
                const canvasEl = box.querySelector('[data-live-canvas]');
                const posterEl = box.querySelector('[data-live-poster]');
                const badgeEl = box.querySelector('[data-live-badge]');
                const peer = this.peers.get(sid);

                const hasLiveWebRtc = Boolean(
                    isOnline
                    && peer
                    && peer.stream
                    && peer.stream.getVideoTracks().some((t) => t.readyState === 'live')
                );

                if (videoEl) {
                    if (hasLiveWebRtc) {
                        videoEl.muted = true;
                        videoEl.playsInline = true;
                        videoEl.autoplay = true;
                        if (videoEl.srcObject !== peer.stream) {
                            videoEl.srcObject = peer.stream;
                            videoEl.play().catch(() => {});
                        }
                        videoEl.classList.remove('hidden');
                        if (canvasEl) canvasEl.classList.add('hidden');
                        if (posterEl) posterEl.classList.add('hidden');
                    } else {
                        if (videoEl.srcObject) {
                            videoEl.srcObject = null;
                        }
                        videoEl.classList.add('hidden');
                        const cState = this.canvasStates.get(sid);
                        const hasCanvasDrawn = Boolean(isOnline && cState && cState.hasDrawn);
                        if (canvasEl && hasCanvasDrawn) {
                            canvasEl.classList.remove('hidden');
                            if (posterEl) posterEl.classList.add('hidden');
                        } else {
                            if (canvasEl) canvasEl.classList.add('hidden');
                            if (posterEl) posterEl.classList.remove('hidden');
                        }
                    }
                }

                if (badgeEl && isOnline) {
                    if (hasLiveWebRtc) {
                        badgeEl.textContent = 'LIVE VIDEO (P2P)';
                        badgeEl.setAttribute('data-stream-mode', 'webrtc');
                    } else {
                        badgeEl.textContent = 'LIVE STREAM';
                        badgeEl.setAttribute('data-stream-mode', 'stream');
                    }
                }
            });

            const zoomVideoEl = rootEl.querySelector('[data-zoom-live-video]');
            const zoomCanvasEl = rootEl.querySelector('[data-zoom-live-canvas]');
            const zoomImgEl = rootEl.querySelector('[data-zoom-live-poster]');
            const zoomBadgeEl = rootEl.querySelector('[data-zoom-live-badge]');

            if (zoomId > 0 && zoomVideoEl) {
                const peer = this.peers.get(zoomId);
                const meta = this.sessionMeta.get(zoomId);
                const isOnline = Boolean(meta && meta.isOnline);
                const hasLiveWebRtc = Boolean(
                    isOnline
                    && peer
                    && peer.stream
                    && peer.stream.getVideoTracks().some((t) => t.readyState === 'live')
                );

                if (hasLiveWebRtc) {
                    zoomVideoEl.muted = true;
                    zoomVideoEl.playsInline = true;
                    zoomVideoEl.autoplay = true;
                    if (zoomVideoEl.srcObject !== peer.stream) {
                        zoomVideoEl.srcObject = peer.stream;
                        zoomVideoEl.play().catch(() => {});
                    }
                    zoomVideoEl.classList.remove('hidden');
                    if (zoomCanvasEl) zoomCanvasEl.classList.add('hidden');
                    if (zoomImgEl) zoomImgEl.classList.add('hidden');
                    if (zoomBadgeEl) zoomBadgeEl.textContent = 'LIVE VIDEO P2P • REAL-TIME';
                } else {
                    if (zoomVideoEl.srcObject) zoomVideoEl.srcObject = null;
                    zoomVideoEl.classList.add('hidden');
                    const cState = this.canvasStates.get(zoomId);
                    if (zoomCanvasEl && isOnline && cState && cState.hasDrawn) {
                        zoomCanvasEl.classList.remove('hidden');
                        if (zoomImgEl) zoomImgEl.classList.add('hidden');
                        if (zoomBadgeEl) zoomBadgeEl.textContent = 'LIVE STREAM ZOOM';
                    } else {
                        if (zoomCanvasEl) zoomCanvasEl.classList.add('hidden');
                        if (zoomImgEl && meta && meta.cameraFeedUrl) zoomImgEl.classList.remove('hidden');
                        if (zoomBadgeEl) zoomBadgeEl.textContent = isOnline ? 'MENYAMBUNGKAN VIDEO...' : 'SNAPSHOT TERAKHIR';
                    }
                }
            }
        }

        async createOfferPeer(sessionId) {
            if (typeof global.RTCPeerConnection !== 'function') {
                return null;
            }
            const pc = new global.RTCPeerConnection({ iceServers: this.iceServers });
            const offerId = makeRandomId('off');
            const peer = {
                sessionId,
                offerId,
                pc,
                stream: null,
                studentBootId: null,
                remoteDescriptionSet: false,
                offerQueued: false,
                offerSent: false,
                offerSdp: null,
                localIceQueue: [],
                appliedRemoteIce: new Set(),
                createdAt: Date.now()
            };
            this.peers.set(sessionId, peer);

            try {
                pc.addTransceiver('video', { direction: 'recvonly' });
            } catch (e) {}

            pc.ontrack = (event) => {
                try {
                    if (event.receiver) {
                        if ('playoutDelayHint' in event.receiver) {
                            event.receiver.playoutDelayHint = 0;
                        }
                        if ('jitterBufferTarget' in event.receiver) {
                            event.receiver.jitterBufferTarget = 0;
                        }
                    }
                } catch (e) {}

                if (event.streams && event.streams[0]) {
                    peer.stream = event.streams[0];
                } else if (event.track) {
                    peer.stream = new MediaStream([event.track]);
                }
                this.refreshViewports(document);
                this.onStreamUpdate(sessionId, peer);
            };

            pc.onicecandidate = (event) => {
                const cand = serializeCandidate(event.candidate);
                if (cand) {
                    peer.localIceQueue.push(cand);
                    if (this.syncInFlight) {
                        this.resyncRequested = true;
                    }
                }
            };

            const onState = () => {
                this.refreshViewports(document);
            };
            pc.onconnectionstatechange = onState;
            pc.oniceconnectionstatechange = onState;

            try {
                const offer = await pc.createOffer();
                await pc.setLocalDescription(offer);
                await waitForInitialIce(pc, 260);
                if (pc.localDescription && pc.localDescription.sdp) {
                    peer.offerSdp = pc.localDescription.sdp;
                    peer.offerQueued = true;
                }
            } catch (e) {
                this.disposePeer(peer);
                this.peers.delete(sessionId);
                return null;
            }

            return peer;
        }

        scheduleNextSync() {
            if (!this.running) return;
            if (this.syncTimer) clearTimeout(this.syncTimer);

            let hasPending = false;
            for (const peer of this.peers.values()) {
                if (!isPeerConnected(peer.pc) && (Date.now() - peer.createdAt) < 12000) {
                    hasPending = true;
                    break;
                }
            }
            const delay = hasPending ? 600 : 3000;
            this.syncTimer = setTimeout(() => this.syncNow(), delay);
        }

        async syncNow() {
            if (!this.running || !this.syncUrl) return;
            if (this.syncInFlight) {
                this.resyncRequested = true;
                return;
            }
            this.syncInFlight = true;
            this.resyncRequested = false;

            try {
                const watched = this.getWatchedOnlineSessions();
                const watchedIds = watched.map((s) => Number(s.sessionId));
                const watchedSet = new Set(watchedIds);
                const zoomId = Number(this.getZoomSessionId() || 0);

                for (const [sid, peer] of this.peers.entries()) {
                    if (!watchedSet.has(sid)) {
                        this.disposePeer(peer);
                        this.peers.delete(sid);
                        this.pendingStopIds.add(sid);
                    }
                }

                const createJobs = [];
                const now = Date.now();
                for (const sid of watchedIds) {
                    const existing = this.peers.get(sid);
                    const needsRetry = existing && existing.pc && (existing.pc.connectionState === 'failed' || existing.pc.connectionState === 'closed') && (now - existing.createdAt) > 10000;
                    if (!existing || needsRetry) {
                        if (existing) {
                            this.disposePeer(existing);
                            this.peers.delete(sid);
                        }
                        createJobs.push(this.createOfferPeer(sid));
                    }
                }
                if (createJobs.length > 0) {
                    await Promise.all(createJobs);
                }

                const offersPayload = {};
                const icePayload = {};
                for (const sid of watchedIds) {
                    const peer = this.peers.get(sid);
                    if (!peer) continue;
                    if (peer.offerQueued && !peer.offerSent && peer.offerSdp) {
                        offersPayload[sid] = {
                            offer_id: peer.offerId,
                            type: 'offer',
                            sdp: peer.offerSdp
                        };
                    }
                    if (peer.localIceQueue.length > 0) {
                        icePayload[sid] = [...peer.localIceQueue];
                    }
                }

                const stopIds = Array.from(this.pendingStopIds);

                if (watchedIds.length === 0 && stopIds.length === 0) {
                    this.refreshViewports(document);
                    return;
                }

                const res = await fetch(this.syncUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        viewer_id: this.viewerId,
                        watch_session_ids: watchedIds,
                        stop_session_ids: stopIds,
                        zoom_session_id: zoomId,
                        offers: offersPayload,
                        ice_candidates: icePayload
                    })
                });

                if (res.ok) {
                    for (const sid of stopIds) {
                        this.pendingStopIds.delete(sid);
                    }
                    for (const [sidStr, sentOffer] of Object.entries(offersPayload)) {
                        const peer = this.peers.get(Number(sidStr));
                        if (peer && peer.offerId === sentOffer.offer_id) {
                            peer.offerSent = true;
                            peer.offerQueued = false;
                        }
                    }
                    for (const [sidStr, sentIce] of Object.entries(icePayload)) {
                        const peer = this.peers.get(Number(sidStr));
                        if (peer) {
                            peer.localIceQueue.splice(0, sentIce.length);
                        }
                    }

                    const data = await res.json();
                    const sessionsMap = data.sessions || {};

                    for (const sid of watchedIds) {
                        const serverInfo = sessionsMap[sid] || sessionsMap[String(sid)];
                        const peer = this.peers.get(sid);
                        if (!serverInfo || !peer) continue;

                        if (serverInfo.frame_ts) {
                            const cState = this.canvasStates.get(sid) || { hasDrawn: false, etag: null, loading: false, lastFetchAt: 0 };
                            cState.serverFrameTs = Number(serverInfo.frame_ts);
                            this.canvasStates.set(sid, cState);
                        }

                        if (serverInfo.student_boot_id) {
                            if (peer.studentBootId && peer.studentBootId !== serverInfo.student_boot_id) {
                                this.disposePeer(peer);
                                this.peers.delete(sid);
                                this.resyncRequested = true;
                                continue;
                            }
                            peer.studentBootId = serverInfo.student_boot_id;
                        }

                        const answer = serverInfo.answer;
                        if (answer && answer.sdp && answer.offer_id === peer.offerId && !peer.remoteDescriptionSet && peer.pc) {
                            try {
                                await peer.pc.setRemoteDescription({ type: 'answer', sdp: answer.sdp });
                                peer.remoteDescriptionSet = true;
                            } catch (e) {}
                        }

                        if (peer.remoteDescriptionSet && peer.pc && Array.isArray(serverInfo.ice_candidates)) {
                            for (const cand of serverInfo.ice_candidates) {
                                if (!cand || !cand.candidate) continue;
                                const key = String(cand.candidate);
                                if (peer.appliedRemoteIce.has(key)) continue;
                                peer.appliedRemoteIce.add(key);
                                try {
                                    await peer.pc.addIceCandidate(cand);
                                } catch (e) {}
                            }
                        }
                    }

                    this.refreshViewports(document);
                }
            } catch (e) {
            } finally {
                this.syncInFlight = false;
                if (this.resyncRequested) {
                    this.resyncRequested = false;
                    setTimeout(() => this.syncNow(), 15);
                } else {
                    this.scheduleNextSync();
                }
            }
        }

        startCanvasLoop() {
            const tick = () => {
                if (!this.running) return;
                if (!document.hidden) {
                    this.drawFallbackFrames();
                }
                const zoomId = Number(this.getZoomSessionId() || 0);
                const interval = zoomId > 0 ? this.zoomIntervalMs : this.fallbackIntervalMs;
                this.canvasTimer = setTimeout(tick, interval);
            };
            this.canvasTimer = setTimeout(tick, 180);
        }

        paintDrawable(sid, drawable, w, h, zoomId) {
            let paintedAny = false;
            const cardCanvas = document.querySelector(`[data-live-canvas="${sid}"]`);
            if (cardCanvas) {
                const ctx = cardCanvas.getContext('2d');
                if (ctx) {
                    if (cardCanvas.width !== w || cardCanvas.height !== h) {
                        cardCanvas.width = w;
                        cardCanvas.height = h;
                    }
                    ctx.drawImage(drawable, 0, 0, cardCanvas.width, cardCanvas.height);
                    paintedAny = true;
                }
            }

            if (sid === zoomId) {
                const zoomCanvas = document.querySelector('[data-zoom-live-canvas]');
                if (zoomCanvas) {
                    const zctx = zoomCanvas.getContext('2d');
                    if (zctx) {
                        if (zoomCanvas.width !== w || zoomCanvas.height !== h) {
                            zoomCanvas.width = w;
                            zoomCanvas.height = h;
                        }
                        zctx.drawImage(drawable, 0, 0, zoomCanvas.width, zoomCanvas.height);
                        paintedAny = true;
                    }
                }
            }
            return paintedAny;
        }

        drawFallbackFrames() {
            const watched = this.getWatchedOnlineSessions();
            const zoomId = Number(this.getZoomSessionId() || 0);

            for (const item of watched) {
                const sid = Number(item.sessionId);
                if (!item.cameraFeedUrl) continue;

                const peer = this.peers.get(sid);
                if (peer && isPeerConnected(peer.pc) && peer.stream && peer.stream.getVideoTracks().some((t) => t.readyState === 'live')) {
                    continue;
                }

                let cState = this.canvasStates.get(sid);
                if (!cState) {
                    cState = { hasDrawn: false, etag: null, loading: false, lastFetchAt: 0 };
                    this.canvasStates.set(sid, cState);
                }
                if (cState.loading) continue;

                const now = Date.now();
                const minGap = sid === zoomId ? this.zoomIntervalMs : this.fallbackIntervalMs;
                if (now - (cState.lastFetchAt || 0) < minGap - 40) {
                    continue;
                }

                cState.loading = true;
                cState.lastFetchAt = now;

                const baseUrl = String(item.cameraFeedUrl).split('?')[0];
                const fetchUrl = baseUrl + '?t=' + now + '&ts=' + (cState.serverFrameTs || 0);
                const reqHeaders = { 'Accept': 'image/*' };
                if (cState.etag) {
                    reqHeaders['If-None-Match'] = cState.etag;
                }

                fetch(fetchUrl, {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: reqHeaders,
                    cache: 'no-store'
                })
                    .then(async (res) => {
                        if (res.status === 304) {
                            return null;
                        }
                        if (!res.ok) {
                            return null;
                        }
                        const etag = res.headers.get('ETag');
                        if (etag) {
                            cState.etag = etag;
                        }
                        const blob = await res.blob();
                        if (!blob || blob.size < 80) {
                            return null;
                        }

                        if (typeof global.createImageBitmap === 'function') {
                            const bitmap = await global.createImageBitmap(blob);
                            try {
                                const painted = this.paintDrawable(sid, bitmap, bitmap.width, bitmap.height, Number(this.getZoomSessionId() || 0));
                                if (painted) {
                                    cState.hasDrawn = true;
                                    this.refreshViewports(document);
                                }
                            } finally {
                                if (typeof bitmap.close === 'function') {
                                    bitmap.close();
                                }
                            }
                        } else {
                            await new Promise((resolve) => {
                                const objUrl = URL.createObjectURL(blob);
                                const img = new Image();
                                img.onload = () => {
                                    try {
                                        if (img.naturalWidth && img.naturalHeight) {
                                            const painted = this.paintDrawable(sid, img, img.naturalWidth, img.naturalHeight, Number(this.getZoomSessionId() || 0));
                                            if (painted) {
                                                cState.hasDrawn = true;
                                                this.refreshViewports(document);
                                            }
                                        }
                                    } finally {
                                        URL.revokeObjectURL(objUrl);
                                        resolve();
                                    }
                                };
                                img.onerror = () => {
                                    URL.revokeObjectURL(objUrl);
                                    resolve();
                                };
                                img.src = objUrl;
                            });
                        }
                        return true;
                    })
                    .catch(() => {})
                    .finally(() => {
                        cState.loading = false;
                    });
            }
        }
    }

    global.CbtLiveVideoStudent = CbtLiveVideoStudent;
    global.CbtLiveVideoProctor = CbtLiveVideoProctor;
})(window);
