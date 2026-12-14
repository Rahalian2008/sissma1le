<?php

$defaultIceServers = [
    ['urls' => ['stun:stun.l.google.com:19302', 'stun:stun1.l.google.com:19302']],
    ['urls' => ['stun:stun2.l.google.com:19302', 'stun:stun3.l.google.com:19302']],
];

$rawIceEnv = env('CBT_WEBRTC_ICE_SERVERS');
$parsedIceServers = is_string($rawIceEnv) && trim($rawIceEnv) !== ''
    ? json_decode($rawIceEnv, true)
    : null;

return [
    'webrtc' => [
        'ice_servers' => is_array($parsedIceServers) && $parsedIceServers !== []
            ? $parsedIceServers
            : $defaultIceServers,
        'max_concurrent_streams' => max(1, (int) env('CBT_WEBRTC_MAX_STREAMS', 12)),
        'watch_ttl_seconds' => 20,
        'signal_ttl_seconds' => 45,
        'max_video_bitrate_bps' => max(64_000, (int) env('CBT_WEBRTC_MAX_BITRATE', 180_000)),
    ],
    'live_stream' => [
        'fallback_interval_ms' => max(400, (int) env('CBT_LIVE_FALLBACK_INTERVAL_MS', 750)),
        'zoom_fallback_interval_ms' => max(350, (int) env('CBT_LIVE_ZOOM_INTERVAL_MS', 550)),
        'idle_heartbeat_ms' => max(5000, (int) env('CBT_CAMERA_IDLE_HEARTBEAT_MS', 12000)),
        'db_touch_interval_seconds' => 8,
    ],
];
