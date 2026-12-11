<section class="section" id="section-informasi">
    <div class="head">
        <div>
            <div class="kicker">Komunikasi lingkungan</div>
            <h1>Informasi &amp; Pengumuman</h1>
            <p>Lihat pengumuman, jadwal, dan setujui pengumuman penting atau darurat.</p>
        </div>
        <button class="btn" onclick="openPost('announcement')">＋ Buat informasi</button>
    </div>
    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>Informasi lingkungan</h2>
                <p>Pengumuman dan jadwal dari admin dan RW</p>
            </div>
            <div class="actions">
                <select class="control" style="width: 145px" id="info-filter">
                    <option value="all">Semua informasi</option>
                    <option value="announcement">Pengumuman</option>
                    <option value="schedule">Jadwal</option>
                </select>
                <button class="btn light" onclick="openPost('schedule')">＋ Jadwal</button>
            </div>
        </div>
        <div class="cards" id="info-cards">
            @forelse($posts->whereIn('type',['announcement','schedule']) as $post)
            <article class="card info-card" data-type="{{ $post->jenis }}">
                @if($post->jalur_gambar)
                <img src="{{ Storage::url($post->jalur_gambar) }}" alt="{{ $post->judul }}" />
                @endif
                <div class="card-content">
                    <small>{{ $post->jenis==='schedule'?'Jadwal kegiatan':'Pengumuman' }} · {{ $post->mendesak?'DARURAT':'' }}</small>
                    <h3>{{ $post->judul }}</h3>
                    <p>{{ \Illuminate\Support\Str::limit($post->isi,130) }}</p>
                    <div class="card-foot">
                        <span>
                            {{ $post->diterbitkan_pada?->format('d M Y') ?: 'Belum dijadwalkan' }} ·
                            <span
                                class="pill {{
                                    $post->status_persetujuan === 'approved' ? '' : 'amber'
                                }}"
                            >
                                {{
                                    $post->status_persetujuan === 'approved'
                                        ? 'Terbit'
                                        : ($post->status_persetujuan === 'pending' ? 'Menunggu persetujuan' : 'Ditolak')
                                }}
                            </span>
                        </span>
                        <div class="info-actions">
                            @if($post->mendesak&&$post->status_persetujuan==='pending')
                            <form method="POST" action="{{ route('rw.posts.approve',$post) }}">
                                @csrf
                                <button class="btn tiny">Setujui</button>
                            </form>
                            <form method="POST" action="{{ route('rw.posts.reject',$post) }}">
                                @csrf
                                <button class="btn red tiny">Tolak</button>
                            </form>
                            @elseif($post->dibuat_oleh===auth()->id())
                            <button
                                class="btn light tiny"
                                onclick="editPost(this)"
                                data-post="{{ json_encode($post,JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_TAG|JSON_HEX_AMP) }}"
                            >
                                Ubah
                            </button>
                            <form
                                method="POST"
                                action="{{ route('rw.posts.destroy',$post) }}"
                                onsubmit="return confirm('Hapus informasi ini?');"
                            >
                                @csrf @method('DELETE')
                                <button class="btn red tiny">Hapus</button>
                            </form>
                            @endif
                        </div>
                    </div>
                </div>
            </article>
            @empty
            <div class="empty" style="grid-column: 1/-1">Belum ada informasi.</div>
            @endforelse
        </div>
    </div>
</section>
