<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <meta name="theme-color" content="#f4f6f3" />
        <title>Dashboard Admin · SIWARGA</title>
        <link rel="preconnect" href="https://fonts.googleapis.com" />
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
        <link
            href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap"
            rel="stylesheet"
        />
        <link rel="stylesheet" href="{{ asset('css/admin-dashboard.css') }}" />
        <link rel="stylesheet" href="{{ asset('css/dashboard-enhancements.css') }}" />
        <link rel="stylesheet" href="{{ asset('css/siwagra-theme.css') }}" />
    </head>
    <body>
        <div class="app">
            <aside class="sidebar">
                <div class="brand">
                    <div class="brand-mark">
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
                    <div class="brand-copy">
                        <strong>SIWAR<span>GA</span></strong
                        ><small>ADMIN CONSOLE</small>
                    </div>
                </div>
                <div class="nav-label">MENU UTAMA</div>
                <nav class="nav">
                    <button class="active" data-target="ringkasan">@include('pengelola.potongan.ikon', ['name' => 'ringkasan'])<span>Ringkasan</span></button>
                    <div class="nav-label">DATA WILAYAH</div>
                    <button data-target="rw">@include('pengelola.potongan.ikon', ['name' => 'rw'])<span>Data RW</span></button>
                    <button data-target="rt">@include('pengelola.potongan.ikon', ['name' => 'rt'])<span>Data RT</span></button>
                    <button data-target="warga">@include('pengelola.potongan.ikon', ['name' => 'warga'])<span>Warga &amp; KK</span></button>
                    <div class="nav-label">LAYANAN LINGKUNGAN</div>
                    <button data-target="cctv">@include('pengelola.potongan.ikon', ['name' => 'camera'])<span>CCTV &amp; Pemantauan</span></button>
                    <button data-target="informasi">@include('pengelola.potongan.ikon', ['name' => 'content'])<span>Informasi</span></button>
                    <button data-target="galeri">@include('pengelola.potongan.ikon', ['name' => 'gallery'])<span>Galeri</span></button>
                </nav>
                <div class="side-bottom">
                    <div class="profil">
                        <div class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
                        <div class="profil-copy"><b>{{ auth()->user()->name }}</b><small>Administrator</small></div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf<button class="logout" type="submit">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none">
                                <path
                                    d="M10 17l5-5-5-5m5 5H3m9-9h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"
                                    stroke="currentColor"
                                    stroke-width="1.6"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                /></svg
                            ><span>Keluar</span>
                        </button>
                    </form>
                </div>
            </aside>
            <main class="main">
                <header class="topbar">
                    <div class="crumb">SIWARGA <span style="margin: 0 8px; color: #c2c9c3">/</span> <b id="crumb-label">Ringkasan</b></div>
                    <div class="top-right">
                        <span class="online"><i></i> Sistem aktif</span>
                        <div class="top-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
                    </div>
                </header>
                <div class="content">
                    @if (session('success'))
                    <div class="notice success">{{ session('success') }}</div>
                    @endif @if ($errors->any())
                    <div class="notice error">{{ $errors->first() }}</div>
                    @endif
                    @include('pengelola.bagian.ringkasan')
                    @include('pengelola.bagian.peran', ['role' => 'rw', 'title' => 'Data RW'])
                    @include('pengelola.bagian.peran', ['role' => 'rt', 'title' => 'Data RT'])
                    @include('pengelola.bagian.peran', ['role' => 'warga', 'title' => 'Data Warga & KK'])
                    @include('pengelola.bagian.cctv')
                    @include('pengelola.bagian.informasi')
                    @include('pengelola.bagian.galeri')
                </div>
            </main>
        </div>

        <dialog class="modal" id="member-modal">
            <form method="POST" id="member-form" action="{{ route('admin.members.store') }}">
                <input type="hidden" name="_token" value="{{ csrf_token() }}" /><input
                    type="hidden"
                    name="_method"
                    id="member-method"
                    value="POST"
                /><input type="hidden" name="role" id="member-role" />
                <div class="modal-head">
                    <h2 id="member-title">Tambah data</h2>
                    <button type="button" onclick="closeModal('member-modal')">×</button>
                </div>
                <div class="modal-body">
                    <div class="form-grid">
                        <div class="form-field">
                            <label>Nama lengkap *</label><input class="control" name="name" id="m-name" required />
                        </div>
                        <div class="form-field">
                            <label>Email *</label><input class="control" type="email" name="email" id="m-email" required />
                        </div>
                        <div class="form-field" id="password-field">
                            <label>Kata sandi *</label
                            ><input class="control" type="password" name="password" id="m-password" minlength="6" /><span class="help"
                                >Minimal 6 karakter. Kosongkan saat mengubah data.</span
                            >
                        </div>
                        <div class="form-field"><label>No. telepon</label><input class="control" name="phone" id="m-phone" /></div>
                        <div class="form-field full">
                            <label>Alamat / wilayah</label
                            ><input class="control" name="address" id="m-address" placeholder="Alamat atau nama lingkungan" />
                        </div>
                        <div class="form-field rw-only-field">
                            <label>Nomor RW *</label><input class="control" name="rw_number" id="m-rw_admin" maxlength="3" />
                        </div>
                        <div class="form-field warga-field">
                            <label>NIK (16 digit)</label><input class="control" name="nik" id="m-nik" inputmode="numeric" maxlength="16" />
                        </div>
                        <div class="form-field warga-field">
                            <label>No. KK (16 digit)</label
                            ><input class="control" name="no_kk" id="m-no_kk" inputmode="numeric" maxlength="16" />
                        </div>
                        <div class="form-field warga-field">
                            <label>Status tinggal</label
                            ><select class="control" name="status_tinggal" id="m-status_tinggal">
                                <option value="">Pilih status</option>
                                <option>Tetap</option>
                                <option>Kontrak</option>
                                <option>Kos</option>
                                <option>Lainnya</option>
                            </select>
                        </div>
                        <div class="form-field wilayah-field">
                            <label>Nomor RT *</label><input class="control" name="rt_number" id="m-rt_number" maxlength="3" />
                        </div>
                        <div class="form-field wilayah-field">
                            <label>Nomor RW *</label><input class="control" name="rw_number" id="m-rw_number" maxlength="3" />
                        </div>
                    </div>
                </div>
                <div class="modal-foot">
                    <button type="button" class="btn secondary" onclick="closeModal('member-modal')">Batal</button
                    ><button class="btn">Simpan data</button>
                </div>
            </form>
        </dialog>

        <dialog class="modal" id="camera-modal">
            <form method="POST" id="camera-form" action="{{ route('admin.cameras.store') }}">
                <input type="hidden" name="_token" value="{{ csrf_token() }}" /><input
                    type="hidden"
                    name="_method"
                    id="camera-method"
                    value="POST"
                />
                <div class="modal-head">
                    <h2 id="camera-title">Tambah kamera</h2>
                    <button type="button" onclick="closeModal('camera-modal')">×</button>
                </div>
                <div class="modal-body">
                    <div class="form-grid">
                        <div class="form-field"><label>Nama kamera *</label><input class="control" name="nama" id="c-nama" required /></div>
                        <div class="form-field">
                            <label>Lokasi *</label><input class="control" name="lokasi" id="c-lokasi" required />
                        </div>
                        <div class="form-field full">
                            <label>URL stream / embed</label
                            ><input class="control" type="url" name="url_aliran" id="c-url_aliran" placeholder="http://192.168.0.140:8080/video" /><small>Gunakan HLS (.m3u8), URL embed, video, atau snapshot HTTP. RTSP perlu dikonversi ke HLS/WebRTC oleh server streaming.</small><span
                                class="help"
                                >IP Webcam: masukkan URL MJPEG, biasanya http://IP-HP:8080/video. Server IP Webcam harus aktif, HP dan
                                perangkat yang membuka SIWARGA harus berada di jaringan yang sama. Jika SIWARGA dibuka melalui HTTPS,
                                browser dapat memblokir stream HTTP kamera.</span
                            >
                        </div>
                        <div class="form-field">
                            <label>Hak akses</label
                            ><select class="control" name="peran_akses" id="c-peran_akses">
                                <option value="all">Semua peran</option>
                                <option value="admin">Admin saja</option>
                                <option value="rw">RW</option>
                                <option value="rt">RT</option>
                                <option value="warga">Warga</option>
                            </select>
                        </div>
                        <div class="form-field">
                            <label>Status kamera</label
                            ><select class="control" name="aktif" id="c-aktif">
                                <option value="1">Aktif</option>
                                <option value="0">Nonaktif</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-foot">
                    <button type="button" class="btn secondary" onclick="closeModal('camera-modal')">Batal</button
                    ><button class="btn">Simpan kamera</button>
                </div>
            </form>
        </dialog>

        <dialog class="modal" id="camera-recording-modal">
            <form method="POST" id="camera-recording-form" action="{{ route('admin.cameras.recordings.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="modal-head">
                    <h2>Unggah riwayat video CCTV</h2>
                    <button type="button" onclick="closeModal('camera-recording-modal')">×</button>
                </div>
                <div class="modal-body">
                    <div class="formgrid">
                        <div class="form-field full">
                            <label>Kamera *</label>
                            <select class="control" name="kamera_id" id="camera-recording-camera" required>
                                <option value="">Pilih kamera</option>
                                @foreach($cameras as $camera)
                                <option value="{{ $camera->id }}">{{ $camera->nama }} · {{ $camera->lokasi }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-field full"><label>Judul rekaman *</label><input class="control" name="judul" maxlength="160" required placeholder="Contoh: Rekaman gerbang pagi" /></div>
                        <div class="form-field full"><label>Waktu rekaman *</label><input class="control" type="datetime-local" name="direkam_pada" value="{{ now()->format('Y-m-d\\TH:i') }}" required /></div>
                        <div class="form-field full"><label>File video (MP4, WebM, MOV) *</label><input class="control" type="file" name="video" accept="video/mp4,video/webm,video/quicktime" required /><small>Unggah video yang direkam dari aplikasi IP Webcam atau perangkat CCTV.</small></div>
                    </div>
                </div>
                <div class="modal-foot"><button type="button" class="btn secondary" onclick="closeModal('camera-recording-modal')">Batal</button><button class="btn">Simpan video</button></div>
            </form>
        </dialog>

        <dialog class="modal" id="edit-camera-recording-modal">
            <form method="POST" id="edit-camera-recording-form" action="">
                @csrf
                @method('PATCH')
                <div class="modal-head">
                    <h2>Edit riwayat video</h2>
                    <button type="button" onclick="closeModal('edit-camera-recording-modal')">×</button>
                </div>
                <div class="modal-body">
                    <div class="formgrid">
                        <div class="form-field full">
                            <label>Kamera *</label>
                            <select class="control" id="edit-recording-camera" name="kamera_id" required>
                                @foreach($cameras as $camera)
                                <option value="{{ $camera->id }}">{{ $camera->nama }} · {{ $camera->lokasi }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-field full"><label>Judul rekaman *</label><input class="control" id="edit-recording-title" name="judul" maxlength="160" required /></div>
                        <div class="form-field full"><label>Waktu rekaman *</label><input class="control" type="datetime-local" id="edit-recording-at" name="direkam_pada" required /></div>
                    </div>
                </div>
                <div class="modal-foot"><button type="button" class="btn secondary" onclick="closeModal('edit-camera-recording-modal')">Batal</button><button class="btn">Simpan perubahan</button></div>
            </form>
        </dialog>

        <dialog class="modal" id="post-modal">
            <form method="POST" id="post-form" enctype="multipart/form-data" action="{{ route('admin.posts.store') }}">
                <input type="hidden" name="_token" value="{{ csrf_token() }}" /><input
                    type="hidden"
                    name="_method"
                    id="post-method"
                    value="POST"
                />
                <div class="modal-head">
                    <h2 id="post-title">Buat informasi</h2>
                    <button type="button" onclick="closeModal('post-modal')">×</button>
                </div>
                <div class="modal-body">
                    <div class="form-grid">
                        <div class="form-field">
                            <label>Jenis konten</label
                            ><select class="control" name="jenis" id="p-type">
                                <option value="announcement">Pengumuman</option>
                                <option value="schedule">Jadwal kegiatan</option>
                                <option value="photo">Arsip foto</option>
                            </select>
                        </div>
                        <div class="form-field">
                            <label>Tanggal publikasi</label
                            ><input class="control" type="datetime-local" name="diterbitkan_pada" id="p-published_at" />
                        </div>
                        <div class="form-field full">
                            <label>Judul *</label><input class="control" name="judul" id="p-title" required maxlength="180" />
                        </div>
                        <div class="form-field full">
                            <label>Deskripsi / informasi</label><textarea class="control textarea" name="isi" id="p-body"></textarea>
                        </div>
                        <div class="form-field full">
                            <label>Foto / lampiran gambar</label><input class="control" type="file" name="image" accept="image/*" /><span
                                class="help"
                                >Format gambar, maksimal 5 MB. Gambar baru menggantikan gambar lama.</span
                            >
                        </div>
                    </div>
                </div>
                <div class="modal-foot">
                    <button type="button" class="btn secondary" onclick="closeModal('post-modal')">Batal</button
                    ><button class="btn">Simpan</button>
                </div>
            </form>
        </dialog>

        <script>
            const sections = {
                ringkasan: "Ringkasan",
                rw: "Data RW",
                rt: "Data RT",
                warga: "Warga & KK",
                cctv: "CCTV & Pemantauan",
                informasi: "Informasi & Jadwal",
                galeri: "Galeri",
            };
            function showSection(name) {
                document.querySelectorAll(".section").forEach((s) => s.classList.toggle("active", s.id === "section-" + name));
                document
                    .querySelectorAll(".nav button[data-target]")
                    .forEach((b) => b.classList.toggle("active", b.dataset.target === name));
                document.getElementById("crumb-label").textContent = sections[name] || "Ringkasan";
            }
            document
                .querySelectorAll(".nav button[data-target]")
                .forEach((b) => b.addEventListener("click", () => showSection(b.dataset.target)));
            const initialSection = @json(session('active_section', 'ringkasan'));
            showSection(initialSection);
            document.querySelectorAll("[data-jump]").forEach((b) => b.addEventListener("click", () => showSection(b.dataset.jump)));
            document.querySelectorAll("[data-search]").forEach((i) =>
                i.addEventListener("input", () => {
                    const table = document.getElementById(i.dataset.search);
                    const q = i.value.toLowerCase();
                    table
                        .querySelectorAll("tbody tr")
                        .forEach((row) => (row.style.display = row.innerText.toLowerCase().includes(q) ? "" : "none"));
                }),
            );
            document
                .getElementById("info-filter")
                .addEventListener("change", (e) =>
                    document
                        .querySelectorAll(".info-card")
                        .forEach((c) => (c.style.display = e.target.value === "all" || c.dataset.type === e.target.value ? "" : "none")),
                );
            function closeModal(id) {
                document.getElementById(id).close();
            }
            function openMember(role) {
                const form = document.getElementById("member-form");
                form.reset();
                form.action = "{{ route('admin.members.store') }}";
                document.getElementById("member-method").value = "POST";
                document.getElementById("member-role").value = role;
                document.getElementById("member-title").textContent = "Tambah " + role.toUpperCase();
                document.getElementById("m-password").value = "123456";
                document.getElementById("m-password").required = false;
                document.getElementById("password-field").style.display = "none";
                document.querySelectorAll(".warga-field").forEach((x) => (x.style.display = role === "warga" ? "grid" : "none"));
                document.querySelectorAll(".wilayah-field").forEach((x) => {
                    x.style.display = role === "rt" || role === "warga" ? "grid" : "none";
                    x.querySelectorAll("input,select").forEach((input) => {
                        input.disabled = role === "rw";
                        input.required = role === "rt" || role === "warga";
                    });
                });
                document.querySelectorAll(".rw-only-field").forEach((x) => {
                    x.style.display = role === "rw" ? "grid" : "none";
                    x.querySelectorAll("input").forEach((input) => (input.disabled = role !== "rw"));
                });
                document.getElementById("m-rw_admin").required = role === "rw";
                document.getElementById("member-modal").showModal();
            }
            function editMember(button) {
                const m = JSON.parse(button.dataset.member);
                openMember(m.role);
                const form = document.getElementById("member-form");
                form.action = "/admin/members/" + m.id;
                document.getElementById("member-method").value = "PUT";
                document.getElementById("member-title").textContent = "Ubah data " + m.role.toUpperCase();
                document.getElementById("m-password").required = false;
                document.getElementById("password-field").style.display = "none";
                for (const key of [
                    "name",
                    "email",
                    "phone",
                    "address",
                    "nik",
                    "no_kk",
                    "status_tinggal",
                    "rt_number",
                    "rw_number",
                ]) {
                    const el = document.getElementById("m-" + key);
                    if (el) el.value = m[key] || "";
                }
                document.getElementById("m-rw_admin").value = m.rw_number || "";
            }
            function openCamera() {
                const f = document.getElementById("camera-form");
                f.reset();
                f.action = "{{ route('admin.cameras.store') }}";
                document.getElementById("camera-method").value = "POST";
                document.getElementById("camera-title").textContent = "Tambah kamera";
                document.getElementById("camera-modal").showModal();
            }
            function editCamera(button) {
                const c = JSON.parse(button.dataset.camera);
                openCamera();
                const f = document.getElementById("camera-form");
                f.action = "/admin/cameras/" + c.id;
                document.getElementById("camera-method").value = "PUT";
                document.getElementById("camera-title").textContent = "Ubah pengaturan kamera";
                for (const key of ["nama", "lokasi", "url_aliran", "peran_akses", "aktif"])
                    document.getElementById("c-" + key).value = c[key] ?? "";
            }
            function editCameraRecording(button) {
                const form = document.getElementById("edit-camera-recording-form");
                form.action = "{{ url('/admin/cameras/rekaman') }}/" + button.dataset.recording;
                document.getElementById("edit-recording-camera").value = button.dataset.camera;
                document.getElementById("edit-recording-title").value = button.dataset.title;
                document.getElementById("edit-recording-at").value = button.dataset.recordedAt;
                openModal("edit-camera-recording-modal");
            }
            function openCameraRecordingUpload(cameraId) {
                const form = document.getElementById("camera-recording-form");
                form.reset();
                document.getElementById("camera-recording-camera").value = cameraId;
                openModal("camera-recording-modal");
            }
            function openPost(type) {
                const f = document.getElementById("post-form");
                f.reset();
                f.action = "{{ route('admin.posts.store') }}";
                document.getElementById("post-method").value = "POST";
                document.getElementById("p-type").value = type;
                document.getElementById("post-title").textContent =
                    type === "photo" ? "Unggah foto galeri" : type === "schedule" ? "Tambah jadwal" : "Buat informasi";
                document.getElementById("post-modal").showModal();
            }
            function editPost(button) {
                const p = JSON.parse(button.dataset.post);
                openPost(p.jenis);
                const f = document.getElementById("post-form");
                f.action = "/admin/posts/" + p.id;
                document.getElementById("post-method").value = "PUT";
                document.getElementById("post-title").textContent = "Ubah konten";
                document.getElementById("p-type").value = p.jenis;
                document.getElementById("p-title").value = p.judul;
                document.getElementById("p-body").value = p.isi || "";
                window.setPostImagePreview(p.jalur_gambar || "");
                if (p.diterbitkan_pada) document.getElementById("p-published_at").value = p.diterbitkan_pada.slice(0, 16);
            }
        </script>
        <script src="{{ asset('js/dashboard-enhancements.js') }}"></script>
    </body>
</html>
