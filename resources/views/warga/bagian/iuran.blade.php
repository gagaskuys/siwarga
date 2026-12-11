<section class="section" id="section-iuran">
                    <div class="head">
                        <div>
                            <div class="kicker">Keuangan lingkungan</div>
                            <h1>Iuran &amp; Kuitansi</h1>
                            <p>Pilih kanal pembayaran untuk membayar nominal yang ditetapkan pengurus RT/RW.</p>
                        </div>
                    </div>
                    @if($paymentStatusCheckFailed)
                    <div class="callout" role="status">Status pembayaran belum dapat diperiksa ke Midtrans. Silakan muat ulang halaman beberapa saat lagi.</div>
                    @endif
                    <div class="callout">
                        <b>Pembayaran iuran:</b> nominal ditetapkan oleh pengurus RT/RW. Pilih kanal pembayaran yang tersedia; status pembayaran akan diperbarui setelah konfirmasi dari Midtrans.
                    </div>
                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <h2>Program iuran aktif</h2>
                                <p>Program dari pengurus RT/RW di wilayah Anda</p>
                            </div>
                        </div>
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Program</th>
                                        <th>Kontribusi</th>
                                        <th>Status / pembayaran</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($duesPrograms as $program)
                                    @php($programEntry = $program->transaksi->first())
                                    <tr>
                                        <td>
                                            <strong>{{ $program->judul }}</strong>
                                            <small>{{ $program->deskripsi }}</small>
                                            <small>{{ $program->nomor_rt ? 'Program RT '.$program->nomor_rt : 'Program RW '.$program->nomor_rw }}</small>
                                        </td>
                                        <td>{{ $program->jumlah !== null ? 'Rp '.number_format($program->jumlah,0,',','.') : 'Seikhlasnya' }}</td>
                                        <td>
                                            @if($programEntry?->status === 'verified')
                                            <span class="pill">Lunas</span>
                                            @elseif($programEntry?->status === 'submitted')
                                            <span class="pill amber">Menunggu hasil pembayaran</span>
                                            @else
                                            <span class="pill amber">{{ $program->jumlah !== null ? 'Belum dibayar' : 'Belum berkontribusi' }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($programEntry?->status === 'verified')
                                            <span>Terima kasih</span>
                                            @elseif($programEntry?->status === 'submitted')
                                            <small>Metode: {{ $paymentMethods[$programEntry->metode_pembayaran] ?? 'Midtrans' }}</small>
                                            <form method="POST" action="{{ route('resident.dues.pay',$programEntry) }}">
                                                @csrf
                                                <button class="btn tiny">Lanjutkan pembayaran</button>
                                            </form>
                                            @elseif($program->jumlah !== null && $programEntry)
                                            <form method="POST" action="{{ route('resident.dues.pay',$programEntry) }}">
                                                @csrf
                                                <div class="field">
                                                    <label>Metode pembayaran</label>
                                                    <select class="control" name="metode_pembayaran" required>
                                                        <option value="">Pilih metode</option>
                                                        @foreach($paymentMethods as $method => $label)
                                                        <option value="{{ $method }}" @selected(old('metode_pembayaran') === $method)>{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <button class="btn tiny">Bayar dengan Midtrans</button>
                                            </form>
                                            @else
                                            <form method="POST" action="{{ route('resident.dues-programs.pay',$program) }}">
                                                @csrf
                                                @if($program->jumlah === null)
                                                <div class="field">
                                                    <label>Nominal kontribusi (Rp)</label>
                                                    <input class="control" type="number" name="jumlah" min="1" max="1000000000" required>
                                                </div>
                                                @endif
                                                <div class="field">
                                                    <label>Metode pembayaran</label>
                                                    <select class="control" name="metode_pembayaran" required>
                                                        <option value="">Pilih metode</option>
                                                        @foreach($paymentMethods as $method => $label)
                                                        <option value="{{ $method }}" @selected(old('metode_pembayaran') === $method)>{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <button class="btn tiny">{{ $program->jumlah === null ? 'Bayar seikhlasnya' : 'Bayar dengan Midtrans' }}</button>
                                            </form>
                                            @endif
                                        </td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="4" class="empty">Belum ada program iuran aktif di wilayah Anda.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <h2>Riwayat iuran dan kas</h2>
                                <p>{{ $transaksi->count() }} transaksi terhubung ke akun Anda</p>
                            </div>
                        </div>
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Tagihan / transaksi</th>
                                        <th>Periode</th>
                                        <th>Nominal</th>
                                        <th>Status</th>
                                        <th>Catatan</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($transaksi as $entry)
                                    <tr>
                                        <td><strong>{{ $entry->judul }}</strong><small>{{ ucfirst($entry->jenis_transaksi) }} · {{ $entry->created_at->format('d M Y') }}</small></td>
                                        <td>{{ $entry->periode ?: '—' }}</td>
                                        <td>Rp {{ number_format($entry->jumlah,0,',','.') }}</td>
                                        <td><span class="pill {{ $entry->status==='verified'?'':($entry->status==='submitted'?'amber':'red') }}">{{ ['pending'=>'Belum dibayar','submitted'=>'Menunggu verifikasi','verified'=>'Lunas'][$entry->status] ?? $entry->status }}</span></td>
                                        <td>{{ $entry->referensi_pembayaran ?: $entry->catatan ?: '—' }}</td>
                                        <td>
                                            @if($entry->jenis_transaksi==='iuran'&&$entry->status==='pending')
                                            <form method="POST" action="{{ route('resident.dues.pay',$entry) }}">
                                                @csrf
                                                <div class="field">
                                                    <label>Metode pembayaran</label>
                                                    <select class="control" name="metode_pembayaran" required>
                                                        <option value="">Pilih metode</option>
                                                        @foreach($paymentMethods as $method => $label)
                                                        <option value="{{ $method }}" @selected(old('metode_pembayaran') === $method)>{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <button class="btn tiny">Bayar dengan Midtrans</button>
                                            </form>
                                            @elseif($entry->status==='submitted')<span class="pill amber">Menunggu pembayaran {{ $paymentMethods[$entry->metode_pembayaran] ?? 'Midtrans' }}</span>@elseif($entry->status==='verified'&&$entry->nomor_kwitansi)<a
                                                class="btn light tiny"
                                                target="_blank"
                                                href="{{ route('resident.dues.receipt',$entry) }}"
                                                >Unduh kuitansi</a
                                            >@else—@endif
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="6" class="empty">Belum ada iuran atau transaksi untuk akun Anda.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>
