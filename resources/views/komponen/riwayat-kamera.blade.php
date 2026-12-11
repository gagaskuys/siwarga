<details class="camera-history" open style="margin:8px 0;padding:8px 10px;border:1px solid #e5e9e5;border-radius:8px;background:#fff">
    <summary style="cursor:pointer;font-size:11px;font-weight:700">Riwayat video tersimpan ({{ $camera->rekaman->count() }})</summary>
    <div style="display:grid;gap:7px;margin-top:8px">
        @if($camera->rekaman->isEmpty())
        <small>Riwayat video akan tersimpan otomatis saat kamera aktif dan stream dapat dijangkau. Setelah tersimpan, video tetap bisa diputar saat kamera offline.</small>
        @endif
        @foreach($camera->rekaman as $recording)
        <article style="display:grid;gap:6px;padding:8px 0;border-top:1px solid #edf0ed">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;font-size:11px">
                <span>{{ $recording->judul }} · {{ $recording->direkam_pada->format('d M Y H:i') }}</span>
                <div style="display:flex;align-items:center;gap:6px">
                    <a class="btn light tiny" href="{{ route('cameras.recordings.show', $recording) }}" target="_blank" rel="noopener">Buka layar penuh</a>
                @if(auth()->user()?->role === 'admin')
                <button type="button" class="btn light tiny" onclick="editCameraRecording(this)" data-recording="{{ $recording->id }}" data-camera="{{ $camera->id }}" data-title="{{ $recording->judul }}" data-recorded-at="{{ $recording->direkam_pada->format('Y-m-d\\TH:i') }}">Edit</button>
                <form method="POST" action="{{ route('admin.cameras.recordings.destroy', $recording) }}" onsubmit="return confirm('Hapus video riwayat ini?')">
                    @csrf
                    @method('DELETE')
                    <button class="btn red tiny" type="submit">Hapus</button>
                </form>
                @endif
            </div>
            <video controls preload="metadata" style="display:block;width:min(100%,560px);max-height:280px;background:#111;border-radius:6px">
                <source src="{{ route('cameras.recordings.show', $recording) }}" type="{{ $recording->tipe_mime }}" />
                Browser tidak dapat memutar format video ini.
            </video>
        </article>
        @endforeach
        @if(auth()->user()?->role === 'admin')
        <button type="button" class="btn light tiny" style="justify-self:start" onclick="openCameraRecordingUpload('{{ $camera->id }}')">＋ Simpan video rekaman</button>
        @endif
    </div>
</details>
