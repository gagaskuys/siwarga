<section class="section" id="section-warga">
                    <div class="head">
                        <div>
                            <div class="kicker">RT {{ $rtNumber }} / RW {{ $rwNumber }}</div>
                            <h1>Data Warga &amp; KK</h1>
                            <p>Tambah dan perbarui data warga yang menjadi tanggung jawab RT ini.</p>
                        </div>
                        <button class="btn" onclick="openResident()">＋ Tambah warga</button>
                    </div>
                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <h2>Daftar warga</h2>
                                <p>{{ $residents->count() }} warga · wilayah RT {{ $rtNumber }}</p>
                            </div>
                            <input class="search" data-search="resident-table" placeholder="Cari warga…" />
                        </div>
                        <div class="table-wrap">
                            <table id="resident-table">
                                <thead>
                                    <tr>
                                        <th>Nama / email</th>
                                        <th>NIK</th>
                                        <th>No. KK</th>
                                        <th>Status</th>
                                        <th>Alamat</th>
                                        <th>Kontak</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($residents as $resident)
                                    <tr>
                                        <td><strong>{{ $resident->name }}</strong><small>{{ $resident->email }}</small></td>
                                        <td>{{ $resident->nik ?: '—' }}</td>
                                        <td>{{ $resident->no_kk ?: '—' }}</td>
                                        <td>{{ $resident->status_tinggal ?: '—' }}</td>
                                        <td>{{ $resident->address ?: '—' }}</td>
                                        <td>{{ $resident->phone ?: '—' }}</td>
                                        <td>
                                            <div class="row">
                                                <button
                                                    class="btn light tiny"
                                                    onclick="editResident(this)"
                                                    data-resident="{{ json_encode($resident,JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_TAG|JSON_HEX_AMP) }}"
                                                >
                                                    Ubah
                                                </button>
                                                <form
                                                    method="POST"
                                                    action="{{ route('rt.residents.destroy',$resident) }}"
                                                    onsubmit="return confirm('Hapus data warga ini?');"
                                                >
                                                    @csrf @method('DELETE')<button class="btn red tiny">Hapus</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="7" class="empty">Belum ada data warga. Tambahkan warga pertama di RT ini.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>
