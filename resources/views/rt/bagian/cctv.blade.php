<section class="section" id="section-cctv">
                    <div class="head">
                        <div>
                            <div class="kicker">Pemantauan keamanan</div>
                            <h1>Live Streaming CCTV</h1>
                            <p>Akses penuh kamera aktif yang dikonfigurasi administrator.</p>
                        </div>
                        <span class="pill">{{ $cameras->count() }} kamera</span>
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
                                            <circle cx="12" cy="13" r="3.5" stroke="currentColor" stroke-width="1.5" /></svg>
                <span>URL stream belum dipasang</span>
                                    </div>
                                    @endif
                                    <div class="live {{ $camera->aktif ? '' : 'off' }}"><i></i>{{ $camera->aktif && $camera->url_aliran ? 'LIVE' : 'OFFLINE' }}</div>
                                </div>
                                @include('komponen.riwayat-kamera', ['camera' => $camera])
                                <div class="cam-foot"><b>{{ $camera->nama }}</b><small>{{ $camera->lokasi }} · akses RT penuh</small></div>
                            </article>
                            @empty
                            <div class="empty" style="grid-column: 1/-1">Belum ada kamera aktif. Hubungi admin untuk konfigurasi CCTV.</div>
                            @endforelse
                        </div>
                    </div>
                </section>
