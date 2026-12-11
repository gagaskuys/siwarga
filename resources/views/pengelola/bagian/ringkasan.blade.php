<section id="section-ringkasan" class="section active">
                        <div class="page-head">
                            <div>
                                <div class="kicker">Pusat kendali lingkungan</div>
                                <h1>Dashboard Admin</h1>
                                <p>Kelola data dan layanan warga dalam satu tempat.</p>
                            </div>
                            <div class="date">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</div>
                        </div>
                        <div class="stats">
                            <article class="stat">
                                <div class="stat-top"><span>Total warga</span><span class="stat-icon">@include('pengelola.potongan.ikon', ['name' => 'warga'])</span></div>
                                <strong>{{ number_format($counts['warga']) }}</strong><small>Akun warga terdaftar</small>
                            </article>
                            <article class="stat">
                                <div class="stat-top"><span>Pengurus RT</span><span class="stat-icon">@include('pengelola.potongan.ikon', ['name' => 'rt'])</span></div>
                                <strong>{{ number_format($counts['rt']) }}</strong><small>Wilayah RT terkelola</small>
                            </article>
                            <article class="stat">
                                <div class="stat-top"><span>Pengurus RW</span><span class="stat-icon">@include('pengelola.potongan.ikon', ['name' => 'rw'])</span></div>
                                <strong>{{ number_format($counts['rw']) }}</strong><small>Wilayah RW terkelola</small>
                            </article>
                            <article class="stat">
                                <div class="stat-top"><span>Kepala keluarga</span><span class="stat-icon">@include('pengelola.potongan.ikon', ['name' => 'content'])</span></div>
                                <strong>{{ number_format($counts['kk']) }}</strong><small>Nomor KK tercatat</small>
                            </article>
                        </div>
                        <div class="two-col">
                            <div class="panel">
                                <div class="panel-head">
                                    <div>
                                        <h2>Warga terbaru</h2>
                                        <p>Data warga yang baru dikelola</p>
                                    </div>
                                    <button class="btn secondary" data-jump="warga">Lihat semua <span>→</span></button>
                                </div>
                                <div class="table-wrap">
                                    <table>
                                        <thead>
                                            <tr>
                                                <th>Nama warga</th>
                                                <th>Wilayah</th>
                                                <th>Status tinggal</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($members->where('role', 'warga')->take(5) as $member)
                                            <tr>
                                                <td>
                                                    <div class="person">
                                                        <div class="person-avatar">{{ strtoupper(substr($member->name, 0, 1)) }}</div>
                                                        <div><b>{{ $member->name }}</b><small>{{ $member->email }}</small></div>
                                                    </div>
                                                </td>
                                                <td>RT {{ $member->rt_number ?: '—' }} / RW {{ $member->rw_number ?: '—' }}</td>
                                                <td>{{ $member->status_tinggal ?: '—' }}</td>
                                            </tr>
                                            @empty
                                            <tr>
                                                <td class="empty" colspan="3">Belum ada data warga.</td>
                                            </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <div class="panel">
                                <div class="panel-head">
                                    <div>
                                        <h2>Pemantauan CCTV</h2>
                                        <p>Kamera aktif terdaftar</p>
                                    </div>
                                    <button class="btn secondary" data-jump="cctv">Buka pemantauan <span>→</span></button>
                                </div>
                                <div style="padding: 20px; display: flex; align-items: center; gap: 14px">
                                    <div class="stat-icon" style="width: 44px; height: 44px"><span style="font-size: 19px">◉</span></div>
                                    <div>
                                        <b
                                            style="
                                                font:
                                                    700 22px Manrope,
                                                    sans-serif;
                                            "
                                            >{{ $cameras->where('aktif', true)->count() }}</b
                                        >
                                        <div style="color: #88948b; font-size: 11px; margin-top: 3px">
                                            dari {{ $cameras->count() }} kamera terkonfigurasi
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>
