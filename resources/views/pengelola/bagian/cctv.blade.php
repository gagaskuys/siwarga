<section id="section-cctv" class="section">
                        <div class="page-head">
                            <div>
                                <div class="kicker">Keamanan lingkungan</div>
                                <h1>CCTV &amp; Pemantauan</h1>
                                <p>Atur sumber streaming kamera dan tentukan peran yang dapat mengakses.</p>
                            </div>
                            <div class="actions"><button class="btn light" type="button" data-jump="riwayat">Riwayat</button><button class="btn" onclick="openCamera()">＋ Tambah kamera</button></div>
                        </div>
                        <div class="panel">
                            <div class="panel-head">
                                <div>
                                    <h2>Live monitoring</h2>
                                    <p>{{ $cameras->where('aktif', true)->count() }} kamera aktif · klik ubah untuk mengatur stream dan akses</p>
                                </div>
                                <span class="badge"><i></i> Pemantauan</span>
                            </div>
                            @if($cameras->isEmpty())
                            <div class="empty">Belum ada kamera. Tambahkan URL stream untuk mulai menyiapkan pemantauan CCTV.</div>
                            @else
                            <div class="camera-grid">
                                @foreach($cameras as $camera)
                                <article class="camera-card">
                                    <div class="camera-preview">
                                        @if($camera->aktif && $camera->url_aliran)
                                        @include('komponen.penampil-kamera', ['camera' => $camera])
                                        @else
                                        <div class="camera-placeholder">
                                            <svg viewBox="0 0 24 24" fill="none">
                                                <path
                                                    d="M3 8a2 2 0 0 1 2-2h2l1.5-2h7L17 6h2a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8Z"
                                                    stroke="currentColor"
                                                    stroke-width="1.5"
                                                />
                                                <circle cx="12" cy="13" r="3.5" stroke="currentColor" stroke-width="1.5" /></svg
                                            ><span>{{ $camera->url_aliran ? 'Kamera dinonaktifkan' : 'URL stream belum diatur' }}</span>
                                        </div>
                                        @endif
                                        <div class="live {{ $camera->aktif ? '' : 'off' }}"><i></i>{{ $camera->aktif ? 'LIVE' : 'OFFLINE' }}</div>
                                    </div>
                                    <div class="camera-meta">
                                        <div><b>{{ $camera->nama }}</b><small>{{ $camera->lokasi }} · Akses: {{ $camera->peran_akses === 'all' ? 'Semua peran' : strtoupper($camera->peran_akses) }}</small></div>
                                        <div class="camera-actions">
                                            <form method="POST" action="{{ route('admin.cameras.recording.toggle', $camera) }}" data-recording-form>@csrf<input type="hidden" name="active_section" value="cctv"><button class="btn {{ $camera->status_perekam === 'recording' ? 'danger' : '' }} small" data-recording-button type="submit" {{ !$camera->aktif || !$camera->url_aliran ? 'disabled' : '' }}>{{ $camera->status_perekam === 'recording' ? '■ Berhenti rekam' : '● Rekam' }}</button></form>
                                            <button type="button" class="btn secondary small" onclick="editCamera(this)" data-camera="{{ json_encode($camera, JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_TAG|JSON_HEX_AMP) }}">
                                                Edit kamera
                                            </button>
                                            <form method="POST" action="{{ route('admin.cameras.destroy', $camera) }}" onsubmit="return confirm('Hapus kamera ini?');">
                                                @csrf @method('DELETE')<button class="btn danger small" type="submit">Hapus kamera</button>
                                            </form>
                                        </div>
                                    </div>
                                    <small class="camera-recording-status" data-status-url="{{ route('cameras.recordings.status', $camera) }}" data-started-at="{{ $camera->perekaman_dimulai_pada?->timestamp ?? '' }}" style="display:block;padding:0 14px 10px;color:#77857a">
                                        Status rekaman:
                                        <span data-recording-label>
                                            @if(!$camera->aktif)
                                                mati (kamera dinonaktifkan)
                                            @elseif($camera->status_perekam === 'recording')
                                                aktif
                                            @elseif($camera->status_perekam === 'error')
                                                {{ $camera->kesalahan_perekam }}
                                            @else
                                                berhenti
                                            @endif
                                        </span>
                                        <span data-recording-duration-wrap @if($camera->status_perekam !== 'recording') hidden @endif>· Durasi <time class="camera-recording-duration">00:00</time></span>
                                    </small>
                                </article>
                                @endforeach
                            </div>
                            @endif
                        </div>
                    </section>
