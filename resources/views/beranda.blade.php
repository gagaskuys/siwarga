<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Beranda · SIWARGA</title>
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}" />
    <link rel="stylesheet" href="{{ asset('css/siwagra-theme.css') }}" />
</head>
<body>
    <main class="card">
        <div class="brand">SIWARGA · SISTEM INFORMASI WARGA</div>
        <h1>Selamat datang, {{ auth()->user()->name }}.</h1>
        <span class="role">{{ auth()->user()->role }}</span>

        @if(session('success'))
            <div class="notice">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="notice error">{{ $errors->first() }}</div>
        @endif

        <p>Anda berhasil masuk. Gunakan formulir layanan berikut untuk mengirim kebutuhan administrasi kepada pengurus lingkungan.</p>

        @if(auth()->user()->role==='warga')
            <div class="grid">
                <section class="panel" style="grid-column:1/-1">
                    <h2>Ajukan surat pengantar</h2>
                    <p>Pengajuan diteruskan kepada pengurus RW {{ auth()->user()->rw_number ?: '—' }} untuk diverifikasi.</p>
                    <form method="POST" action="{{ route('resident.letters.store') }}">
                        @csrf
                        <div class="field">
                            <label>Jenis surat</label>
                            <select class="control" name="jenis_surat" required>
                                <option value="">Pilih jenis surat</option>
                                <option>Domisili</option>
                                <option>Pengantar KTP</option>
                                <option>Pengantar KK</option>
                                <option>Tidak Mampu</option>
                                <option>Lainnya</option>
                            </select>
                        </div>
                        <div class="field">
                            <label>Keperluan</label>
                            <textarea class="control area" name="keperluan" required maxlength="2000"></textarea>
                        </div>
                        <button class="submit">Kirim pengajuan</button>
                    </form>
                </section>
            </div>
        @elseif(auth()->user()->role==='rt')
            <div class="grid">
                <section class="panel">
                    <h2>Kirim laporan ke RW</h2>
                    <p>Laporan dan kasus yang perlu ditindaklanjuti pengurus RW.</p>
                    <form method="POST" action="{{ route('rt.cases.store') }}">
                        @csrf
                        <div class="field">
                            <label>Judul laporan</label>
                            <input class="control" name="judul" required>
                        </div>
                        <div class="field">
                            <label>Tingkat urgensi</label>
                            <select class="control" name="tingkat_keparahan">
                                <option value="normal">Normal</option>
                                <option value="penting">Penting</option>
                                <option value="darurat">Darurat</option>
                            </select>
                        </div>
                        <div class="field">
                            <label>Lokasi</label>
                            <input class="control" name="lokasi">
                        </div>
                        <div class="field">
                            <label>Rincian</label>
                            <textarea class="control area" name="deskripsi"></textarea>
                        </div>
                        <button class="submit">Teruskan ke RW</button>
                    </form>
                </section>
                <section class="panel">
                    <h2>Kirim laporan keuangan</h2>
                    <p>Laporan kas RT diajukan untuk persetujuan pengurus RW.</p>
                    <form method="POST" action="{{ route('rt.finance-reports.submit') }}">
                        @csrf
                        <div class="field">
                            <label>Periode</label>
                            <input class="control" name="periode" placeholder="November 2026" required>
                        </div>
                        <div class="field">
                            <label>Total pemasukan (Rp)</label>
                            <input class="control" type="number" name="total_pemasukan" min="0" required>
                        </div>
                        <div class="field">
                            <label>Total pengeluaran (Rp)</label>
                            <input class="control" type="number" name="total_pengeluaran" min="0" required>
                        </div>
                        <div class="field">
                            <label>Ringkasan</label>
                            <textarea class="control area" name="ringkasan"></textarea>
                        </div>
                        <button class="submit">Ajukan laporan</button>
                    </form>
                </section>
                <section class="panel">
                    <h2>Catat tamu wajib lapor</h2>
                    <p>Catat identitas tamu dan alamat tujuan di lingkungan RT.</p>
                    <form method="POST" action="{{ route('rt.guests.store') }}">
                        @csrf
                        <div class="field">
                            <label>Nama tamu</label>
                            <input class="control" name="nama_tamu" required>
                        </div>
                        <div class="field">
                            <label>Nomor identitas</label>
                            <input class="control" name="nomor_identitas_tamu">
                        </div>
                        <div class="field">
                            <label>Alamat tujuan</label>
                            <input class="control" name="tujuan_tamu" required>
                        </div>
                        <div class="field">
                            <label>Lokasi menginap</label>
                            <input class="control" name="lokasi">
                        </div>
                        <button class="submit">Catat tamu</button>
                    </form>
                </section>
            </div>
            <section class="panel" style="margin-top:12px">
                <h2>Kirim pengumuman penting</h2>
                <p>Pengumuman ditinjau RW sebelum diterbitkan.</p>
                <form method="POST" action="{{ route('rt.announcements.submit') }}">
                    @csrf
                    <div class="field">
                        <label>Judul</label>
                        <input class="control" name="judul" required>
                    </div>
                    <div class="field">
                        <label>Isi pengumuman</label>
                        <textarea class="control area" name="isi" required></textarea>
                    </div>
                    <button class="submit">Kirim ke RW</button>
                </form>
            </section>
        @else
            <p>Hubungi pengurus RT atau RW untuk layanan administrasi warga.</p>
        @endif

        <div class="foot">
            <span class="muted">Ruang layanan wilayah RT/RW Anda.</span>
                <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="logout">Keluar dari akun</button>
            </form>
        </div>
    </main>
</body>
</html>
