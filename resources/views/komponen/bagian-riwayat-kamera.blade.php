<section class="section" id="section-riwayat">
    <div class="page-head">
        <div>
            <div class="kicker">CCTV &amp; Pemantauan</div>
            <h1>Riwayat Rekaman CCTV</h1>
            <p>Daftar video hasil rekaman langsung dari stream kamera IP.</p>
        </div>
        <button class="btn light" type="button" data-jump="cctv">Kembali ke CCTV</button>
    </div>
    <div class="panel">
        <div class="camera-grid">
            @foreach($cameras as $camera)
                <article class="camera-card">
                    <div class="camera-meta">
                        <div><b>{{ $camera->nama }}</b><small>{{ $camera->lokasi }} · {{ $camera->rekaman->count() }} rekaman</small></div>
                        <form method="POST" action="{{ auth()->user()->role === 'admin' ? route('admin.cameras.recording.toggle', $camera) : route('rw.cameras.recording.toggle', $camera) }}">
                            @csrf
                            <input type="hidden" name="active_section" value="riwayat">
                            <button class="btn {{ $camera->status_perekam === 'recording' ? 'danger' : '' }} small" type="submit" {{ !$camera->aktif || !$camera->url_aliran ? 'disabled' : '' }}>
                                {{ $camera->status_perekam === 'recording' ? '■ Berhenti rekam' : '● Rekam' }}
                            </button>
                        </form>
                    </div>
                    @forelse($camera->rekaman as $recording)
                        <div style="padding:12px 14px;border-top:1px solid #edf0ed">
                            <div style="display:flex;justify-content:space-between;gap:10px;align-items:center;flex-wrap:wrap">
                                <div style="display:grid;gap:3px">
                                    <strong>{{ $recording->judul }}</strong>
                                    <small>{{ $recording->direkam_pada->format('d M Y, H:i') }}</small>
                                </div>
                                <div style="display:flex;gap:8px;align-items:center">
                                    <a class="btn light small" href="{{ route('cameras.recordings.show', $recording) }}" download>Unduh</a>
                                    <form method="POST" action="{{ auth()->user()->role === 'admin' ? route('admin.cameras.recordings.destroy', $recording) : route('rw.cameras.recordings.destroy', $recording) }}" onsubmit="return confirm('Hapus rekaman ini secara permanen?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn danger small" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </div>
                            <video controls preload="metadata" playsinline style="display:block;width:100%;max-height:380px;margin-top:9px;border-radius:8px;background:#111">
                                <source src="{{ route('cameras.recordings.show', $recording) }}" type="{{ $recording->tipe_mime }}">
                                Browser tidak dapat memutar video ini. Unduh rekaman untuk membukanya.
                            </video>
                        </div>
                    @empty
                        <div style="padding:12px 14px;color:#66756a">Belum ada hasil rekaman untuk kamera ini.</div>
                    @endforelse
                </article>
            @endforeach
            @if($cameras->isEmpty())
                <div class="empty" style="grid-column:1/-1">
                    Belum ada kamera yang tersedia untuk ditampilkan.
                </div>
            @endif
        </div>
    </div>
</section>
