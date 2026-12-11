<section id="section-informasi" class="section">
                        <div class="page-head">
                            <div>
                                <div class="kicker">Komunikasi warga</div>
                                <h1>Informasi &amp; Jadwal</h1>
                                <p>Buat pengumuman, bagikan agenda, dan arsipkan informasi lingkungan.</p>
                            </div>
                            <button class="btn" onclick="openPost('announcement')">＋ Buat informasi</button>
                        </div>
                        <div class="panel">
                            <div class="panel-head">
                                <div>
                                    <h2>Informasi lingkungan</h2>
                                    <p>Pengumuman dan jadwal kegiatan yang tersimpan</p>
                                </div>
                                <div class="actions">
                                    <select class="filter" id="info-filter">
                                        <option value="all">Semua informasi</option>
                                        <option value="announcement">Pengumuman</option>
                                        <option value="schedule">Jadwal</option></select
                                    ><button class="btn secondary" onclick="openPost('schedule')">＋ Jadwal</button>
                                </div>
                            </div>
                            <div class="gallery-grid" id="info-grid">
                                @forelse($posts->whereIn('type', ['announcement','schedule']) as $post)
                                <article class="gallery-card info-card" data-type="{{ $post->jenis }}">
                                    @if($post->jalur_gambar)<img src="{{ Storage::url($post->jalur_gambar) }}" alt="{{ $post->judul }}" />@else
                                    <div class="gallery-placeholder">@include('pengelola.potongan.ikon', ['name' => 'content'])</div>
                                    @endif
                                    <div class="gallery-body">
                                        <small>{{ $post->jenis === 'schedule' ? 'Jadwal kegiatan' : 'Pengumuman' }}</small>
                                        <h3>{{ $post->judul }}</h3>
                                        <p>{{ \Illuminate\Support\Str::limit($post->isi, 120) }}</p>
                                        <div class="gallery-foot">
                                            <span>{{ $post->diterbitkan_pada?->format('d M Y, H:i') ?: 'Belum dijadwalkan' }}</span>
                                            <div class="row-actions">
                                                <button class="btn secondary small" onclick="editPost(this)" data-post="{{ json_encode($post, JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_TAG|JSON_HEX_AMP) }}">
                                                    Ubah
                                                </button>
                                                <form
                                                    method="POST"
                                                    action="{{ route('admin.posts.destroy', $post) }}"
                                                    onsubmit="return confirm('Hapus informasi ini?');"
                                                >
                                                    @csrf @method('DELETE')<button class="btn danger small">Hapus</button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </article>
                                @empty
                                <div class="empty" style="grid-column: 1/-1">Belum ada informasi atau jadwal.</div>
                                @endforelse
                            </div>
                        </div>
                    </section>
