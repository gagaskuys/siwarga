<section class="section" id="section-galeri">
                    <div class="head">
                        <div>
                            <div class="kicker">Dokumentasi lingkungan</div>
                            <h1>Galeri Foto</h1>
                            <p>Arsip foto kegiatan di wilayah RT/RW Anda.</p>
                        </div>
                    </div>
                    <div class="cards">
                        @forelse($posts->where('type','photo') as $post)
                        <article class="card">
                            @if($post->jalur_gambar)<img src="{{ Storage::url($post->jalur_gambar) }}" alt="{{ $post->judul }}" />@endif
                            <div class="card-content">
                                <small>Dokumentasi warga</small>
                                <h3>{{ $post->judul }}</h3>
                                <p>{{ \Illuminate\Support\Str::limit($post->isi,130) }}</p>
                                <div class="card-foot">{{ $post->diterbitkan_pada?->format('d M Y') ?: $post->created_at->format('d M Y') }}</div>
                            </div>
                        </article>
                        @empty
                        <div class="panel no-camera">Belum ada foto di galeri wilayah Anda.</div>
                        @endforelse
                    </div>
                </section>
