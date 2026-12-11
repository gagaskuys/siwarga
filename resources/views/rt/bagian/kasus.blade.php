<section class="section" id="section-kasus">
                    <div class="head">
                        <div>
                            <div class="kicker">Ketertiban lingkungan</div>
                            <h1>Laporan &amp; Tamu Wajib Lapor</h1>
                            <p>Tangani laporan di tingkat RT, eskalasikan kasus berat ke RW, dan catat tamu.</p>
                        </div>
                        <button class="btn" onclick="openModal('guest-modal')">＋ Catat tamu</button>
                    </div>
                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <h2>Laporan dan buku tamu</h2>
                                <p>{{ $cases->whereIn('status',['open','follow_up','escalated'])->count() }} catatan perlu perhatian</p>
                            </div>
                            <button class="btn light" onclick="openModal('case-modal')">＋ Buat laporan</button>
                        </div>
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Jenis / pelapor</th>
                                        <th>Rincian</th>
                                        <th>Lokasi</th>
                                        <th>Urgensi</th>
                                        <th>Status</th>
                                        <th>Tindak lanjut</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($cases as $case)
                                    <tr>
                                        <td><strong>{{ $case->jenis_kasus==='tamu'?'Tamu wajib lapor':'Laporan lingkungan' }}</strong><small>{{ $case->pelapor?->name ?: '—' }} · {{ $case->created_at->format('d M Y H:i') }}</small></td>
                                        <td><strong>{{ $case->nama_tamu ?: $case->judul }}</strong><small>{{ $case->tujuan_tamu ?: \Illuminate\Support\Str::limit($case->deskripsi,65) }}</small></td>
                                        <td>{{ $case->lokasi ?: '—' }}</td>
                                        <td><span class="pill {{ $case->tingkat_keparahan==='darurat'?'red':($case->tingkat_keparahan==='penting'?'amber':'gray') }}">{{ ucfirst($case->tingkat_keparahan) }}</span></td>
                                        <td>
                                            <span class="pill {{ $case->status==='resolved'?'':'amber' }}">{{ ['open'=>'Baru','follow_up'=>'Ditindaklanjuti','escalated'=>'Dikirim ke RW','resolved'=>'Selesai'][$case->status] ?? $case->status }}</span
                                            >@if($case->catatan_penanganan)<small>{{ $case->catatan_penanganan }}</small>@endif
                                        </td>
                                        <td>
                                            @if($case->status!=='resolved')
                                            <form method="POST" action="{{ route('rt.cases.update',$case) }}" class="form-inline">
                                                @csrf<select class="mini" name="status">
                                                    <option value="follow_up">Tindak lanjuti</option>
                                                    <option value="escalated">Eskalasi ke RW</option>
                                                    <option value="resolved">Selesai</option></select
                                                ><button class="btn light tiny">Simpan</button>
                                            </form>
                                            @else—@endif
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="6" class="empty">Belum ada laporan atau tamu wajib lapor.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>
