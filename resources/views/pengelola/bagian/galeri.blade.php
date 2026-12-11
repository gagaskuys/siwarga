<section id="section-galeri" class="section">
                        <div class="page-head">
                            <div>
                                <div class="kicker">Dokumentasi kegiatan</div>
                                <h1>Galeri &amp; Arsip Foto</h1>
                                <p>Arsipkan foto kegiatan dan lihat dokumentasi lingkungan.</p>
                            </div>
                            <button class="btn" onclick="openPost('photo')">＋ Unggah foto</button>
                        </div>
                        <div class="panel">
                            <div class="panel-head">
                                <div>
                                    <h2>Arsip foto</h2>
                                    <p>{{ $posts->where('type', 'photo')->count() }} dokumentasi tersimpan</p>
                                </div>
                            </div>
                            <div class="gallery-grid">
                                @forelse($posts->where('type', 'photo') as $post)
                                <article class="gallery-card">
                                    @if($post->jalur_gambar)<img src="{{ Storage::url($post->jalur_gambar) }}" alt="{{ $post->judul }}" />@else
                                    <div class="gallery-placeholder">@include('pengelola.potongan.ikon', ['name' => 'gallery'])</div>
                                    @endif
                                    <div class="gallery-body">
                                        <small>Arsip foto</small>
                                        <h3>{{ $post->judul }}</h3>
                                        <p>{{ \Illuminate\Support\Str::limit($post->isi, 100) }}</p>
                                        <div class="gallery-foot">
                                            <span>{{ $post->diterbitkan_pada?->format('d M Y') ?: $post->created_at->format('d M Y') }}</span>
                                            <div class="row-actions">
                                                <button class="btn secondary small" onclick="editPost(this)" data-post="{{ json_encode($post, JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_TAG|JSON_HEX_AMP) }}">
                                                    Ubah
                                                </button>
                                                <form
                                                    method="POST"
                                                    action="{{ route('admin.posts.destroy', $post) }}"
                                                    onsubmit="return confirm('Hapus foto ini?');"
                                                >
                                                    @csrf @method('DELETE')<button class="btn danger small">Hapus</button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </article>
                                @empty
                                <div class="empty" style="grid-column: 1/-1">Belum ada arsip foto. Unggah dokumentasi pertama.</div>
                                @endforelse
                            </div>
                        </div>
                    </section>
