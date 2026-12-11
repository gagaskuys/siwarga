<section class="section" id="section-profil">
                    <div class="head">
                        <div>
                            <div class="kicker">Verifikasi profil warga RT {{ $rtNumber }}</div>
                            <h1>Pengajuan Perubahan Data</h1>
                            <p>Tinjau perubahan profil yang diajukan warga di RT ini.</p>
                        </div>
                    </div>
                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <h2>Antrean pengajuan warga</h2>
                                <p>{{ $profileChanges->count() }} pengajuan menunggu persetujuan</p>
                            </div>
                        </div>
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Warga</th>
                                        <th>Perubahan</th>
                                        <th>Alasan</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($profileChanges as $change)
                                    <tr>
                                        <td>
                                            <strong>{{ $change->warga?->name }}</strong><small>NIK {{ $change->warga?->nik ?: '—' }} · RT {{ $rtNumber }}</small>
                                        </td>
                                        <td>
                                            @foreach($change->kolom_diminta as $field=>$value)<small><b>{{ ['name'=>'Nama','email'=>'Email','nik'=>'NIK','no_kk'=>'No. KK','status_tinggal'=>'Status tinggal','phone'=>'Telepon','address'=>'Alamat'][$field] ?? $field }}:</b> {{ $value ?: '—' }}</small>@endforeach
                                        </td>
                                        <td>{{ $change->alasan }}</td>
                                        <td>
                                            <div class="row">
                                                <form
                                                    method="POST"
                                                    action="{{ route('profile-changes.approve',$change) }}"
                                                    onsubmit="return confirm('Setujui perubahan profil ini?');"
                                                >
                                                    @csrf<button class="btn tiny">Setujui</button>
                                                </form>
                                                <form method="POST" action="{{ route('profile-changes.reject',$change) }}" class="reject-profil">
                                                    @csrf<input type="hidden" name="catatan_peninjauan" /><button
                                                        class="btn red tiny"
                                                    >
                                                        Tolak
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="4" class="empty">Tidak ada pengajuan perubahan data baru.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>
