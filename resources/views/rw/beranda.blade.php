<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width,initial-scale=1" />
        <meta name="theme-color" content="#f2f5f1" />
        <title>Dashboard RW · SIWARGA</title>
        <link rel="preconnect" href="https://fonts.googleapis.com" />
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
        <link
            href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap"
            rel="stylesheet"
        />
        <link rel="stylesheet" href="{{ asset('css/rw-dashboard.css') }}" />
        <link rel="stylesheet" href="{{ asset('css/dashboard-enhancements.css') }}" />
        <link rel="stylesheet" href="{{ asset('css/siwagra-theme.css') }}" />
    </head>
    <body>
        <aside class="sidebar">
            <div class="brand">
                <div class="mark">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none">
                        <path
                            d="M3 10.5 12 3l9 7.5M5.5 9v11h13V9M9 20v-6h6v6M3 20h18"
                            stroke="#d1ecd3"
                            stroke-width="1.7"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                    </svg>
                </div>
                <div class="brandcopy">
                    <b>SIWAR<span>GA</span></b
                    ><small>RUANG PENGURUS RW</small>
                </div>
            </div>
            <div class="label">MENU UTAMA</div>
            <nav class="nav">
                <button class="active" data-target="ringkasan"><span>◫</span><span>Ringkasan</span></button>
                <div class="label">WILAYAH</div>
                <button data-target="warga"><span>♧</span><span>Data Warga &amp; RT</span></button>
                <div class="label">PELAYANAN RW</div>
                <button data-target="keuangan">
                    <span>＄</span>
                    <span>Keuangan &amp; Iuran</span>
                    </button>
                <button data-target="surat"><span>▤</span><span>Verifikasi Surat</span></button
                ><button data-target="kasus"><span>◉</span><span>Laporan &amp; Tamu</span></button
                ><button data-target="cctv"><span>◉</span><span>Live CCTV</span></button
                ><button data-target="informasi"><span>▧</span><span>Informasi</span></button
                ><button data-target="galeri"><span>▣</span><span>Galeri</span></button>
            </nav>
            <div class="bottom">
                <div class="person">
                    <div class="avatar">{{ strtoupper(substr(auth()->user()->name,0,1)) }}</div>
                    <div class="personcopy"><b>{{ auth()->user()->name }}</b><small>Pengurus RW {{ $rwNumber ?: '—' }}</small></div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf<button class="logout"><span>↪</span><span>Keluar</span></button>
                </form>
            </div>
        </aside>
        <main class="main">
            <header class="top">
                <div class="crumb">SIWARGA <span style="margin: 0 8px; color: #c5cdc6">/</span><b id="crumb">Ringkasan</b></div>
                <div class="online"><i class="dot"></i> Wilayah RW {{ $rwNumber ?: 'Belum diatur' }}</div>
            </header>
            <div class="wrap">
                @if(session('success'))
                <div class="notice success">{{ session('success') }}</div>
                @endif @if($errors->any())
                <div class="notice error">{{ $errors->first() }}</div>
                @endif
                <div style="display: flex; justify-content: flex-end; margin: -5px 0 12px">
                    <button class="btn light" data-jump="profil">Pengajuan perubahan data ({{ $profileChanges->count() }})</button>
                </div>
                @include('rw.bagian.ringkasan')

                @include('rw.bagian.warga')

                @include('rw.bagian.keuangan')

                @include('rw.bagian.surat')

                @include('rw.bagian.kasus')

                @include('rw.bagian.cctv')
                @include('komponen.bagian-riwayat-kamera')

                @include('rw.bagian.informasi')

                @include('rw.bagian.galeri')
                @include('rw.bagian.profil')
            </div>
        </main>

        <dialog class="modal" id="entry-modal">
            <form method="POST" action="{{ route('rw.finance.store') }}">
                @csrf
                <div class="modal-head">
                    <h2>Catat transaksi</h2>
                    <button type="button" onclick="closeModal('entry-modal')">×</button>
                </div>
                <div class="modal-body">
                    <div class="formgrid">
                        <div class="field">
                            <label>Jenis transaksi</label
                            ><select class="control" name="jenis_transaksi" id="entry-type">
                                <option value="iuran">Pembayaran iuran</option>
                                <option value="pemasukan">Pemasukan kas</option>
                                <option value="pengeluaran">Pengeluaran kas</option>
                            </select>
                        </div>
                        <div class="field">
                            <label>Nominal (Rupiah) *</label><input class="control" type="number" name="jumlah" min="1" required />
                        </div>
                        <div class="field full">
                            <label>Keterangan *</label><input class="control" name="judul" maxlength="160" required />
                        </div>
                        <div class="field" id="resident-select">
                            <label>Warga pembayar *</label
                            ><select class="control" name="warga_id">
                                <option value="">Pilih warga</option>
                                @foreach($warga as $resident)
                                <option value="{{ $resident->id }}">{{ $resident->name }} · RT {{ $resident->rt_number }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label>Periode</label><input class="control" name="periode" placeholder="Contoh: November 2026" />
                        </div>
                        <div class="field full"><label>Catatan</label><textarea class="control area" name="catatan"></textarea></div>
                    </div>
                </div>
                <div class="modal-foot">
                    <button type="button" class="btn light" onclick="closeModal('entry-modal')">Batal</button
                    ><button class="btn">Simpan transaksi</button>
                </div>
            </form>
        </dialog>

        <dialog class="modal" id="edit-dues-program-modal">
            <form method="POST" id="edit-dues-program-form" action="">
                @csrf
                @method('PATCH')
                <div class="modal-head">
                    <h2>Edit program iuran</h2>
                    <button type="button" onclick="closeModal('edit-dues-program-modal')">×</button>
                </div>
                <div class="modal-body">
                    <div class="formgrid">
                        <div class="field full"><label>Nama program *</label><input class="control" id="edit-dues-title" name="judul" maxlength="160" required /></div>
                        <div class="field full"><label>Tujuan / keterangan *</label><textarea class="control area" id="edit-dues-description" name="deskripsi" maxlength="2000" required></textarea></div>
                        <div class="field full"><label>Nominal iuran per warga (Rp) *</label><input class="control" type="number" id="edit-dues-amount" name="jumlah" min="1" max="1000000000" required /><small class="modal-help" id="edit-dues-amount-help"></small></div>
                    </div>
                </div>
                <div class="modal-foot"><button type="button" class="btn light" onclick="closeModal('edit-dues-program-modal')">Batal</button><button class="btn">Simpan perubahan</button></div>
            </form>
        </dialog>

        <dialog class="modal" id="guest-modal">
            <form method="POST" action="{{ route('rw.cases.guest') }}">
                @csrf
                <div class="modal-head">
                    <h2>Catat tamu wajib lapor</h2>
                    <button type="button" onclick="closeModal('guest-modal')">×</button>
                </div>
                <div class="modal-body">
                    <div class="formgrid">
                        <div class="field"><label>Nama tamu *</label><input class="control" name="nama_tamu" required /></div>
                        <div class="field"><label>NIK / identitas</label><input class="control" name="nomor_identitas_tamu" /></div>
                        <div class="field full">
                            <label>Alamat tujuan / warga yang dikunjungi *</label
                            ><input class="control" name="tujuan_tamu" required />
                        </div>
                        <div class="field full"><label>Lokasi tinggal sementara</label><input class="control" name="lokasi" /></div>
                        <div class="field full"><label>Catatan</label><textarea class="control area" name="deskripsi"></textarea></div>
                    </div>
                </div>
                <div class="modal-foot">
                    <button type="button" class="btn light" onclick="closeModal('guest-modal')">Batal</button
                    ><button class="btn">Simpan tamu</button>
                </div>
            </form>
        </dialog>

        <dialog class="modal" id="post-modal">
            <form method="POST" id="post-form" enctype="multipart/form-data" action="{{ route('rw.posts.store') }}">
                @csrf<input type="hidden" name="_method" id="post-method" value="POST" />
                <div class="modal-head">
                    <h2 id="post-heading">Buat informasi</h2>
                    <button type="button" onclick="closeModal('post-modal')">×</button>
                </div>
                <div class="modal-body">
                    <div class="formgrid">
                        <div class="field">
                            <label>Jenis konten</label
                            ><select class="control" name="jenis" id="post-type">
                                <option value="announcement">Pengumuman</option>
                                <option value="schedule">Jadwal</option>
                                <option value="photo">Galeri foto</option>
                            </select>
                        </div>
                        <div class="field">
                            <label>Tanggal publikasi</label
                            ><input class="control" name="diterbitkan_pada" id="post-date" type="datetime-local" />
                        </div>
                        <div class="field full"><label>Judul *</label><input class="control" name="judul" id="post-title" required /></div>
                        <div class="field full">
                            <label>Isi informasi</label><textarea class="control area" name="isi" id="post-body"></textarea>
                        </div>
                        <div class="field full">
                            <label>Foto</label><input class="control" name="image" type="file" accept="image/*" /><small
                                style="font-size: 8px; color: #8a968d"
                                >Maksimal 5 MB. Foto baru akan menggantikan foto lama.</small
                            >
                        </div>
                        <div class="field full" id="urgent-field">
                            <label style="display: flex; align-items: center; gap: 7px"
                                ><input type="checkbox" name="mendesak" value="1" id="post-urgent" /> Tandai penting / darurat (perlu
                                persetujuan RW)</label
                            >
                        </div>
                    </div>
                </div>
                <div class="modal-foot">
                    <button type="button" class="btn light" onclick="closeModal('post-modal')">Batal</button
                    ><button class="btn">Simpan konten</button>
                </div>
            </form>
        </dialog>

        <dialog class="modal" id="dues-program-modal">
            <form method="POST" action="{{ route('rw.dues-programs.store') }}">
                @csrf
                <div class="modal-head">
                    <h2>Buat program iuran RW {{ $rwNumber }}</h2>
                    <button type="button" onclick="closeModal('dues-program-modal')">×</button>
                </div>
                <div class="modal-body">
                    <div class="formgrid">
                        <div class="field full">
                            <label>Nama program *</label>
                            <input class="control" name="judul" maxlength="160" placeholder="Contoh: Iuran pembangunan jembatan" required />
                        </div>
                        <div class="field full">
                            <label>Tujuan / keterangan *</label>
                            <textarea class="control area" name="deskripsi" maxlength="2000" required></textarea>
                        </div>
                        <div class="field full">
                            <label>Jenis nominal *</label>
                            <select class="control" name="amount_mode" required>
                                <option value="fixed">Nominal tetap per warga</option>
                                <option value="voluntary">Sukarela</option>
                            </select>
                        </div>
                        <div class="field full">
                            <label>Nominal iuran per warga (Rp)</label>
                            <input class="control" type="number" name="jumlah" min="1" max="1000000000" />
                            <small class="modal-help">Wajib diisi untuk nominal tetap; kosongkan untuk program sukarela.</small>
                        </div>
                    </div>
                </div>
                <div class="modal-foot">
                    <button type="button" class="btn light" onclick="closeModal('dues-program-modal')">Batal</button>
                    <button class="btn">Terbitkan program</button>
                </div>
            </form>
        </dialog>

        <script>
            const labels = {
                ringkasan: "Ringkasan",
                warga: "Data Warga & RT",
                keuangan: "Keuangan & Iuran",
                surat: "Verifikasi Surat",
                kasus: "Laporan & Tamu",
                cctv: "Live CCTV",
                riwayat: "Riwayat Rekaman CCTV",
                informasi: "Informasi",
                galeri: "Galeri",
                profil: "Perubahan Data",
            };
            function section(n) {
                document.querySelectorAll(".section").forEach((s) => s.classList.toggle("active", s.id === "section-" + n));
                document.querySelectorAll(".nav button[data-target]").forEach((b) => b.classList.toggle("active", b.dataset.target === n));
                document.getElementById("crumb").textContent = labels[n] || "Ringkasan";
                sessionStorage.setItem("siwagra-rw-tab", n);
            }
            document.querySelectorAll(".nav button[data-target]").forEach((b) => (b.onclick = () => section(b.dataset.target)));
            document.querySelectorAll("[data-jump]").forEach((b) => (b.onclick = () => section(b.dataset.jump)));
            const initialSection = @json(session('active_section'));
            if (labels[initialSection]) section(initialSection);
            else if (labels[sessionStorage.getItem("siwagra-rw-tab")]) section(sessionStorage.getItem("siwagra-rw-tab"));
            document.querySelectorAll("[data-search]").forEach(
                (i) =>
                    (i.oninput = () => {
                        const t = document.getElementById(i.dataset.search),
                            q = i.value.toLowerCase();
                        t.querySelectorAll("tbody tr").forEach(
                            (r) => (r.style.display = r.innerText.toLowerCase().includes(q) ? "" : "none"),
                        );
                    }),
            );
            document.getElementById("info-filter").onchange = (e) =>
                document
                    .querySelectorAll(".info-card")
                    .forEach((c) => (c.style.display = e.target.value === "all" || e.target.value === c.dataset.type ? "" : "none"));
            function openModal(id) {
                document.getElementById(id).showModal();
            }
            function closeModal(id) {
                document.getElementById(id).close();
            }
            function editDuesProgram(button) {
                const form = document.getElementById("edit-dues-program-form");
                form.action = "{{ url('/rw/program-iuran') }}/" + button.dataset.program;
                document.getElementById("edit-dues-title").value = button.dataset.title;
                document.getElementById("edit-dues-description").value = button.dataset.description;
                const amount = document.getElementById("edit-dues-amount");
                amount.value = button.dataset.amount;
                amount.readOnly = button.dataset.paymentStarted === "true";
                document.getElementById("edit-dues-amount-help").textContent = amount.readOnly ? "Nominal terkunci karena pembayaran sudah dimulai." : "Nominal dapat diubah selama belum ada pembayaran yang dimulai.";
                openModal("edit-dues-program-modal");
            }
            document.getElementById("entry-type").onchange = (e) => {
                const required = e.target.value === "iuran";
                document.querySelector("#resident-select").style.display = required ? "grid" : "none";
                document.querySelector("#resident-select select").required = required;
            };
            document.querySelectorAll(".reject-letter,.reject-profil").forEach(
                (f) =>
                    (f.onsubmit = (e) => {
                        const note = prompt("Catatan penolakan:");
                        if (!note) {
                            e.preventDefault();
                            return false;
                        }
                        f.querySelector("[name=catatan_peninjauan]").value = note;
                        return true;
                    }),
            );
            function openPost(type) {
                const f = document.getElementById("post-form");
                f.reset();
                f.action = "{{ route('rw.posts.store') }}";
                document.getElementById("post-method").value = "POST";
                document.getElementById("post-type").value = type;
                document.getElementById("post-heading").textContent =
                    type === "photo" ? "Unggah foto galeri" : type === "schedule" ? "Buat jadwal" : "Buat pengumuman";
                document.getElementById("urgent-field").style.display = type === "announcement" ? "grid" : "none";
                openModal("post-modal");
            }
            function editPost(btn) {
                const p = JSON.parse(btn.dataset.post);
                openPost(p.jenis);
                const f = document.getElementById("post-form");
                f.action = "/rw/informasi/" + p.id;
                document.getElementById("post-method").value = "PUT";
                document.getElementById("post-heading").textContent = "Ubah konten";
                document.getElementById("post-title").value = p.judul;
                document.getElementById("post-body").value = p.isi || "";
                window.setPostImagePreview(p.jalur_gambar || "");
                document.getElementById("post-urgent").checked = !!p.mendesak;
                if (p.diterbitkan_pada) document.getElementById("post-date").value = p.diterbitkan_pada.slice(0, 16);
            }
        </script>
        <script src="{{ asset('js/dashboard-enhancements.js') }}"></script>
    </body>
</html>
