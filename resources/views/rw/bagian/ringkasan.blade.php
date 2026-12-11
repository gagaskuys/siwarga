<section class="section active" id="section-ringkasan">
    <div class="head">
        <div>
            <div class="kicker">Pusat layanan lingkungan</div>
            <h1>Dashboard RW {{ $rwNumber ?: '—' }}</h1>
            <p>Ringkasan wilayah dan pekerjaan yang membutuhkan tindak lanjut.</p>
        </div>
        <div class="date">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</div>
    </div>
    <div class="stats">
        <article class="stat">
            <div class="stat-top">
                Warga terdata
                <span class="stat-icon">♧</span>
            </div>
            <strong>{{ number_format($counts['warga']) }}</strong>
            <small>{{ number_format($counts['kk']) }} kepala keluarga tercatat</small>
        </article>
        <article class="stat">
            <div class="stat-top">
                RT di wilayah
                <span class="stat-icon">⌂</span>
            </div>
            <strong>{{ number_format($counts['rt']) }}</strong>
            <small>Data pengurus RT</small>
        </article>
        <article class="stat">
            <div class="stat-top">
                Menunggu verifikasi
                <span class="stat-icon">◷</span>
            </div>
            <strong>{{ number_format($counts['pending'] + $counts['letters']) }}</strong>
            <small>{{ $counts['pending'] }} pembayaran · {{ $counts['letters'] }} surat</small>
        </article>
        <article class="stat">
            <div class="stat-top">
                Laporan ditindaklanjuti
                <span class="stat-icon">◎</span>
            </div>
            <strong>{{ number_format($counts['cases']) }}</strong>
            <small>Kasus terbuka di wilayah RW</small>
        </article>
    </div>
    <div class="grid2">
        <div class="panel">
            <div class="panel-head">
                <div>
                    <h2>Rekap warga</h2>
                    <p>Data baca-saja untuk wilayah RW {{ $rwNumber ?: '—' }}</p>
                </div>
                <button class="btn light" data-jump="warga">Lihat rekap →</button>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Nama warga</th>
                            <th>RT</th>
                            <th>Status tinggal</th>
                            <th>KK</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($warga->take(5) as $resident)
                        <tr>
                            <td>
                                <strong>{{ $resident->name }}</strong>
                                <small>{{ $resident->email }}</small>
                            </td>
                            <td>{{ $resident->rt_number ?: '—' }}</td>
                            <td>{{ $resident->status_tinggal ?: 'Belum diisi' }}</td>
                            <td>{{ $resident->no_kk ? 'Tercatat' : 'Belum ada' }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="empty">Belum ada data warga di wilayah ini.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="panel">
            <div class="panel-head">
                <div>
                    <h2>Posisi kas terverifikasi</h2>
                    <p>Total transaksi yang sudah diverifikasi</p>
                </div>
                <button class="btn light" data-jump="keuangan">Buka keuangan →</button>
            </div>
            <div class="summary-box">
                Pemasukan
                <strong style="float: right; color: #317648">Rp {{ number_format($counts['income'],0,',','.') }}</strong>
                <br />
                Pengeluaran
                <strong style="float: right; color: #aa5547">Rp {{ number_format($counts['expense'],0,',','.') }}</strong>
                <hr style="border: 0; border-top: 1px solid #edf0ec; margin: 13px 0" />
                Saldo tercatat
                <strong style="float: right; color: #33483a">Rp {{ number_format($counts['income']-$counts['expense'],0,',','.') }}</strong>
            </div>
        </div>
    </div>
</section>
