<section class="section" id="section-kasus">
    <div class="head">
        <div>
            <div class="kicker">Keamanan dan ketertiban</div>
            <h1>Laporan &amp; Tamu Wajib Lapor</h1>
            <p>Tindak lanjuti laporan dari RT/RW, eskalasikan kasus berat, dan catat tamu.</p>
        </div>
        <button class="btn" onclick="openModal('guest-modal')">＋ Catat tamu</button>
    </div>
    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>Kasus dan laporan wilayah</h2>
                <p>{{ $cases->whereIn('status',['open','follow_up'])->count() }} kasus aktif</p>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Jenis / pelapor</th>
                        <th>Rincian</th>
                        <th>Lokasi</th>
                        <th>Tingkat</th>
                        <th>Status</th>
                        <th>Tindak lanjut</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($cases as $case)
                    <tr>
                        <td>
                            <strong>{{ $case->jenis_kasus==='tamu'?'Tamu wajib lapor':'Laporan RT/RW' }}</strong>
                            <small>{{ $case->pelapor?->name ?: 'Dicatat RW' }} · {{ $case->created_at->format('d M Y H:i') }}</small>
                        </td>
                        <td>
                            <strong>{{ $case->nama_tamu ?: $case->judul }}</strong>
                            <small>{{ $case->tujuan_tamu ?: \Illuminate\Support\Str::limit($case->deskripsi,70) }}</small>
                        </td>
                        <td>{{ $case->lokasi ?: '—' }}</td>
                        <td><span class="pill {{ $case->tingkat_keparahan==='darurat'?'red':($case->tingkat_keparahan==='penting'?'amber':'gray') }}">{{ ucfirst($case->tingkat_keparahan) }}</span></td>
                        <td>
                            <span
                                class="pill {{
                                    $case->status === 'resolved' ? '' : 'amber'
                                }}"
                            >
                                {{
                                    [
                                        'open' => 'Baru',
                                        'follow_up' => 'Ditindaklanjuti',
                                        'escalated' => 'Dieskalasikan',
                                        'resolved' => 'Selesai',
                                    ][$case->status] ?? $case->status
                                }}
                            </span>
                            @if($case->catatan_penanganan)
                            <small>{{ $case->catatan_penanganan }}</small>
                            @endif
                        </td>
                        <td>
                            @if($case->status!=='resolved')
                            <form method="POST" action="{{ route('rw.cases.update',$case) }}" class="form-inline">
                                @csrf
                                <select class="mini-input" name="status">
                                    <option value="follow_up">Tindak lanjuti</option>
                                    <option value="escalated">Eskalasi kasus</option>
                                    <option value="resolved">Tandai selesai</option>
                                </select>
                                <input
                                    class="mini-input"
                                    name="catatan_peninjauan"
                                    placeholder="Catatan (opsional)"
                                />
                                <button class="btn light tiny">Simpan</button>
                            </form>
                            @else—@endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="empty">Belum ada laporan atau catatan tamu.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
