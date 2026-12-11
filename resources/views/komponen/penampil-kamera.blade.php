@php
    $cameraStream = trim((string) $camera->alamatAliranPeramban());
    $cameraPath = strtolower((string) parse_url($cameraStream, PHP_URL_PATH));
    $isRtsp = str_starts_with(strtolower($cameraStream), 'rtsp://');
    $isHls = str_ends_with($cameraPath, '.m3u8');
    $isMjpeg = preg_match('~/(video|videofeed|mjpeg|videostream\.cgi)$~i', $cameraPath) === 1;
    $isImage = preg_match('/\.(jpe?g|png|gif|webp|mjpg|mjpeg)$/i', $cameraPath) === 1;
    $isVideoFile = preg_match('/\.(mp4|webm|ogv)$/i', $cameraPath) === 1;
@endphp

@if($isRtsp)
<div class="cam-empty" role="status">
    <span>Stream RTSP tidak bisa diputar langsung di browser.</span>
    <small>Gunakan URL HLS (.m3u8) atau embed dari server streaming.</small>
</div>
@elseif($isHls)
<video class="camera-hls-player" data-stream-url="{{ $cameraStream }}" controls muted autoplay playsinline style="width:100%;height:100%;object-fit:cover;background:#000"></video>
<div class="camera-stream-error" hidden role="status" style="position:absolute;inset:auto 8px 8px;padding:8px;border-radius:6px;background:#182b22e8;color:white;font-size:11px">
    Stream tidak dapat dimuat. Periksa URL HLS, akses kamera, dan izin CORS pada server stream.
</div>
@elseif($isMjpeg)
<img src="{{ $cameraStream }}" alt="Live CCTV {{ $camera->nama }}" loading="lazy" style="width:100%;height:100%;object-fit:cover" onerror="this.hidden=true;this.nextElementSibling.hidden=false" />
<div class="cam-empty" hidden role="status">
    <span>Stream IP Webcam tidak dapat dijangkau.</span>
    <small>Pastikan server di HP aktif dan HP serta perangkat ini terhubung ke jaringan yang sama.</small>
</div>
@elseif($isImage)
<img src="{{ $cameraStream }}" alt="Stream {{ $camera->nama }}" loading="lazy" style="width:100%;height:100%;object-fit:cover" onerror="this.hidden=true;this.nextElementSibling.hidden=false" />
<div class="cam-empty" hidden role="status">Snapshot kamera tidak dapat dijangkau. Periksa URL dan koneksi kamera.</div>
@elseif($isVideoFile)
<video src="{{ $cameraStream }}" controls muted autoplay playsinline style="width:100%;height:100%;object-fit:cover;background:#000"></video>
@else
<iframe src="{{ route('cameras.stream', $camera) }}" title="{{ $camera->nama }}" loading="lazy" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen referrerpolicy="no-referrer" style="width:100%;height:100%;border:0"></iframe>
@endif

@unless($isRtsp)
<button type="button" onclick="zoomCamera(this)" aria-label="Perbesar CCTV {{ $camera->nama }}" style="position:absolute;right:8px;top:8px;z-index:2;border:0;border-radius:6px;padding:6px 9px;background:#14261dcc;color:#fff;cursor:pointer">⤢ Perbesar</button>
@endunless

@once
<script>
    window.zoomCamera = (button) => {
        const preview = button.closest('.preview, .camera-preview');
        const media = preview?.querySelector('video, img, iframe');
        if (!media) return;
        if (media.tagName !== 'IFRAME') media.style.objectFit = 'contain';
        const fullscreen = media.requestFullscreen?.();
        if (fullscreen?.catch) fullscreen.catch(() => {});
    };
    document.addEventListener('fullscreenchange', () => {
        document.querySelectorAll('.preview video, .preview img, .camera-preview video, .camera-preview img').forEach((media) => {
            if (media !== document.fullscreenElement) media.style.objectFit = 'cover';
        });
    });
</script>
@endonce

@if($isHls)
@once
<script src="https://cdn.jsdelivr.net/npm/hls.js@1"></script>
<script>
    (() => {
        const initializeCameraPlayers = () => {
            document.querySelectorAll('.camera-hls-player:not([data-player-ready])').forEach((video) => {
                video.dataset.playerReady = 'true';
                const errorMessage = video.parentElement.querySelector('.camera-stream-error');
                const showError = () => {
                    video.hidden = true;
                    if (errorMessage) errorMessage.hidden = false;
                };
                const playWhenReady = () => video.play().catch(() => {});

                if (window.Hls && Hls.isSupported()) {
                    const hls = new Hls();
                    hls.on(Hls.Events.ERROR, (_event, data) => {
                        if (data.fatal) {
                            hls.destroy();
                            showError();
                        }
                    });
                    hls.on(Hls.Events.MANIFEST_PARSED, playWhenReady);
                    hls.loadSource(video.dataset.streamUrl);
                    hls.attachMedia(video);
                } else if (video.canPlayType('application/vnd.apple.mpegurl')) {
                    video.src = video.dataset.streamUrl;
                    video.addEventListener('loadedmetadata', playWhenReady, { once: true });
                    video.addEventListener('error', showError, { once: true });
                } else {
                    showError();
                }
            });
        };

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initializeCameraPlayers, { once: true });
        } else {
            initializeCameraPlayers();
        }
    })();
</script>
@endonce
@endif
