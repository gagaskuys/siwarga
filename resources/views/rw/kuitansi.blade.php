<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width,initial-scale=1" />
        <title>Kuitansi {{ $entry->nomor_kwitansi }} · SIWARGA</title>
        <link rel="stylesheet" href="{{ asset('css/rw-receipt.css') }}" />
        <link rel="stylesheet" href="{{ asset('css/siwagra-theme.css') }}" />
    </head>
    <body>
        <div class="toolbar">
            <span>Kuitansi pembayaran terverifikasi</span><button onclick="window.print()">Cetak / Simpan PDF</button>
        </div>
        <main class="paper">
            <h1>KUITANSI</h1>
            <div class="sub">PENGURUS RW {{ $entry->nomor_rw ?: '—' }} · SIWARGA</div>
            <div class="ref">
                <span>No. kuitansi: <b>{{ $entry->nomor_kwitansi }}</b></span
                ><span>{{ $entry->diverifikasi_pada?->format('d/m/Y') }}</span>
            </div>
            <div class="rows">
                <div class="row"><span>Telah diterima dari</span><b>{{ $entry->warga?->name ?: 'Kas RW' }}</b></div>
                <div class="row"><span>Untuk pembayaran</span><b>{{ $entry->judul }}</b></div>
                <div class="row"><span>Periode</span><b>{{ $entry->periode ?: '—' }}</b></div>
                <div class="row"><span>Catatan</span><b>{{ $entry->catatan ?: '—' }}</b></div>
            </div>
            <div class="amount"><span>JUMLAH DITERIMA</span><span>Rp {{ number_format($entry->jumlah,0,',','.') }}</span></div>
            <div class="sign">Pengurus RW {{ $entry->nomor_rw ?: '—' }}<b>{{ $entry->pemverifikasi?->name ?: 'Bendahara / Pengurus RW' }}</b></div>
        </main>
    </body>
</html>
