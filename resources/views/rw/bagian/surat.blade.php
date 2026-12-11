<section class="section" id="section-surat">
    <div class="head">
        <div>
            <div class="kicker">Pelayanan administrasi</div>
            <h1>Verifikasi Pengajuan Surat</h1>
            <p>
                Setujui, tanda tangani secara digital, dan terbitkan dokumen yang dapat dicetak
                sebagai PDF.
            </p>
        </div>
    </div>
    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>Pengajuan surat warga</h2>
                <p>{{ $letters->whereIn('status',['pending','verified_rt'])->count() }} pengajuan menunggu verifikasi</p>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Pemohon</th>
                        <th>Jenis surat</th>
                        <th>Keperluan</th>
                        <th>Diajukan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($letters as $letter)
                    <tr>
                        <td>
                            <strong>{{ $letter->pemohon?->name ?: 'Akun warga dihapus' }}</strong>
                            <small>{{ $letter->pemohon?->nik ?: $letter->pemohon?->email }}</small>
                        </td>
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
                        <td>
                            <span
                                class="pill {{
                                    $letter->status === 'approved'
                                        ? ''
                                        : ($letter->status === 'rejected' ? 'red' : 'amber')
                                }}"
                            >
                                {{
                                    [
                                        'pending' => 'Menunggu RT',
                                        'verified_rt' => 'Terverifikasi RT · menunggu RW',
                                        'approved' => 'Disetujui & ditandatangani',
                                        'rejected' => 'Ditolak',
                                    ][$letter->status] ?? $letter->status
                                }}
                            </span>
                        </td>
                        <td>
                            <div class="row">
                                @if(in_array($letter->status,['pending','verified_rt'],true))
                                <form
                                    method="POST"
                                    action="{{ route('rw.letters.approve',$letter) }}"
                                    onsubmit="
                                        return confirm('Setujui dan tanda tangani surat ini?');
                                    "
                                >
                                    @csrf
                                    <button class="btn tiny">Setujui &amp; tanda tangan</button>
                                </form>
                                <form
                                    method="POST"
                                    action="{{ route('rw.letters.reject',$letter) }}"
                                    class="reject-letter"
                                >
                                    @csrf
                                    <input type="hidden" name="catatan_peninjauan" />
                                    <button class="btn red tiny">Tolak</button>
                                </form>
                                @elseif($letter->status==='approved')
                                <a class="btn light tiny" target="_blank" href="{{ route('rw.letters.print',$letter) }}">
                                    Buka surat / PDF
                                </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="empty">Belum ada pengajuan surat warga.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
