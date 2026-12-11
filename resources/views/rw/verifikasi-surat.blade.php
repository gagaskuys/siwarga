<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width,initial-scale=1" />
        <title>Verifikasi Surat · SIWARGA</title>
        <link rel="stylesheet" href="{{ asset('css/rw-verify-letter.css') }}" />
        <link rel="stylesheet" href="{{ asset('css/siwagra-theme.css') }}" />
    </head>
    <body>
        <main class="card">
            <div class="mark">✓</div>
            <span class="status">SURAT SAH · TERVERIFIKASI</span>
            <h1>{{ $letter->jenis_surat }}</h1>
            <p>Dokumen ini tercatat dan ditandatangani secara digital melalui SIWARGA.</p>
            <div class="rows">
                <div class="row"><span>Nomor surat</span><b>{{ $letter->nomor_surat }}</b></div>
                <div class="row"><span>Pemohon</span><b>{{ $letter->pemohon?->name ?: '—' }}</b></div>
                <div class="row"><span>Wilayah</span><b>RW {{ $letter->nomor_rw ?: '—' }}</b></div>
                <div class="row"><span>Ditandatangani</span><b>{{ $letter->ditandatangani_pada?->format('d/m/Y H:i') }} WIB</b></div>
                <div class="row"><span>Oleh</span><b>{{ $letter->penandatangan?->name ?: 'Pengurus RW' }}</b></div>
                <div class="row"><span>Kode verifikasi</span><b class="code">{{ $letter->kode_verifikasi }}</b></div>
            </div>
            <div class="foot">Halaman verifikasi resmi SIWARGA. Jika detail dokumen tidak sesuai, hubungi pengurus RW.</div>
        </main>
    </body>
</html>
