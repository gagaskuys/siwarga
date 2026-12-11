<section class="section" id="section-surat">
                    <div class="head">
                        <div>
                            <div class="kicker">Layanan administrasi</div>
                            <h1>Verifikasi Pengajuan Surat</h1>
                            <p>Periksa kelengkapan permohonan warga lalu teruskan yang sesuai ke RW.</p>
                        </div>
                    </div>
                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <h2>Pengajuan warga RT {{ $rtNumber }}</h2>
                                <p>{{ $letters->where('status','pending')->count() }} pengajuan menunggu verifikasi RT</p>
                            </div>
                        </div>
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Pemohon</th>
                                        <th>Jenis surat</th>
                                        <th>Keperluan</th>
                                        <th>Tanggal</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($letters as $letter)
                                    <tr>
                                        <td><strong>{{ $letter->pemohon?->name ?: 'Akun warga dihapus' }}</strong><small>{{ $letter->pemohon?->nik ?: $letter->pemohon?->email }}</small></td>
                                        <td>{{ $letter->jenis_surat }}</td>
                                        <td>
                                            {{ \Illuminate\Support\Str::limit($letter->keperluan,90) }}
                                            @if($letter->barisRincian())
                                            <details>
                                                <summary>Lihat data isian</summary>
                                                @foreach($letter->barisRincian() as $label => $value)
                                                <small><strong>{{ $label }}:</strong> {{ $value }}</small>
                                                @endforeach
                                            </details>
                                            @endif
                                        </td>
                                        <td>{{ $letter->created_at->format('d M Y') }}</td>
                                        <td><span class="pill {{ $letter->status==='approved'?'':($letter->status==='rejected'?'red':'amber') }}">{{ ['pending'=>'Menunggu RT','verified_rt'=>'Diteruskan ke RW','approved'=>'Disetujui RW','rejected'=>'Ditolak'][$letter->status] ?? $letter->status }}</span></td>
                                        <td>
                                            @if($letter->status==='pending')
                                            <div class="row">
                                                <form method="POST" action="{{ route('rt.letters.verify',$letter) }}">
                                                    @csrf<button
                                                        class="btn tiny"
                                                        onclick="return confirm('Verifikasi dan teruskan ke RW?');"
                                                    >
                                                        Verifikasi
                                                    </button>
                                                </form>
                                                <form method="POST" action="{{ route('rt.letters.reject',$letter) }}" class="reject-form">
                                                    @csrf<input type="hidden" name="catatan_peninjauan" /><button
                                                        class="btn red tiny"
                                                    >
                                                        Tolak
                                                    </button>
                                                </form>
                                            </div>
                                            @elseif($letter->status==='verified_rt')<span class="pill">Menunggu keputusan RW</span>@elseif($letter->status==='approved')<span
                                                class="pill"
                                                >Disetujui RW</span
                                            >@endif
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="6" class="empty">Belum ada pengajuan surat dari warga RT ini.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>
