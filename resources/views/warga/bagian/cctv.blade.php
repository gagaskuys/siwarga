<section class="section" id="section-cctv">
                    <div class="head">
                        <div>
                            <div class="kicker">Pemantauan lingkungan</div>
                            <h1>CCTV Area Umum</h1>
                            <p>Kamera yang dibagikan pengurus untuk akses warga.</p>
                        </div>
                    </div>
                    <div class="cards">
                        @forelse($cameras as $camera)
                        <article class="card">
                            <div class="preview">
                                @if($camera->url_aliran)
                                @include('komponen.penampil-kamera', ['camera' => $camera])
                                <div class="live"><i></i>LIVE</div>
                                @else
                                <div class="no-camera">Stream kamera belum disiapkan.</div>
                                <div class="live off"><i></i>OFFLINE</div>
                                @endif
                            </div>
                            @include('komponen.riwayat-kamera', ['camera' => $camera])
                            <div class="card-content">
                                <small>Kamera area umum</small>
                                <h3>{{ $camera->nama }}</h3>
                                <p>{{ $camera->lokasi }}</p>
                            </div>
                        </article>
                        @empty
                        <div class="panel no-camera">Belum ada CCTV area umum yang dibagikan kepada warga.</div>
                        @endforelse
                    </div>
                </section>
