<section class="section" id="section-galeri">
                    <div class="head">
                        <div>
                            <div class="kicker">Dokumentasi RT {{ $rtNumber }}</div>
                            <h1>Galeri &amp; Arsip Foto</h1>
                            <p>Lihat dan kelola dokumentasi foto kegiatan.</p>
                        </div>
                        <button class="btn" onclick="openPost('photo')">＋ Unggah foto</button>
                    </div>
                    <div class="panel">
                        <div class="cards">
                            @forelse($posts->where('type','photo') as $post)
                            <article class="card">
                                @if($post->jalur_gambar)<img src="{{ Storage::url($post->jalur_gambar) }}" alt="{{ $post->judul }}" />@endif
                                <div class="card-content">
                                    <small>Arsip foto</small>
                                    <h3>{{ $post->judul }}</h3>
                                    <p>{{ \Illuminate\Support\Str::limit($post->isi,100) }}</p>
                                    <div class="card-foot">
                                        <span>{{ $post->created_at->format('d M Y') }}</span>@if($post->dibuat_oleh===auth()->id())
                                        <div class="row">
                                            <button class="btn light tiny" onclick="editPost(this)" data-post="{{ json_encode($post,JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_TAG|JSON_HEX_AMP) }}">
                                                Ubah
                                            </button>
                                            <form method="POST" action="{{ route('rt.posts.destroy',$post) }}">
                                                @csrf @method('DELETE')<button class="btn red tiny">Hapus</button>
                                            </form>
                                        </div>
                                        @endif
                                    </div>
                                </div>
                            </article>
                            @empty
                            <div class="empty" style="grid-column: 1/-1">Belum ada foto galeri.</div>
                            @endforelse
                        </div>
                    </div>
                </section>
