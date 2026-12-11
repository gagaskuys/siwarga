<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <meta name="theme-color" content="#17382f" />
        <title>{{ $mode === 'login' ? 'Masuk' : 'Daftar' }} · SIWARGA</title>
        <link rel="preconnect" href="https://fonts.googleapis.com" />
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
        <link
            href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap"
            rel="stylesheet"
        />
        <link rel="stylesheet" href="{{ asset('css/auth.css') }}" />
        <link rel="stylesheet" href="{{ asset('css/siwagra-theme.css') }}" />
    </head>
    <body>
        <main class="page">
            <section class="visual" aria-label="Tentang SIWARGA">
                <div class="brand">
                    <div class="brand-icon">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path
                                d="M3 10.5 12 3l9 7.5M5.5 9v11h13V9M9 20v-6h6v6M3 20h18"
                                stroke="#d1ecd3"
                                stroke-width="1.7"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />
                        </svg>
                    </div>
                    <div>
                        <div class="brand-name">SIWAR<span>GA</span></div>
                        <div class="brand-sub">Sistem Informasi Warga</div>
                    </div>
                </div>
                <div class="hero">
                    <span class="eyebrow"><i></i> Layanan warga dalam satu ruang</span>
                    <h1>Lingkungan rukun, dimulai dari sini.</h1>
                    <p>
                        Ruang digital untuk warga dan pengurus lingkungan. Akses layanan administrasi dengan lebih mudah, dekat, dan
                        tertata.
                    </p>
                    <div class="service-list" aria-label="Layanan SIWARGA">
                        <div class="service-item">
                            <span class="service-number">01</span>
                            <div><b>Administrasi tertata</b><small>Pengajuan surat dan data warga.</small></div>
                        </div>
                        <div class="service-item">
                            <span class="service-number">02</span>
                            <div><b>Informasi terhubung</b><small>Kabar lingkungan dalam satu ruang.</small></div>
                        </div>
                    </div>
                </div>
                <div class="visual-footer">
                    <span>© {{ date('Y') }} SIWARGA · Pelayanan warga, lebih sederhana.</span><span>Rukun · Tertib · Terhubung</span>
                </div>
            </section>
            <section class="form-side">
                <div class="form-wrap">
                    <div class="mobile-brand" aria-hidden="true"></div>
                    <div class="form-heading">
                        <div class="tag">{{ $mode === 'login' ? 'Selamat datang kembali' : 'Bergabung dengan lingkungan' }}</div>
                        <h2>{{ $mode === 'login' ? 'Masuk ke akun' : 'Buat akun warga' }}</h2>
                        <p>{{ $mode === 'login' ? 'Masukkan email dan kata sandi untuk melanjutkan.' : 'Lengkapi data berikut untuk membuat akun SIWARGA.' }}</p>
                    </div>

                    @if ($errors->any())
                    <div class="alert" role="alert">{{ $errors->first() }}</div>
                    @endif
                    @if (session('success'))
                    <div class="alert success" role="status">{{ session('success') }}</div>
                    @endif

                    <form method="POST" action="{{ $mode === 'login' ? route('login.store') : route('register.store') }}" autocomplete="{{ $mode === 'login' ? 'off' : 'on' }}">
                        @csrf @if ($mode === 'register')
                        <div class="field">
                            <label for="name">Nama lengkap</label>
                            <div class="input-wrap">
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none">
                                    <circle cx="12" cy="8" r="3.5" stroke="currentColor" stroke-width="1.6" />
                                    <path
                                        d="M5 20c.6-3.3 3.3-5.2 7-5.2s6.4 1.9 7 5.2"
                                        stroke="currentColor"
                                        stroke-width="1.6"
                                        stroke-linecap="round"
                                    /></svg
                                ><input
                                    id="name"
                                    name="name"
                                    type="text"
                                    autocomplete="name"
                                    placeholder="Nama sesuai identitas"
                                    value="{{ old('name') }}"
                                    required
                                    autofocus
                                />
                            </div>
                            @error('name')
                            <div class="error">{{ $message }}</div>
                            @enderror
                        </div>
                        @endif
                        @if ($mode === 'register')
                        <div class="field">
                            <label for="rt_id">Wilayah tempat tinggal *</label>
                            <select class="region-select" id="rt_id" name="rt_id" required>
                                <option value="">Pilih RT / RW</option>
                                @foreach ($rtAreas as $rtArea)
                                <option value="{{ $rtArea->id }}" @selected((string) old('rt_id') === (string) $rtArea->id)>
                                    RT {{ $rtArea->rt_number }} / RW {{ $rtArea->rw_number }} · {{ $rtArea->name }}
                                </option>
                                @endforeach
                            </select>
                            @if ($rtAreas->isEmpty())
                            <small class="field-hint">Belum ada wilayah RT terdaftar. Hubungi administrator.</small>
                            @else
                            <small class="field-hint">Pengurus dapat memperbarui penetapan wilayah bila diperlukan.</small>
                            @endif
                            @error('rt_id')
                            <div class="error">{{ $message }}</div>
                            @enderror
                        </div>
                        @endif
                        <div class="field">
                            <label for="email">Alamat email</label>
                            <div class="input-wrap">
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none">
                                    <rect x="3" y="5" width="18" height="14" rx="2" stroke="currentColor" stroke-width="1.6" />
                                    <path
                                        d="m4 7 8 6 8-6"
                                        stroke="currentColor"
                                        stroke-width="1.6"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    /></svg
                                ><input
                                    id="email"
                                    name="email"
                                    type="email"
                                    autocomplete="{{ $mode === 'login' ? 'off' : 'email' }}"
                                    placeholder="nama@email.com"
                                    value="{{ old('email') }}"
                                    required
                                    {{ $mode === 'login' ? '' : 'autofocus' }}
                                />
                            </div>
                            @error('email')
                            <div class="error">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="field">
                            <label for="password">Kata sandi</label>
                            <div class="input-wrap">
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none">
                                    <rect x="4" y="10" width="16" height="11" rx="2" stroke="currentColor" stroke-width="1.6" />
                                    <path
                                        d="M8 10V7a4 4 0 1 1 8 0v3m-4 4v3"
                                        stroke="currentColor"
                                        stroke-width="1.6"
                                        stroke-linecap="round"
                                    /></svg
                                ><input
                                    id="password"
                                    name="password"
                                    type="password"
                                    autocomplete="new-password"
                                    placeholder="{{ $mode === 'login' ? 'Masukkan kata sandi' : 'Minimal 6 karakter' }}"
                                    required
                                /><button
                                    class="toggle"
                                    type="button"
                                    aria-label="Tampilkan kata sandi"
                                    onclick="
                                        const p = document.getElementById('password');
                                        p.jenis = p.jenis === 'password' ? 'text' : 'password';
                                        this.setAttribute(
                                            'aria-label',
                                            p.jenis === 'password' ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi',
                                        );
                                    "
                                >
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none">
                                        <path
                                            d="M2.5 12s3.3-6 9.5-6 9.5 6 9.5 6-3.3 6-9.5 6-9.5-6-9.5-6Z"
                                            stroke="currentColor"
                                            stroke-width="1.5"
                                        />
                                        <circle cx="12" cy="12" r="2.5" stroke="currentColor" stroke-width="1.5" />
                                    </svg>
                                </button>
                            </div>
                            @error('password')
                            <div class="error">{{ $message }}</div>
                            @enderror
                        </div>
                        @if ($mode === 'register')
                        <div class="field">
                            <label for="password_confirmation">Konfirmasi kata sandi</label>
                            <div class="input-wrap">
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none">
                                    <rect x="4" y="10" width="16" height="11" rx="2" stroke="currentColor" stroke-width="1.6" />
                                    <path
                                        d="M8 10V7a4 4 0 1 1 8 0v3m-4 4v3"
                                        stroke="currentColor"
                                        stroke-width="1.6"
                                        stroke-linecap="round"
                                    /></svg
                                ><input
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    type="password"
                                    autocomplete="new-password"
                                    placeholder="Ulangi kata sandi"
                                    required
                                />
                            </div>
                        </div>
                        <div class="guest-note">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none">
                                <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.6" />
                                <path d="M12 11v5m0-8h.01" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" /></svg
                            >Pendaftaran mandiri membuat akun dengan peran warga. Akun pengurus dikelola oleh administrator.
                        </div>
                        @else
                        <div class="form-options">
                            <label class="check"><input type="checkbox" name="remember" value="1" /> Ingat saya</label>
                        </div>
                        @endif
                        <button class="submit" type="submit" @disabled($mode === 'register' && $rtAreas->isEmpty())>
                            {{ $mode === 'login' ? 'Masuk ke SIWARGA' : 'Buat akun warga' }} <span aria-hidden="true">→</span>
                        </button>
                    </form>

                    <div class="switch">{{ $mode === 'login' ? 'Belum punya akun?' : 'Sudah punya akun?' }} <a href="{{ $mode === 'login' ? route('register') : route('login') }}">{{ $mode === 'login' ? 'Daftar sebagai warga' : 'Masuk di sini' }}</a></div>
                </div>
            </section>
        </main>
    </body>
</html>
