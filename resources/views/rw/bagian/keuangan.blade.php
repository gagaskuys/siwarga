<section class="section" id="section-keuangan">
    <div class="head">
        <div>
            <div class="kicker">Kas dan iuran RW {{ $rwNumber ?: '—' }}</div>
            <h1>Keuangan &amp; Iuran</h1>
            <p>Catat transaksi kas, verifikasi pembayaran, cetak kuitansi, dan setujui laporan.</p>
        </div>
        <div class="actions">
            <button class="btn light" onclick="openModal('dues-program-modal')">＋ Buat program iuran</button>
            <button class="btn" onclick="openModal('entry-modal')">＋ Catat transaksi</button>
        </div>
    </div>
    <div class="stats">
        <article class="stat">
            <div class="stat-top">Pemasukan terverifikasi</div>
            <strong style="font-size: 19px">Rp {{ number_format($counts['income'],0,',','.') }}</strong>
            <small>Iuran dan pemasukan kas</small>
        </article>
        <article class="stat">
            <div class="stat-top">Pengeluaran</div>
            <strong style="font-size: 19px">Rp {{ number_format($counts['expense'],0,',','.') }}</strong>
            <small>Transaksi terverifikasi</small>
        </article>
        <article class="stat">
            <div class="stat-top">Pembayaran menunggu</div>
            <strong>{{ $counts['pending'] }}</strong>
            <small>Butuh verifikasi pengurus</small>
        </article>
        <article class="stat">
            <div class="stat-top">Saldo</div>
            <strong style="font-size: 19px">Rp {{ number_format($counts['income']-$counts['expense'],0,',','.') }}</strong>
            <small>Saldo berdasarkan transaksi</small>
        </article>
    </div>
    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>Program iuran</h2>
                <p>Program untuk seluruh warga di wilayah RW ini</p>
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
                            <small>{{ $program->nomor_rt ? 'RT '.$program->nomor_rt : 'Seluruh RW' }} · Dibuat {{ $program->pembuat?->name ?: 'pengurus' }}</small>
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
                            <button type="button" class="btn light tiny" data-program="{{ $program->id }}" data-title="{{ $program->judul }}" data-description="{{ $program->deskripsi }}" data-amount="{{ $program->jumlah }}" data-payment-started="{{ $program->started_entries_count > 0 ? 'true' : 'false' }}" onclick="editDuesProgram(this)">Edit</button>
                            <form method="POST" action="{{ route('rw.dues-programs.destroy', $program) }}" onsubmit="return confirm('Hapus program ini? Riwayat pembayaran yang sudah tercatat akan tetap disimpan.')">
                                @csrf
                                @method('DELETE')
                                <button class="btn red tiny">Hapus</button>
                            </form>
                            @if($program->status === 'active')
                            <form method="POST" action="{{ route('rw.dues-programs.close', $program) }}" onsubmit="return confirm('Tutup program iuran ini?')">
                                @csrf
                                @method('PATCH')
                                <button class="btn red tiny">Tutup program</button>
                            </form>
                            @endif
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
                <h2>Transaksi kas dan pembayaran iuran</h2>
                <p>Verifikasi pembayaran untuk menerbitkan kuitansi</p>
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
                            <strong>{{ $entry->judul }}</strong>
                            <small>
                                {{ $entry->created_at->format('d M Y') }} · {{ $entry->catatan }} @if($entry->jalur_bukti)
                                <a href="{{ route('finance.payment-proof',$entry) }}">Bukti pembayaran</a>
                                @endif
                            </small>
                        </td>
                        <td>{{ ucfirst($entry->jenis_transaksi) }}</td>
                        <td>{{ $entry->warga?->name ?: 'Kas RW' }}</td>
                        <td>{{ $entry->periode ?: '—' }}</td>
                        <td>Rp {{ number_format($entry->jumlah,0,',','.') }}</td>
                        <td><span class="pill {{ $entry->status==='verified'?'':'amber' }}">{{ $entry->status==='verified'?'Terverifikasi':'Menunggu' }}</span></td>
                        <td>
                            <div class="row">
                                @if(in_array($entry->status,['pending','submitted'],true))
                                <form method="POST" action="{{ route('rw.finance.verify',$entry) }}">
                                    @csrf
                                    <button class="btn tiny">Verifikasi</button>
                                </form>
                                @elseif($entry->nomor_kwitansi)
                                <a class="btn light tiny" target="_blank" href="{{ route('rw.finance.receipt',$entry) }}">
                                    Kuitansi
                                </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="empty">
                            Belum ada transaksi. Catat pemasukan, pengeluaran, atau pembayaran
                            iuran.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>Laporan keuangan RT</h2>
                <p>Laporan yang dikirim pengurus RT untuk disetujui RW</p>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>RT</th>
                        <th>Periode</th>
                        <th>Pemasukan</th>
                        <th>Pengeluaran</th>
                        <th>Ringkasan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($reports as $report)
                    <tr>
                        <td>
                            {{ $report->nomor_rt ?: '—' }}
                            <small>{{ $report->pengaju?->name }}</small>
                        </td>
                        <td><strong>{{ $report->periode }}</strong></td>
                        <td>Rp {{ number_format($report->total_pemasukan,0,',','.') }}</td>
                        <td>Rp {{ number_format($report->total_pengeluaran,0,',','.') }}</td>
                        <td>{{ \Illuminate\Support\Str::limit($report->ringkasan,80) ?: '—' }}</td>
                        <td><span class="pill {{ $report->status==='approved'?'':'amber' }}">{{ $report->status==='approved'?'Disetujui':'Menunggu persetujuan' }}</span></td>
                        <td>
                            @if($report->status==='pending')
                            <form method="POST" action="{{ route('rw.finance-reports.approve',$report) }}">
                                @csrf
                                <button class="btn tiny">Setujui laporan</button>
                            </form>
                            @else—@endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="empty">Belum ada laporan dari RT.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
