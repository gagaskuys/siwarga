<section class="section" id="section-cctv">
    <div class="head">
        <div>
            <div class="kicker">Pemantauan keamanan</div>
            <h1>Live Streaming CCTV</h1>
            <p>Akses penuh kamera aktif yang sudah dikonfigurasi oleh administrator.</p>
        </div>
        <button class="btn light" type="button" data-jump="riwayat">Riwayat</button>
        <span class="pill">
            <i class="dot"></i>
            {{ $cameras->count() }} kamera aktif
        </span>
    </div>
    <div class="panel">
        <div class="camera-grid">
            @forelse($cameras as $camera)
            <article class="camera">
                <div class="preview">
                    @if($camera->url_aliran)
                    @include('komponen.penampil-kamera', ['camera' => $camera])
                    @else
                    <div class="cam-empty">
                        <svg viewBox="0 0 24 24" fill="none">
                            <path
                                d="M3 8a2 2 0 0 1 2-2h2l1.5-2h7L17 6h2a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8Z"
                                stroke="currentColor"
                                stroke-width="1.5"
                            />
                            <circle
                                cx="12"
                                cy="13"
                                r="3.5"
                                stroke="currentColor"
                                stroke-width="1.5"
                            />
                        </svg>
                        <span>URL live stream belum dipasang</span>
                    </div>
                    @endif
                    <div class="live {{ $camera->aktif ? '' : 'off' }}">
                        <i></i>
                        {{ $camera->aktif && $camera->url_aliran ? 'LIVE' : 'OFFLINE' }}
                    </div>
                </div>
                <form method="POST" action="{{ route('rw.cameras.recording.toggle', $camera) }}" style="padding:10px 0" data-recording-form>@csrf<input type="hidden" name="active_section" value="cctv"><button class="btn {{ $camera->status_perekam === 'recording' ? 'danger' : '' }}" data-recording-button type="submit" {{ !$camera->aktif || !$camera->url_aliran ? 'disabled' : '' }}>{{ $camera->status_perekam === 'recording' ? '■ Berhenti rekam' : '● Rekam' }}</button></form>
                <small class="camera-recording-status" data-status-url="{{ route('cameras.recordings.status', $camera) }}" data-started-at="{{ $camera->perekaman_dimulai_pada?->timestamp ?? '' }}" style="display:block;color:#77857a">
                    Status rekaman:
                    <span data-recording-label>
                        @if($camera->status_perekam === 'recording')
                            aktif
                        @elseif($camera->status_perekam === 'error')
                            {{ $camera->kesalahan_perekam }}
                        @else
                            berhenti
                        @endif
                    </span>
                    <span data-recording-duration-wrap @if($camera->status_perekam !== 'recording') hidden @endif>· Durasi <time class="camera-recording-duration">00:00</time></span>
                </small>
                <div class="cam-foot">
                    <b>{{ $camera->nama }}</b>
                    <small>{{ $camera->lokasi }} · akses RW penuh</small>
                </div>
            </article>
            @empty
            <div class="empty" style="grid-column: 1/-1">
                Belum ada kamera aktif. Hubungi administrator untuk menambahkan CCTV.
            </div>
            @endforelse
        </div>
    </div>
</section>
