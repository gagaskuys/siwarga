<section class="section" id="section-warga">
    <div class="head">
        <div>
            <div class="kicker">Rekap wilayah RW {{ $rwNumber ?: '—' }}</div>
            <h1>Data Warga &amp; RT</h1>
            <p>Data ini hanya dapat dilihat oleh pengurus RW.</p>
        </div>
    </div>
    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>Rekap data warga</h2>
                <p>{{ $warga->count() }} warga terdaftar · baca-saja</p>
            </div>
            <input class="search" data-search="residents" placeholder="Cari warga…" />
        </div>
        <div class="table-wrap">
            <table id="residents">
                <thead>
                    <tr>
                        <th>Nama warga</th>
                        <th>NIK</th>
                        <th>Nomor KK</th>
                        <th>RT</th>
                        <th>Status tinggal</th>
                        <th>Alamat</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($warga as $resident)
                    <tr>
                        <td>
                            <strong>{{ $resident->name }}</strong>
                            <small>{{ $resident->email }}</small>
                        </td>
                        <td>{{ $resident->nik ?: '—' }}</td>
                        <td>{{ $resident->no_kk ?: '—' }}</td>
                        <td>{{ $resident->rt_number ?: '—' }}</td>
                        <td>{{ $resident->status_tinggal ?: '—' }}</td>
                        <td>{{ $resident->address ?: '—' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="empty">Belum ada data warga untuk RW ini.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>Daftar pengurus RT</h2>
                <p>{{ $rts->count() }} RT terdaftar · hanya lihat</p>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nama pengurus</th>
                        <th>RT</th>
                        <th>Wilayah</th>
                        <th>Email</th>
                        <th>Telepon</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rts as $rt)
                    <tr>
                        <td><strong>{{ $rt->name }}</strong></td>
                        <td>{{ $rt->rt_number ?: '—' }}</td>
                        <td>{{ $rt->wilayah ?: '—' }}</td>
                        <td>{{ $rt->email }}</td>
                        <td>{{ $rt->phone ?: '—' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="empty">Belum ada akun RT di wilayah ini.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
