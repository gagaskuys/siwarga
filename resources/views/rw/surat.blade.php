<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width,initial-scale=1" />
        <title>{{ $letter->nomor_surat }} · SIWARGA</title>
        <link rel="stylesheet" href="{{ asset('css/rw-letter.css') }}" />
        <link rel="stylesheet" href="{{ asset('css/siwagra-theme.css') }}" />
    </head>
    <body>
        <div class="toolbar">
            <span>Dokumen ditandatangani secara digital · SIWARGA</span><button onclick="window.print()">Cetak / Simpan PDF</button>
        </div>
        <main class="paper">
            <header class="kop">
                <div class="logo">RW<br />{{ $letter->nomor_rw ?: '—' }}</div>
                <div style="flex: 1">
                    <strong>RUKUN WARGA {{ $letter->nomor_rw ?: '—' }}</strong><small>PELAYANAN ADMINISTRASI WARGA · SIWARGA</small
                    ><small>Dokumen resmi lingkungan</small>
                </div>
                <div style="width: 62px"></div>
            </header>
            <div class="letter-head">
                <h1>SURAT {{ strtoupper($letter->jenis_surat) }}</h1>
                <p>Nomor: {{ $letter->nomor_surat }}</p>
            </div>
            <div class="body">
                <p>Yang bertanda tangan di bawah ini, Pengurus Rukun Warga {{ $letter->nomor_rw ?: '—' }}, menerangkan bahwa:</p>
                <div class="identity">
                    <div>Nama <span style="padding-left: 58px">: {{ $letter->pemohon?->name ?: '—' }}</span></div>
                    <div>NIK <span style="padding-left: 68px">: {{ $letter->pemohon?->nik ?: '—' }}</span></div>
                    <div>Alamat <span style="padding-left: 49px">: {{ $letter->pemohon?->address ?: '—' }}</span></div>
                    <div>RT / RW <span style="padding-left: 41px">: {{ $letter->pemohon?->rt_number ?: '—' }} / {{ $letter->nomor_rw ?: '—' }}</span></div>
                </div>
                @if($letter->barisRincian())
                <p><strong>Data permohonan:</strong></p>
                <div class="identity">
                    @foreach($letter->barisRincian() as $label => $value)
                    <div>{{ $label }} <span>: {{ $value }}</span></div>
                    @endforeach
                </div>
                @endif
                <p>Surat ini dibuat untuk keperluan: <strong>{{ $letter->keperluan }}</strong>.</p>
                <p>Demikian surat keterangan ini dibuat dengan sebenarnya agar dapat dipergunakan sebagaimana mestinya.</p>
            </div>
            <div class="sign">
                Jakarta, {{ $letter->ditandatangani_pada?->locale('id')->translatedFormat('d F Y') }}<br />Ketua RW {{ $letter->nomor_rw ?: '—' }}
                <div style="font-size: 11px; color: #37804c; margin-top: 8px">✓ Ditandatangani secara digital</div>
                <div class="name">{{ $letter->penandatangan?->name ?: 'Pengurus RW' }}</div>
            </div>
            <div class="verification">
                <div>
                    <b>Verifikasi dokumen digital</b>Surat ini disetujui oleh {{ $letter->penandatangan?->name ?: 'Pengurus RW' }} pada {{ $letter->ditandatangani_pada?->format('d/m/Y H:i') }} WIB.<br />Kode
                    verifikasi: <span class="code">{{ $letter->kode_verifikasi }}</span><br /><span>{{ route('letters.verify',$letter->kode_verifikasi) }}</span>
                </div>
                <div id="qr" class="qr" data-value="{{ route('letters.verify',$letter->kode_verifikasi) }}"></div>
            </div>
            <div class="foot">Dokumen elektronik SIWARGA. Pindai QR atau kunjungi tautan verifikasi untuk memeriksa keaslian surat.</div>
        </main>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
        <script>
            const q = document.getElementById("qr");
            if (window.QRCode) {
                new QRCode(q, {
                    text: q.dataset.value,
                    width: 104,
                    height: 104,
                    colorDark: "#173c30",
                    colorLight: "#ffffff",
                    correctLevel: QRCode.CorrectLevel.M,
                });
            } else {
                q.innerHTML = '<span style="font:9px system-ui;color:#778">QR tidak termuat. Gunakan kode verifikasi.</span>';
            }
        </script>
    </body>
</html>
