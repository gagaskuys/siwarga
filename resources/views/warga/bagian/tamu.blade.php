<section class="section" id="section-tamu">
                    <div class="head">
                        <div>
                            <div class="kicker">Keamanan lingkungan</div>
                            <h1>Tamu Wajib Lapor</h1>
                            <p>Laporkan tamu yang berkunjung atau menginap maksimal 1×24 jam sejak kedatangan.</p>
                        </div>
                    </div>
                    <div class="grid2">
                        <div class="panel">
                            <div class="panel-head">
                                <div>
                                    <h2>Input data tamu</h2>
                                    <p>Informasi diteruskan ke RT/RW di wilayah Anda</p>
                                </div>
                            </div>
                            <div style="padding: 16px">
                                <div class="callout">
                                    Laporan tamu wajib dikirim dalam <b>1×24 jam sejak kedatangan</b>. Sistem menolak laporan yang melewati
                                    batas tersebut.
                                </div>
                                @if ($regionAssigned)
                                <form method="POST" action="{{ route('resident.guests.store') }}">
                                    @csrf
                                    <div class="formgrid">
                                        <div class="field">
                                            <label>Nama tamu *</label><input class="control" name="nama_tamu" required />
                                        </div>
                                        <div class="field">
                                            <label>NIK / identitas</label><input class="control" name="nomor_identitas_tamu" />
                                        </div>
                                        <div class="field"><label>Nomor telepon</label><input class="control" name="telepon_tamu" /></div>
                                        <div class="field">
                                            <label>Waktu kedatangan *</label
                                            ><input
                                                class="control"
                                                type="datetime-local"
                                                name="tamu_tiba_pada"
                                                value="{{ now()->format('Y-m-d\\TH:i') }}"
                                                required
                                            />
                                        </div>
                                        <div class="field full">
                                            <label>Alamat / warga yang dikunjungi *</label
                                            ><input class="control" name="tujuan_tamu" required />
                                        </div>
                                        <div class="field full">
                                            <label>Perkiraan waktu pulang</label
                                            ><input class="control" type="datetime-local" name="tamu_pulang_pada" />
                                        </div>
                                        <div class="field full">
                                            <label>Catatan</label><textarea class="control area" name="deskripsi"></textarea>
                                        </div>
                                    </div>
                                    <button class="btn" style="margin-top: 12px">Laporkan tamu</button>
                                </form>
                                @else
                                <div class="callout">Pelaporan tamu tersedia setelah Anda memilih wilayah RT/RW melalui menu Profil Saya.</div>
                                @endif
                            </div>
                        </div>
                        <div class="panel">
                            <div class="panel-head">
                                <div>
                                    <h2>Riwayat laporan tamu</h2>
                                    <p>Tamu yang dilaporkan dari akun Anda</p>
                                </div>
                            </div>
                            <div class="table-wrap">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Nama tamu</th>
                                            <th>Waktu datang</th>
                                            <th>Alamat tujuan</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($cases->where('jenis_kasus','tamu') as $case)
                                        <tr>
                                            <td><strong>{{ $case->nama_tamu }}</strong><small>{{ $case->telepon_tamu ?: $case->nomor_identitas_tamu ?: 'Identitas belum dicatat' }}</small></td>
                                            <td>{{ $case->tamu_tiba_pada?->format('d M Y H:i') ?: $case->created_at->format('d M Y H:i') }}</td>
                                            <td>{{ $case->tujuan_tamu }}</td>
                                            <td><span class="pill {{ $case->status==='resolved'?'':'amber' }}">{{ $case->status==='resolved'?'Selesai':'Tercatat' }}</span></td>
                                        </tr>
                                        @empty
                                        <tr>
                                            <td colspan="4" class="empty">Belum ada data tamu yang Anda laporkan.</td>
                                        </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </section>
