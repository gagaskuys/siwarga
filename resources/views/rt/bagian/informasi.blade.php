<section class="section" id="section-informasi">
                    <div class="head">
                        <div>
                            <div class="kicker">Komunikasi warga RT</div>
                            <h1>Informasi &amp; Pengumuman</h1>
                            <p>Lihat informasi wilayah, terbitkan pengumuman biasa, dan teruskan hal penting ke RW.</p>
                        </div>
                        <button class="btn" onclick="openPost('announcement')">＋ Buat informasi</button>
                    </div>
                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <h2>Informasi lingkungan</h2>
                                <p>Informasi dan jadwal untuk warga</p>
                            </div>
                            <div class="actions">
                                <select class="control" id="info-filter" style="width: 140px">
                                    <option value="all">Semua informasi</option>
                                    <option value="announcement">Pengumuman</option>
                                    <option value="schedule">Jadwal</option></select
                                ><button class="btn light" onclick="openPost('schedule')">＋ Jadwal</button>
                            </div>
                        </div>
                        <div class="cards">
                            @forelse($posts->whereIn('type',['announcement','schedule']) as $post)
                            <article class="card info-card" data-type="{{ $post->jenis }}">
                                @if($post->jalur_gambar)<img src="{{ Storage::url($post->jalur_gambar) }}" alt="{{ $post->judul }}" />@endif
                                <div class="card-content">
                                    <small>{{ $post->jenis==='schedule'?'Jadwal':'Pengumuman' }} · {{ $post->mendesak?'PENTING':'' }}</small>
                                    <h3>{{ $post->judul }}</h3>
                                    <p>{{ \Illuminate\Support\Str::limit($post->isi,115) }}</p>
                                    <div class="card-foot">
                                        <span>{{ $post->diterbitkan_pada?->format('d M Y') ?: 'Belum dijadwalkan' }} · {{ $post->status_persetujuan==='pending'?'Menunggu RW':'' }}</span>@if($post->dibuat_oleh===auth()->id())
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
                            <div class="empty" style="grid-column: 1/-1">Belum ada informasi.</div>
                            @endforelse
                        </div>
                    </div>
                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <h2>Pengumuman penting menunggu RW</h2>
                                <p>Pengumuman darurat wajib disetujui RW sebelum dianggap resmi.</p>
                            </div>
                        </div>
                        <div class="summary">
                            <form method="POST" action="{{ route('rt.announcements.submit') }}">
                                @csrf
                                <div class="field"><label>Judul</label><input class="control" name="judul" required /></div>
                                <div class="field">
                                    <label>Isi penting / darurat</label><textarea class="control area" name="isi" required></textarea>
                                </div>
                                <button class="btn" style="margin-top: 10px">Kirim untuk persetujuan RW</button>
                            </form>
                        </div>
                    </div>
                </section>
