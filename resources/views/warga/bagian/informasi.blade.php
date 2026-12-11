<section class="section" id="section-informasi">
                    <div class="head">
                        <div>
                            <div class="kicker">Kabar lingkungan</div>
                            <h1>Informasi &amp; Jadwal</h1>
                            <p>Pengumuman dan jadwal kegiatan yang sudah diterbitkan pengurus.</p>
                        </div>
                    </div>
                    <div class="cards">
                        @forelse($posts->whereIn('type',['announcement','schedule']) as $post)
                        <article class="card">
                            @if($post->jalur_gambar)<img src="{{ Storage::url($post->jalur_gambar) }}" alt="{{ $post->judul }}" />@endif
                            <div class="card-content">
                                <small>{{ $post->jenis==='schedule'?'Jadwal kegiatan':'Pengumuman' }}{{ $post->mendesak?' · PENTING':'' }}</small>
                                <h3>{{ $post->judul }}</h3>
                                <p>{{ \Illuminate\Support\Str::limit($post->isi,180) }}</p>
                                <div class="card-foot"><span>{{ $post->diterbitkan_pada?->format('d M Y') ?: $post->created_at->format('d M Y') }}</span></div>
                            </div>
                        </article>
                        @empty
                        <div class="panel no-camera">Belum ada informasi yang diterbitkan.</div>
                        @endforelse
                    </div>
                </section>
