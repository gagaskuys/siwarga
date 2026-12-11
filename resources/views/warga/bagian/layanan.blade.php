<section class="section" id="section-layanan">
                    <div class="head">
                        <div>
                            <div class="kicker">Permohonan warga</div>
                            <h1>Surat &amp; Pengaduan</h1>
                            <p>Kirim permohonan administrasi atau sampaikan masalah lingkungan kepada RT/RW.</p>
                        </div>
                    </div>
                    <div class="grid2">
                        <div class="panel">
                            <div class="panel-head">
                                <div>
                                    <h2>Ajukan surat digital</h2>
                                    <p>RT memeriksa permohonan, RW memberi persetujuan dan tanda tangan akhir</p>
                                </div>
                            </div>
                            <div style="padding: 16px">
                                @if ($regionAssigned)
                                <form method="POST" action="{{ route('resident.letters.store') }}" id="letter-request-form">
                                    @csrf
                                    <div class="field">
                                        <label>Jenis surat</label>
                                        <select class="control" name="jenis_surat" id="letter-type" required>
                                            <option value="">Pilih jenis surat</option>
                                            @foreach (['Domisili', 'Pengantar KTP', 'Pengantar KK', 'Tidak Mampu', 'Lainnya'] as $type)
                                            <option value="{{ $type }}" @selected(old('jenis_surat') === $type)>{{ $type }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <fieldset
                                        class="formgrid letter-fields"
                                        data-letter-fields="Domisili"
                                        disabled
                                        style="border: 0; min-width: 0; padding: 0; margin: 12px 0 0; display: none"
                                    >
                                        <div class="field">
                                            <label>Status tempat tinggal *</label>
                                            <select class="control" name="details[residence_status]" required>
                                                <option value="">Pilih status</option>
                                                @foreach (['Tetap', 'Kontrak', 'Kos', 'Lainnya'] as $status)
                                                <option value="{{ $status }}" @selected(old('details.residence_status', $user->status_tinggal) === $status)>{{ $status }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="field">
                                            <label>Mulai menempati alamat *</label>
                                            <input class="control" type="date" name="details[since_date]" value="{{ old('details.since_date') }}" required />
                                        </div>
                                        <div class="field full">
                                            <label>Alamat domisili *</label>
                                            <input class="control" name="details[address]" value="{{ old('details.address', $user->address) }}" maxlength="1000" required />
                                        </div>
                                    </fieldset>
                                    <fieldset
                                        class="formgrid letter-fields"
                                        data-letter-fields="Pengantar KTP"
                                        disabled
                                        style="border: 0; min-width: 0; padding: 0; margin: 12px 0 0; display: none"
                                    >
                                        <div class="field">
                                            <label>Jenis permohonan *</label>
                                            <select class="control" name="details[application_type]" required>
                                                <option value="">Pilih jenis</option>
                                                @foreach (['Baru', 'Perubahan data', 'Hilang', 'Rusak'] as $type)
                                                <option value="{{ $type }}" @selected(old('details.application_type') === $type)>{{ $type }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="field">
                                            <label>NIK *</label>
                                            <input class="control" name="details[nik]" value="{{ old('details.nik', $user->nik) }}" maxlength="16" inputmode="numeric" required />
                                        </div>
                                        <div class="field">
                                            <label>Nomor KK *</label>
                                            <input class="control" name="details[no_kk]" value="{{ old('details.no_kk', $user->no_kk) }}" maxlength="16" inputmode="numeric" required />
                                        </div>
                                        <div class="field">
                                            <label>Tempat lahir *</label>
                                            <input class="control" name="details[birth_place]" value="{{ old('details.birth_place') }}" maxlength="100" required />
                                        </div>
                                        <div class="field">
                                            <label>Tanggal lahir *</label>
                                            <input class="control" type="date" name="details[birth_date]" value="{{ old('details.birth_date') }}" required />
                                        </div>
                                        <div class="field">
                                            <label>Jenis kelamin *</label>
                                            <select class="control" name="details[gender]" required>
                                                <option value="">Pilih jenis kelamin</option>
                                                @foreach (['Laki-laki', 'Perempuan'] as $gender)
                                                <option value="{{ $gender }}" @selected(old('details.gender') === $gender)>{{ $gender }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="field">
                                            <label>Agama *</label>
                                            <select class="control" name="details[religion]" required>
                                                <option value="">Pilih agama</option>
                                                @foreach (['Islam', 'Kristen Protestan', 'Katolik', 'Hindu', 'Buddha', 'Konghucu', 'Lainnya'] as $religion)
                                                <option value="{{ $religion }}" @selected(old('details.religion') === $religion)>{{ $religion }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="field">
                                            <label>Status perkawinan *</label>
                                            <select class="control" name="details[marital_status]" required>
                                                <option value="">Pilih status</option>
                                                @foreach (['Belum kawin', 'Kawin', 'Cerai hidup', 'Cerai mati'] as $status)
                                                <option value="{{ $status }}" @selected(old('details.marital_status') === $status)>{{ $status }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="field">
                                            <label>Pekerjaan *</label>
                                            <input class="control" name="details[occupation]" value="{{ old('details.occupation') }}" maxlength="120" required />
                                        </div>
                                        <div class="field full">
                                            <label>Alamat sesuai pengajuan *</label>
                                            <input class="control" name="details[address]" value="{{ old('details.address', $user->address) }}" maxlength="1000" required />
                                        </div>
                                    </fieldset>
                                    <fieldset
                                        class="formgrid letter-fields"
                                        data-letter-fields="Pengantar KK"
                                        disabled
                                        style="border: 0; min-width: 0; padding: 0; margin: 12px 0 0; display: none"
                                    >
                                        <div class="field">
                                            <label>Jenis permohonan *</label>
                                            <select class="control" name="details[application_type]" required>
                                                <option value="">Pilih jenis</option>
                                                @foreach (['Baru', 'Perubahan data', 'Hilang', 'Rusak'] as $type)
                                                <option value="{{ $type }}" @selected(old('details.application_type') === $type)>{{ $type }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="field">
                                            <label>Nomor KK (jika ada)</label>
                                            <input class="control" name="details[no_kk]" value="{{ old('details.no_kk', $user->no_kk) }}" maxlength="16" inputmode="numeric" />
                                        </div>
                                        <div class="field">
                                            <label>Nama kepala keluarga *</label>
                                            <input class="control" name="details[family_head_name]" value="{{ old('details.family_head_name', $user->name) }}" maxlength="120" required />
                                        </div>
                                        <div class="field full">
                                            <label>Anggota keluarga *</label>
                                            <textarea
                                                class="control area"
                                                name="details[family_members]"
                                                maxlength="3000"
                                                placeholder="Tuliskan nama, NIK, dan hubungan keluarga setiap anggota."
                                                required
                                            >{{ old('details.family_members') }}</textarea>
                                        </div>
                                        <div class="field full">
                                            <label>Alamat *</label>
                                            <input class="control" name="details[address]" value="{{ old('details.address', $user->address) }}" maxlength="1000" required />
                                        </div>
                                    </fieldset>
                                    <fieldset
                                        class="formgrid letter-fields"
                                        data-letter-fields="Tidak Mampu"
                                        disabled
                                        style="border: 0; min-width: 0; padding: 0; margin: 12px 0 0; display: none"
                                    >
                                        <div class="field">
                                            <label>Pekerjaan *</label>
                                            <input class="control" name="details[occupation]" value="{{ old('details.occupation') }}" maxlength="120" required />
                                        </div>
                                        <div class="field">
                                            <label>Penghasilan per bulan (Rp) *</label>
                                            <input class="control" type="number" name="details[monthly_income]" value="{{ old('details.monthly_income') }}" min="0" max="1000000000" required />
                                        </div>
                                        <div class="field">
                                            <label>Jumlah tanggungan *</label>
                                            <input class="control" type="number" name="details[dependents]" value="{{ old('details.dependents') }}" min="0" max="30" required />
                                        </div>
                                        <div class="field full">
                                            <label>Keterangan kondisi ekonomi *</label>
                                            <textarea class="control area" name="details[explanation]" maxlength="1500" required>{{ old('details.explanation') }}</textarea>
                                        </div>
                                    </fieldset>
                                    <fieldset
                                        class="formgrid letter-fields"
                                        data-letter-fields="Lainnya"
                                        disabled
                                        style="border: 0; min-width: 0; padding: 0; margin: 12px 0 0; display: none"
                                    >
                                        <div class="field full">
                                            <label>Jenis surat yang dibutuhkan *</label>
                                            <input class="control" name="details[other_type]" value="{{ old('details.other_type') }}" maxlength="120" required />
                                        </div>
                                        <div class="field full">
                                            <label>Rincian data / keterangan permohonan *</label>
                                            <textarea class="control area" name="details[description]" maxlength="3000" required>{{ old('details.description') }}</textarea>
                                        </div>
                                    </fieldset>
                                    <div class="field" style="margin-top: 10px">
                                        <label>Keperluan / tujuan penggunaan surat *</label>
                                        <textarea class="control area" name="keperluan" maxlength="2000" required>{{ old('keperluan') }}</textarea>
                                    </div>
                                    <button class="btn" style="margin-top: 11px">Kirim pengajuan surat</button>
                                </form>
                                @else
                                <div class="callout">Pengajuan surat tersedia setelah Anda memilih wilayah RT/RW melalui menu Profil Saya.</div>
                                @endif
                            </div>
                        </div>
                        <div class="panel">
                            <div class="panel-head">
                                <div>
                                    <h2>Buat pengaduan</h2>
                                    <p>Pengaduan akan diteruskan kepada pengurus wilayah</p>
                                </div>
                            </div>
                            <div style="padding: 16px">
                                @if ($regionAssigned)
                                <form method="POST" action="{{ route('resident.cases.store') }}">
                                    @csrf
                                    <div class="field">
                                        <label>Judul pengaduan</label><input class="control" name="judul" maxlength="180" required />
                                    </div>
                                    <div class="formgrid" style="margin-top: 10px">
                                        <div class="field">
                                            <label>Urgensi</label
                                            ><select class="control" name="tingkat_keparahan">
                                                <option value="normal">Normal</option>
                                                <option value="penting">Penting</option>
                                                <option value="darurat">Darurat</option>
                                            </select>
                                        </div>
                                        <div class="field"><label>Lokasi</label><input class="control" name="lokasi" /></div>
                                    </div>
                                    <div class="field" style="margin-top: 10px">
                                        <label>Rincian</label><textarea class="control area" name="deskripsi" required></textarea>
                                    </div>
                                    <button class="btn" style="margin-top: 11px">Kirim pengaduan</button>
                                </form>
                                @else
                                <div class="callout">Pengaduan tersedia setelah Anda memilih wilayah RT/RW melalui menu Profil Saya.</div>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <h2>Status pengajuan surat</h2>
                                <p>Lacak proses pemeriksaan</p>
                            </div>
                        </div>
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Jenis surat</th>
                                        <th>Keperluan</th>
                                        <th>Tanggal</th>
                                        <th>Status</th>
                                        <th>Dokumen</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($letters as $letter)
                                    <tr>
                                        <td><strong>{{ $letter->jenis_surat }}</strong></td>
                                        <td>
                                            {{ \Illuminate\Support\Str::limit($letter->keperluan,80) }}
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
                                            <span class="pill {{ $letter->status==='approved'?'':($letter->status==='rejected'?'red':'amber') }}">{{ ['pending'=>'Menunggu verifikasi RT','verified_rt'=>'Menunggu persetujuan RW','approved'=>'Disetujui','rejected'=>'Perlu perbaikan / ditolak'][$letter->status] ?? $letter->status }}</span
                                            >@if($letter->catatan_peninjauan)<small>{{ $letter->catatan_peninjauan }}</small>@endif
                                        </td>
                                        <td>
                                            @if($letter->status==='approved')<a class="btn light tiny" target="_blank" href="{{ route('rw.letters.print',$letter) }}"
                                                >Buka / simpan PDF</a
                                            >@else—@endif
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="5" class="empty">Belum ada pengajuan surat.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="panel">
                        <div class="panel-head">
                            <div>
                                <h2>Status pengaduan</h2>
                                <p>Perkembangan laporan lingkungan Anda</p>
                            </div>
                        </div>
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Pengaduan</th>
                                        <th>Tanggal</th>
                                        <th>Status</th>
                                        <th>Catatan pengurus</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($cases->where('jenis_kasus','pengaduan') as $case)
                                    <tr>
                                        <td><strong>{{ $case->judul }}</strong><small>{{ $case->lokasi ?: 'Lokasi belum diisi' }}</small></td>
                                        <td>{{ $case->created_at->format('d M Y') }}</td>
                                        <td><span class="pill {{ $case->status==='resolved'?'':'amber' }}">{{ ['open'=>'Baru diterima','follow_up'=>'Ditindaklanjuti RT','escalated'=>'Dieskalasikan ke RW','resolved'=>'Selesai'][$case->status] ?? $case->status }}</span></td>
                                        <td>{{ $case->catatan_penanganan ?: '—' }}</td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="4" class="empty">Belum ada pengaduan.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>
                <script>
                    (() => {
                        const form = document.getElementById("letter-request-form");
                        const typeSelect = document.getElementById("letter-type");
                        if (!form || !typeSelect) return;

                        const syncFields = () => {
                            form.querySelectorAll("[data-letter-fields]").forEach((section) => {
                                const active = section.dataset.letterFields === typeSelect.value;
                                section.disabled = !active;
                                section.style.display = active ? "grid" : "none";
                            });
                        };

                        typeSelect.addEventListener("change", syncFields);
                        syncFields();
                    })();
                </script>
