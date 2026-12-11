<section class="section active" id="section-ringkasan">
                    <div class="head">
                        <div>
                            <div class="kicker">Pusat layanan warga</div>
                            <h1>Dashboard RT {{ $rtNumber }}</h1>
                            <p>Ringkasan data, keuangan, pengajuan, dan laporan lingkungan.</p>
                        </div>
                        <div class="date">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</div>
                    </div>
                    <div class="stats">
                        <article class="stat">
                            <div class="stat-top">Warga terdaftar <span class="stat-icon">♧</span></div>
                            <strong>{{ number_format($counts['residents']) }}</strong><small>{{ $counts['families'] }} kepala keluarga tercatat</small>
                        </article>
                        <article class="stat">
                            <div class="stat-top">Iuran menunggu <span class="stat-icon">◷</span></div>
                            <strong>{{ $counts['pendingPayments'] }}</strong><small>Perlu verifikasi pembayaran</small>
                        </article>
                        <article class="stat">
                            <div class="stat-top">Pengajuan surat <span class="stat-icon">▤</span></div>
                            <strong>{{ $counts['letters'] }}</strong><small>Menunggu verifikasi RT</small>
                        </article>
                        <article class="stat">
                            <div class="stat-top">Laporan aktif <span class="stat-icon">◎</span></div>
                            <strong>{{ $counts['cases'] }}</strong><small>Perlu tindak lanjut / eskalasi</small>
                        </article>
                    </div>
                    <div class="grid2">
                        <div class="panel">
                            <div class="panel-head">
                                <div>
                                    <h2>Warga terbaru</h2>
                                    <p>Data warga di RT {{ $rtNumber }}</p>
                                </div>
                                <button class="btn light" data-jump="warga">Kelola warga →</button>
                            </div>
                            <div class="table-wrap">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Nama</th>
                                            <th>NIK</th>
                                            <th>Status tinggal</th>
                                            <th>KK</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($residents->take(5) as $resident)
                                        <tr>
                                            <td><strong>{{ $resident->name }}</strong><small>{{ $resident->email }}</small></td>
                                            <td>{{ $resident->nik ?: '—' }}</td>
                                            <td>{{ $resident->status_tinggal ?: '—' }}</td>
                                            <td>{{ $resident->no_kk?'Tercatat':'Belum ada' }}</td>
                                        </tr>
                                        @empty
                                        <tr>
                                            <td colspan="4" class="empty">Belum ada data warga.</td>
                                        </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="panel">
                            <div class="panel-head">
                                <div>
                                    <h2>Ringkasan kas</h2>
                                    <p>Transaksi yang telah diverifikasi</p>
                                </div>
                                <button class="btn light" data-jump="keuangan">Keuangan →</button>
                            </div>
                            <div class="summary">
                                Pemasukan <b style="float: right; color: #317648">Rp {{ number_format($counts['income'],0,',','.') }}</b><br />Pengeluaran
                                <b style="float: right; color: #ad574b">Rp {{ number_format($counts['expense'],0,',','.') }}</b>
                                <hr style="border: 0; border-top: 1px solid #edf0ec; margin: 12px 0" />
                                Saldo tercatat <b style="float: right; color: #33483a">Rp {{ number_format($counts['income']-$counts['expense'],0,',','.') }}</b>
                            </div>
                        </div>
                    </div>
                </section>
