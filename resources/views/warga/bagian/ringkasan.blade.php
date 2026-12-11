<section class="section active" id="section-ringkasan">
                    <div class="head">
                        <div>
                            <div class="kicker">Ruang layanan lingkungan</div>
                            <h1>Halo, {{ $user->name }}</h1>
                            <p>Ajukan layanan dan ikuti perkembangan administrasi lingkungan Anda.</p>
                        </div>
                    </div>
                    <div class="stats">
                        <article class="stat">
                            <div class="stat-top">Iuran belum selesai <span class="stat-icon">＄</span></div>
                            <strong>{{ $transaksi->whereIn('status',['pending','submitted'])->count() }}</strong><small>Menunggu pembayaran / verifikasi</small>
                        </article>
                        <article class="stat">
                            <div class="stat-top">Surat diajukan <span class="stat-icon">▤</span></div>
                            <strong>{{ $letters->whereIn('status',['pending','verified_rt'])->count() }}</strong><small>Dalam proses RT/RW</small>
                        </article>
                        <article class="stat">
                            <div class="stat-top">Pengaduan saya <span class="stat-icon">◎</span></div>
                            <strong>{{ $cases->where('jenis_kasus','pengaduan')->count() }}</strong><small>Laporan terkirim ke pengurus</small>
                        </article>
                        <article class="stat">
                            <div class="stat-top">Informasi terbaru <span class="stat-icon">▧</span></div>
                            <strong>{{ $posts->whereIn('type',['announcement','schedule'])->count() }}</strong><small>Pengumuman dan jadwal</small>
                        </article>
                    </div>
                    <div class="grid2">
                        <div class="panel">
                            <div class="panel-head">
                                <div>
                                    <h2>Iuran terbaru</h2>
                                    <p>Status pembayaran iuran lingkungan Anda</p>
                                </div>
                                <button class="btn light" data-jump="iuran">Lihat iuran →</button>
                            </div>
                            <div class="table-wrap">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Periode</th>
                                            <th>Jumlah</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($transaksi->where('jenis_transaksi','iuran')->take(4) as $entry)
                                        <tr>
                                            <td><strong>{{ $entry->judul }}</strong><small>{{ $entry->periode ?: $entry->created_at->format('d M Y') }}</small></td>
                                            <td>Rp {{ number_format($entry->jumlah,0,',','.') }}</td>
                                            <td><span class="pill {{ $entry->status==='verified'?'':($entry->status==='submitted'?'amber':'red') }}">{{ ['pending'=>'Belum dibayar','submitted'=>'Menunggu verifikasi','verified'=>'Lunas'][$entry->status] ?? $entry->status }}</span></td>
                                        </tr>
                                        @empty
                                        <tr>
                                            <td colspan="3" class="empty">Belum ada tagihan iuran.</td>
                                        </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="panel">
                            <div class="panel-head">
                                <div>
                                    <h2>Profil warga</h2>
                                    <p>Data akun di lingkungan</p>
                                </div>
                                <button class="btn light" data-jump="profil">Lihat profil →</button>
                            </div>
                            <div style="padding: 16px; font-size: 10px; line-height: 2; color: #78867c">
                                Nama <b style="float: right; color: #354b3c">{{ $user->name }}</b><br />NIK
                                <b style="float: right; color: #354b3c">{{ $user->nik ?: 'Belum dilengkapi' }}</b><br />RT / RW
                                <b style="float: right; color: #354b3c">{{ $user->rt_number ?: '—' }} / {{ $user->rw_number ?: '—' }}</b>
                            </div>
                        </div>
                    </div>
                </section>
