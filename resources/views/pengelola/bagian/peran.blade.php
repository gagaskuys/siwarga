<section id="section-{{ $role }}" class="section">
                        <div class="page-head">
                            <div>
                                <div class="kicker">Manajemen data wilayah</div>
                                <h1>{{ $title }}</h1>
                                <p>{{ $role === 'warga' ? 'Kelola identitas, status tinggal, data KK, dan dokumen warga.' : 'Kelola akun pengurus dan cakupan wilayah.' }}</p>
                            </div>
                        </div>
                        <div class="panel">
                            <div class="panel-head">
                                <div>
                                    <h2>Daftar {{ $title }}</h2>
                                    <p>{{ $members->where('role', $role)->count() }} data terdaftar</p>
                                </div>
                                <div class="actions">
                                    <input
                                        class="search"
                                        data-search="member-table-{{ $role }}"
                                        placeholder="Cari nama atau email…"
                                    /><button class="btn" onclick="openMember('{{ $role }}')">＋ Tambah {{ strtoupper($role) }}</button>
                                </div>
                            </div>
                            <div class="table-wrap">
                                <table id="member-table-{{ $role }}">
                                    <thead>
                                        <tr>
                                            <th>Nama</th>
                                            <th>Email</th>
                                            <th>Telepon</th>
                                            <th>Alamat</th>
                                            @if($role==='warga')
                                            <th>NIK</th>
                                            <th>No. KK</th>
                                            <th>Status tinggal</th>
                                            <th>Nomor RT</th>
                                            <th>Nomor RW</th>
                                            @elseif($role==='rt')
                                            <th>Nomor RT</th>
                                            <th>Nomor RW</th>
                                            @else
                                            <th>Nomor RW</th>
                                            @endif
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($members->where('role', $role) as $member)
                                        <tr>
                                            <td>{{ $member->name }}</td>
                                            <td>{{ $member->email }}</td>
                                            <td>{{ $member->phone ?: '—' }}</td>
                                            <td>{{ $member->address ?: '—' }}</td>
                                            @if($role==='warga')
                                            <td>{{ $member->nik ?: '—' }}</td>
                                            <td>{{ $member->no_kk ?: '—' }}</td>
                                            <td>{{ $member->status_tinggal ?: '—' }}</td>
                                            <td>{{ $member->rt_number ?: '—' }}</td>
                                            <td>{{ $member->rw_number ?: '—' }}</td>
                                            @elseif($role==='rt')
                                            <td>{{ $member->rt_number ?: '—' }}</td>
                                            <td>{{ $member->rw_number ?: '—' }}</td>
                                            @else
                                            <td>{{ $member->rw_number ?: '—' }}</td>
                                            @endif
                                            <td>
                                                <div class="row-actions">
                                                    <button
                                                        class="btn secondary small"
                                                        onclick="editMember(this)"
                                                        data-member="{{ json_encode($member, JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_TAG|JSON_HEX_AMP) }}"
                                                    >
                                                        Ubah
                                                    </button>
                                                    <form
                                                        method="POST"
                                                        action="{{ route('admin.members.destroy', $member) }}"
                                                        onsubmit="return confirm('Hapus data {{ addslashes($member->name) }}?');"
                                                    >
                                                        @csrf @method('DELETE')<button class="btn danger small">Hapus</button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                        @empty
                                        <tr>
                                            <td class="empty" colspan="{{ $role==='warga' ? 10 : ($role==='rt' ? 7 : 6) }}">
                                                Belum ada data. Tambahkan data pertama untuk mulai mengelola wilayah.
                                            </td>
                                        </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </section>
