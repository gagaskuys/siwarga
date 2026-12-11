<section class="section" id="section-keuangan">
                    <div class="head">
                        <div>
                            <div class="kicker">Keuangan RT {{ $rtNumber }}</div>
                            <h1>Keuangan &amp; Iuran</h1>
                            <p>Catat kas, verifikasi pembayaran warga, terbitkan kuitansi, dan kirim laporan ke RW.</p>
                        </div>
                        <div class="actions">
                            <button class="btn light" onclick="openModal('report-modal')">Kirim laporan ke RW</button
                            ><button class="btn light" onclick="openModal('dues-program-modal')">＋ Buat program iuran</button
                            ><button class="btn" onclick="openModal('entry-modal')">＋ Catat transaksi</button>
                        </div>
                    </div>
                    <div class="stats">
                        <article class="stat">
                            <div class="stat-top">Pemasukan</div>
                            <strong style="font-size: 19px">Rp {{ number_format($counts['income'],0,',','.') }}</strong><small>Iuran terverifikasi</small>
                        </article>
                        <article class="stat">
                            <div class="stat-top">Pengeluaran</div>
                            <strong style="font-size: 19px">Rp {{ number_format($counts['expense'],0,',','.') }}</strong><small>Kas keluar terverifikasi</small>
                        </article>
                        <article class="stat">
                            <div class="stat-top">Menunggu verifikasi</div>
                            <strong>{{ $counts['pendingPayments'] }}</strong><small>Pembayaran iuran warga</small>
                        </article>
                        <article class="stat">
                            <div class="stat-top">Saldo saat ini</div>
                            <strong style="font-size: 19px">Rp {{ number_format($counts['income']-$counts['expense'],0,',','.') }}</strong><small>Berdasarkan transaksi terverifikasi</small>
                        </article>
                    </div>
                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <h2>Program iuran</h2>
                                <p>Buat penggalangan dana khusus atau tutup program yang sudah selesai</p>
                            </div>
                        </div>
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Program</th>
                                        <th>Nominal</th>
                                        <th>Pembayaran</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($duesPrograms as $program)
                                    <tr>
                                        <td>
                                            <strong>{{ $program->judul }}</strong>
                                            <small>{{ $program->deskripsi }}</small>
                                            <small>{{ $program->nomor_rt ? 'Program RT '.$program->nomor_rt : 'Program RW' }} · Dibuat {{ $program->pembuat?->name ?: 'pengurus' }}</small>
                                        </td>
                                        <td>{{ $program->jumlah !== null ? 'Rp '.number_format($program->jumlah,0,',','.') . ' / warga' : 'Seikhlasnya' }}</td>
                                        <td>
                                            @if($program->jumlah !== null)
                                            {{ $program->paid_entries_count }} / {{ $program->entries_count }} warga lunas
                                            @else
                                            {{ $program->paid_entries_count }} kontribusi lunas · {{ $program->entries_count }} partisipan
                                            @endif
                                        </td>
                                        <td><span class="pill {{ $program->status === 'active' ? 'amber' : '' }}">{{ $program->status === 'active' ? 'Aktif' : 'Ditutup' }}</span></td>
                                        <td>
                                            @if($program->status === 'active' && $program->nomor_rt === $rtNumber)
                                            <button type="button" class="btn light tiny" data-program="{{ $program->id }}" data-title="{{ $program->judul }}" data-description="{{ $program->deskripsi }}" data-amount="{{ $program->jumlah }}" data-payment-started="{{ $program->started_entries_count > 0 ? 'true' : 'false' }}" onclick="editDuesProgram(this)">Edit</button>
                                            <form method="POST" action="{{ route('rt.dues-programs.close', $program) }}" onsubmit="return confirm('Tutup program iuran ini?')">
                                                @csrf
                                                @method('PATCH')
                                                <button class="btn red tiny">Tutup program</button>
                                            </form>
                                            <form method="POST" action="{{ route('rt.dues-programs.destroy', $program) }}" onsubmit="return confirm('Hapus program ini? Riwayat pembayaran yang sudah tercatat akan tetap disimpan.')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn red tiny">Hapus</button>
                                            </form>
                                            @elseif($program->nomor_rt === $rtNumber)
                                            <button type="button" class="btn light tiny" data-program="{{ $program->id }}" data-title="{{ $program->judul }}" data-description="{{ $program->deskripsi }}" data-amount="{{ $program->jumlah }}" data-payment-started="{{ $program->started_entries_count > 0 ? 'true' : 'false' }}" onclick="editDuesProgram(this)">Edit</button>
                                            <form method="POST" action="{{ route('rt.dues-programs.destroy', $program) }}" onsubmit="return confirm('Hapus program ini? Riwayat pembayaran yang sudah tercatat akan tetap disimpan.')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn red tiny">Hapus</button>
                                            </form>
                                            @else—@endif
                                        </td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="5" class="empty">Belum ada program iuran di wilayah ini.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <h2>Transaksi RT</h2>
                                <p>Verifikasi pembayaran agar kuitansi dapat dicetak</p>
                            </div>
                        </div>
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Transaksi</th>
                                        <th>Jenis</th>
                                        <th>Warga</th>
                                        <th>Periode</th>
                                        <th>Nominal</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($transaksi as $entry)
                                    <tr>
                                        <td>
                                            <strong>{{ $entry->judul }}</strong
                                            ><small
                                                >{{ $entry->created_at->format('d M Y') }} · {{ $entry->catatan }} @if($entry->jalur_bukti)<a href="{{ route('finance.payment-proof',$entry) }}"
                                                    >Bukti pembayaran</a
                                                >@endif</small
                                            >
                                        </td>
                                        <td>{{ ucfirst($entry->jenis_transaksi) }}</td>
                                        <td>{{ $entry->warga?->name ?: 'Kas RT' }}</td>
                                        <td>{{ $entry->periode ?: '—' }}</td>
                                        <td>Rp {{ number_format($entry->jumlah,0,',','.') }}</td>
                                        <td><span class="pill {{ $entry->status==='verified'?'':'amber' }}">{{ $entry->status==='verified'?'Terverifikasi':'Menunggu' }}</span></td>
                                        <td>
                                            @if(in_array($entry->status,['pending','submitted'],true))
                                            <form method="POST" action="{{ route('rt.finance.verify',$entry) }}">
                                                @csrf<button class="btn tiny">Verifikasi bayar</button>
                                            </form>
                                            @else<a class="btn light tiny" target="_blank" href="{{ route('rt.finance.receipt',$entry) }}"
                                                >Kuitansi PDF</a
                                            >@endif
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="7" class="empty">Belum ada transaksi kas atau iuran.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <h2>Laporan keuangan ke RW</h2>
                                <p>Persetujuan akhir dilakukan pengurus RW</p>
                            </div>
                        </div>
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Periode</th>
                                        <th>Pemasukan</th>
                                        <th>Pengeluaran</th>
                                        <th>Ringkasan</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($reports as $report)
                                    <tr>
                                        <td>{{ $report->periode }}</td>
                                        <td>Rp {{ number_format($report->total_pemasukan,0,',','.') }}</td>
                                        <td>Rp {{ number_format($report->total_pengeluaran,0,',','.') }}</td>
                                        <td>{{ \Illuminate\Support\Str::limit($report->ringkasan,80) ?: '—' }}</td>
                                        <td><span class="pill {{ $report->status==='approved'?'':'amber' }}">{{ $report->status==='approved'?'Disetujui RW':'Menunggu RW' }}</span></td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="5" class="empty">Belum ada laporan keuangan yang dikirim.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>
