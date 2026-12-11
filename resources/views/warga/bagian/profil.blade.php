<section class="section" id="section-profil">
                    <div class="head">
                        <div>
                            <div class="kicker">Identitas akun</div>
                            <h1>Profil Saya</h1>
                            <p>
                                {{ $regionAssigned
                                    ? 'Setiap perubahan data profil harus diajukan ke RT dan disetujui sebelum diterapkan.'
                                    : 'Lengkapi data diri dan pilih wilayah RT/RW yang sesuai untuk menyimpan perubahan langsung.' }}
                            </p>
                        </div>
                    </div>
                    <div class="grid2">
                        <div class="panel">
                            <div class="panel-head">
                                <div>
                                    <h2>Data diri</h2>
                                    <p>Data identitas dan domisili</p>
                                </div>
                            </div>
                            <div style="padding: 16px">
                                <form
                                    method="POST"
                                    action="{{ $regionAssigned ? route('resident.profile-change.store') : route('resident.profile.update') }}"
                                >
                                    @csrf
                                    @unless ($regionAssigned)
                                    @method('PATCH')
                                    @endunless
                                    <div class="formgrid">
                                        <div class="field">
                                            <label>Nama lengkap *</label
                                            ><input class="control" name="name" value="{{ old('name',$user->name) }}" required />
                                        </div>
                                        <div class="field">
                                            <label>Email *</label
                                            ><input class="control" type="email" name="email" value="{{ old('email',$user->email) }}" required />
                                        </div>
                                        <div class="field">
                                            <label>NIK</label
                                            ><input
                                                class="control"
                                                name="nik"
                                                maxlength="16"
                                                inputmode="numeric"
                                                value="{{ old('nik',$user->nik) }}"
                                            />
                                        </div>
                                        <div class="field">
                                            <label>Nomor KK</label
                                            ><input
                                                class="control"
                                                name="no_kk"
                                                maxlength="16"
                                                inputmode="numeric"
                                                value="{{ old('no_kk',$user->no_kk) }}"
                                            />
                                        </div>
                                        <div class="field">
                                            <label>Status tinggal</label
                                            ><select class="control" name="status_tinggal">
                                                <option value="">Pilih status</option>
                                                @foreach(['Tetap','Kontrak','Kos','Lainnya'] as $status)
                                                <option value="{{ $status }}" @selected(old('status_tinggal',$user->status_tinggal)===$status)>{{ $status }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="field">
                                            <label>Nomor telepon</label><input class="control" name="phone" value="{{ old('phone',$user->phone) }}" />
                                        </div>
                                        <div class="field full">
                                            <label>Alamat</label><input class="control" name="address" value="{{ old('address',$user->address) }}" />
                                        </div>
                                        @unless ($regionAssigned)
                                        <div class="field full">
                                            <label>Wilayah RT/RW *</label>
                                            @if ($rtAreas->isNotEmpty())
                                            <select class="control" name="rt_id" required>
                                                <option value="">Pilih wilayah tempat tinggal</option>
                                                @foreach ($rtAreas as $rtArea)
                                                <option value="{{ $rtArea->id }}" @selected((string) old('rt_id') === (string) $rtArea->id)>
                                                    RT {{ $rtArea->rt_number }} / RW {{ $rtArea->rw_number }} — {{ $rtArea->name }}
                                                </option>
                                                @endforeach
                                            </select>
                                            <small class="help">Pilih wilayah yang benar. Data profil dan RT/RW akan disimpan langsung.</small>
                                            @else
                                            <div class="callout">Belum ada wilayah RT/RW terdaftar untuk dipilih. Hubungi pengurus untuk mendaftarkan wilayah terlebih dahulu.</div>
                                            @endif
                                        </div>
                                        @endunless
                                        @if ($regionAssigned)
                                        <div class="field full">
                                            <label>Alasan perubahan *</label
                                            ><textarea class="control area" name="alasan" required maxlength="1500"></textarea
                                            ><small class="help">Pengurus RT/RW akan meninjau dan menyetujui perubahan.</small>
                                        </div>
                                        @endif
                                    </div>
                                    <button class="btn" style="margin-top: 13px" @disabled(!$regionAssigned && $rtAreas->isEmpty())>
                                        {{ $regionAssigned ? 'Ajukan perubahan ke RT' : 'Simpan profil dan wilayah' }}
                                    </button>
                                </form>
                            </div>
                        </div>
                        <div class="panel">
                            <div class="panel-head">
                                <div>
                                    <h2>Riwayat perubahan data</h2>
                                    <p>Status persetujuan pengurus</p>
                                </div>
                            </div>
                            <div class="table-wrap">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Diajukan</th>
                                            <th>Perubahan</th>
                                            <th>Status</th>
                                            <th>Catatan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($changes as $change)
                                        <tr>
                                            <td>{{ $change->created_at->format('d M Y') }}</td>
                                            <td>{{ implode(', ',array_map(fn($key)=>['name'=>'Nama','email'=>'Email','nik'=>'NIK','no_kk'=>'No. KK','status_tinggal'=>'Status tinggal','phone'=>'Telepon','address'=>'Alamat'][$key]??$key,array_keys($change->kolom_diminta))) }}</td>
                                            <td><span class="pill {{ $change->status==='approved'?'':($change->status==='rejected'?'red':'amber') }}">{{ ['pending'=>'Menunggu RT/RW','approved'=>'Disetujui','rejected'=>'Ditolak'][$change->status] ?? $change->status }}</span></td>
                                            <td>{{ $change->catatan_peninjauan ?: $change->alasan }}</td>
                                        </tr>
                                        @empty
                                        <tr>
                                            <td colspan="4" class="empty">Belum ada pengajuan perubahan.</td>
                                        </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </section>
