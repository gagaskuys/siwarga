<!doctype html>
<html lang="id">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width,initial-scale=1" />
        <meta name="theme-color" content="#f3f6f2" />
        <title>Ruang Warga · SIWARGA</title>
        <link rel="preconnect" href="https://fonts.googleapis.com" />
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
        <link
            href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap"
            rel="stylesheet"
        />
        <link rel="stylesheet" href="{{ asset('css/warga-dashboard.css') }}" />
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
                    ><small>RUANG LAYANAN WARGA</small>
                </div>
            </div>
            <div class="label">LAYANAN SAYA</div>
            <nav class="nav">
                <button class="active" data-target="ringkasan"><span class="ico">⌂</span><span class="text">Beranda</span></button
                ><button data-target="iuran"><span class="ico">＄</span><span class="text">Iuran &amp; Kuitansi</span></button
                ><button data-target="layanan"><span class="ico">▤</span><span class="text">Surat &amp; Pengaduan</span></button
                ><button data-target="tamu"><span class="ico">♧</span><span class="text">Tamu Wajib Lapor</span></button
                ><button data-target="informasi"><span class="ico">▧</span><span class="text">Informasi</span></button
                ><button data-target="galeri"><span class="ico">▣</span><span class="text">Galeri</span></button
                ><button data-target="cctv"><span class="ico">◎</span><span class="text">CCTV Umum</span></button
                ><button data-target="profil"><span class="ico">◉</span><span class="text">Profil Saya</span></button>
            </nav>
            <div class="bottom">
                <div class="person">
                    <div class="avatar">{{ strtoupper(substr($user->name,0,1)) }}</div>
                    <div class="personcopy"><b>{{ $user->name }}</b><small>RT {{ $user->rt_number ?: '—' }} · RW {{ $user->rw_number ?: '—' }}</small></div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf<button class="logout"><span>↪</span><span class="text">Keluar dari akun</span></button>
                </form>
            </div>
        </aside>
        <main class="main">
            <header class="top">
                <div class="crumb">SIWARGA <span style="margin: 0 8px; color: #c5cdc6">/</span><b id="crumb">Beranda</b></div>
                <span class="badge">RT {{ $user->rt_number ?: '—' }} / RW {{ $user->rw_number ?: '—' }}</span>
            </header>
            <div class="wrap">
                @if(session('success'))
                <div class="notice success">{{ session('success') }}</div>
                @endif @if($errors->any())
                <div class="notice error">{{ $errors->first() }}</div>
                @endif
                @if (!$regionAssigned)
                <div class="notice error">
                    Akun Anda belum memiliki wilayah RT/RW. Buka menu Profil Saya, lengkapi data diri, lalu pilih wilayah yang sesuai untuk menyimpan perubahan langsung.
                </div>
                @endif

                @include('warga.bagian.ringkasan')

                @include('warga.bagian.iuran')

                @include('warga.bagian.layanan')

                @include('warga.bagian.tamu')

                @include('warga.bagian.informasi')

                @include('warga.bagian.galeri')

                @include('warga.bagian.cctv')

                @include('warga.bagian.profil')
            </div>
        </main>

        <dialog class="modal" id="payment-modal">
            <form method="POST" id="payment-form" enctype="multipart/form-data">
                @csrf
                <div class="modal-head">
                    <h2>Konfirmasi pembayaran</h2>
                    <button type="button" onclick="closeModal('payment-modal')">×</button>
                </div>
                <div class="modal-body">
                    <div class="callout" id="payment-label"></div>
                    <div class="formgrid">
                        <div class="field">
                            <label>Metode pembayaran</label
                            ><select class="control" name="metode_pembayaran" id="payment-method">
                                <option value="transfer">Transfer bank / e-wallet</option>
                                <option value="tunai">Tunai ke pengurus RT</option>
                            </select>
                        </div>
                        <div class="field transfer-field">
                            <label>Nomor referensi transfer *</label
                            ><input class="control" name="referensi_pembayaran" id="payment-reference" />
                        </div>
                        <div class="field full transfer-field">
                            <label>Bukti transfer *</label
                            ><input
                                class="control"
                                name="proof"
                                id="payment-proof"
                                type="file"
                                accept="image/jpeg,image/png,application/pdf"
                            /><small class="help">Format JPG, PNG, PDF; maksimal 5 MB. Bukti hanya dapat diakses pengurus wilayah.</small>
                        </div>
                    </div>
                    <div class="help" style="margin-top: 12px">
                        Konfirmasi ini bukan pembayaran otomatis. RT/RW akan mencocokkan pembayaran sebelum menandai iuran lunas.
                    </div>
                </div>
                <div class="modal-foot">
                    <button type="button" class="btn light" onclick="closeModal('payment-modal')">Batal</button
                    ><button class="btn">Kirim konfirmasi</button>
                </div>
            </form>
        </dialog>

        <script>
            const labels = {
                ringkasan: "Beranda",
                iuran: "Iuran",
                layanan: "Surat & Pengaduan",
                tamu: "Tamu Wajib Lapor",
                informasi: "Informasi",
                galeri: "Galeri",
                cctv: "CCTV",
                profil: "Profil",
            };
            function section(n) {
                document.querySelectorAll(".section").forEach((s) => s.classList.toggle("active", s.id === "section-" + n));
                document.querySelectorAll(".nav button[data-target]").forEach((b) => b.classList.toggle("active", b.dataset.target === n));
                document.getElementById("crumb").textContent = labels[n] || "Beranda";
                sessionStorage.setItem("siwagra-warga-tab", n);
            }
            document.querySelectorAll(".nav button[data-target]").forEach((b) => (b.onclick = () => section(b.dataset.target)));
            document.querySelectorAll("[data-jump]").forEach((b) => (b.onclick = () => section(b.dataset.jump)));
            const initialSection = @json(session('active_section'));
            if (labels[initialSection]) section(initialSection);
            else if (labels[sessionStorage.getItem("siwagra-warga-tab")]) section(sessionStorage.getItem("siwagra-warga-tab"));
            function closeModal(id) {
                document.getElementById(id).close();
            }
            function openPayment(b) {
                const f = document.getElementById("payment-form");
                f.action = "/warga/iuran/" + b.dataset.entry + "/bayar";
                document.getElementById("payment-label").textContent =
                    b.dataset.title + " · Rp " + Number(b.dataset.amount).toLocaleString("id-ID");
                f.reset();
                document.getElementById("payment-method").value = "transfer";
                setPaymentMethod();
                document.getElementById("payment-modal").showModal();
            }
            function setPaymentMethod() {
                const transfer = document.getElementById("payment-method").value === "transfer";
                document.querySelectorAll(".transfer-field").forEach((x) => (x.style.display = transfer ? "grid" : "none"));
                document.getElementById("payment-reference").required = transfer;
                document.getElementById("payment-proof").required = transfer;
            }
            document.getElementById("payment-method").onchange = setPaymentMethod;
        </script>
        <script src="{{ asset('js/dashboard-enhancements.js') }}"></script>
    </body>
</html>
