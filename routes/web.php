<?php

use App\Http\Controllers\PengendaliAutentikasi;
use App\Http\Controllers\PengendaliPengelola;
use App\Http\Controllers\PengendaliRW;
use App\Http\Controllers\PengendaliRT;
use App\Http\Controllers\PengendaliWarga;
use App\Http\Controllers\PengendaliPerubahanProfil;
use App\Http\Controllers\PengendaliMidtrans;
use App\Http\Controllers\PengendaliProgramIuran;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/', [PengendaliAutentikasi::class, 'tampilkanMasuk'])->name('login');
    Route::post('/login', [PengendaliAutentikasi::class, 'masuk'])->name('login.store');
    Route::get('/register', [PengendaliAutentikasi::class, 'tampilkanPendaftaran'])->name('register');
    Route::post('/register', [PengendaliAutentikasi::class, 'daftar'])->name('register.store');
});

Route::get('/verifikasi-surat/{code}', [PengendaliRW::class, 'tampilkanVerifikasiSurat'])->name('letters.verify');
Route::post('/midtrans/notifikasi', [PengendaliMidtrans::class, 'terimaNotifikasi'])->name('midtrans.notification');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [PengendaliAutentikasi::class, 'arahkanBeranda'])->name('dashboard');
    Route::get('/cctv/rekaman/{recording}', [PengendaliPengelola::class, 'tampilkanRekamanKamera'])->name('cameras.recordings.show');
    Route::get('/cameras/{camera}/recording/status', [PengendaliPengelola::class, 'statusRekamanKamera'])->name('cameras.recordings.status');
    Route::get('/cameras/{camera}/stream', [App\Http\Controllers\PengendaliPengelola::class, 'alirkanKamera'])->name('cameras.stream');
    Route::post('/logout', [PengendaliAutentikasi::class, 'keluar'])->name('logout');
    Route::get('/keuangan/{entry}/bukti', [PengendaliWarga::class, 'tampilkanBuktiPembayaran'])->name('finance.payment-proof');
    Route::post('/pengurus/perubahan-data/{change}/approve', [PengendaliPerubahanProfil::class, 'setujui'])->name('profile-changes.approve');
    Route::post('/pengurus/perubahan-data/{change}/reject', [PengendaliPerubahanProfil::class, 'tolak'])->name('profile-changes.reject');

    Route::prefix('rw')->name('rw.')->group(function () {
        Route::post('/cctv/{camera}/rekam', [PengendaliPengelola::class, 'ubahPerekaman'])->name('cameras.recording.toggle');
        Route::delete('/cctv/rekaman/{recording}', [PengendaliPengelola::class, 'hapusRekamanKamera'])->name('cameras.recordings.destroy');
        Route::post('/program-iuran', [PengendaliProgramIuran::class, 'simpan'])->name('dues-programs.store');
        Route::patch('/program-iuran/{program}', [PengendaliProgramIuran::class, 'perbarui'])->name('dues-programs.update');
        Route::delete('/program-iuran/{program}', [PengendaliProgramIuran::class, 'hapus'])->name('dues-programs.destroy');
        Route::patch('/program-iuran/{program}/tutup', [PengendaliProgramIuran::class, 'tutup'])->name('dues-programs.close');
        Route::post('/keuangan', [PengendaliRW::class, 'simpanTransaksi'])->name('finance.store');
        Route::post('/keuangan/{entry}/verifikasi', [PengendaliRW::class, 'verifikasiPembayaran'])->name('finance.verify');
        Route::get('/keuangan/{entry}/kuitansi', [PengendaliRW::class, 'tampilkanKuitansi'])->name('finance.receipt');
        Route::post('/laporan-keuangan/{report}/approve', [PengendaliRW::class, 'setujuiLaporanKeuangan'])->name('finance-reports.approve');
        Route::post('/surat/{letter}/approve', [PengendaliRW::class, 'setujuiSurat'])->name('letters.approve');
        Route::post('/surat/{letter}/reject', [PengendaliRW::class, 'tolakSurat'])->name('letters.reject');
        Route::get('/surat/{letter}/cetak', [PengendaliRW::class, 'cetakSurat'])->name('letters.print');
        Route::post('/kasus/{case}/tindak-lanjut', [PengendaliRW::class, 'perbaruiKasus'])->name('cases.update');
        Route::post('/kasus/tamu', [PengendaliRW::class, 'catatTamu'])->name('cases.guest');
        Route::post('/informasi', [PengendaliRW::class, 'simpanInformasi'])->name('posts.store');
        Route::put('/informasi/{post}', [PengendaliRW::class, 'perbaruiInformasi'])->name('posts.update');
        Route::delete('/informasi/{post}', [PengendaliRW::class, 'hapusInformasi'])->name('posts.destroy');
        Route::post('/informasi/{post}/approve', [PengendaliRW::class, 'setujuiPengumuman'])->name('posts.approve');
        Route::post('/informasi/{post}/reject', [PengendaliRW::class, 'tolakPengumuman'])->name('posts.reject');
    });

    Route::prefix('rt')->name('rt.')->group(function () {
        Route::post('/program-iuran', [PengendaliProgramIuran::class, 'simpan'])->name('dues-programs.store');
        Route::patch('/program-iuran/{program}', [PengendaliProgramIuran::class, 'perbarui'])->name('dues-programs.update');
        Route::delete('/program-iuran/{program}', [PengendaliProgramIuran::class, 'hapus'])->name('dues-programs.destroy');
        Route::patch('/program-iuran/{program}/tutup', [PengendaliProgramIuran::class, 'tutup'])->name('dues-programs.close');
        Route::post('/warga', [PengendaliRT::class, 'simpanWarga'])->name('residents.store');
        Route::put('/warga/{user}', [PengendaliRT::class, 'perbaruiWarga'])->name('residents.update');
        Route::delete('/warga/{user}', [PengendaliRT::class, 'hapusWarga'])->name('residents.destroy');
        Route::post('/keuangan', [PengendaliRT::class, 'simpanTransaksi'])->name('finance.store');
        Route::post('/keuangan/{entry}/verifikasi', [PengendaliRT::class, 'verifikasiPembayaran'])->name('finance.verify');
        Route::get('/keuangan/{entry}/kuitansi', [PengendaliRT::class, 'tampilkanKuitansi'])->name('finance.receipt');
        Route::post('/laporan-keuangan', [PengendaliRT::class, 'ajukanLaporanKeuangan'])->name('finance-reports.submit');
        Route::post('/surat/{letter}/verifikasi', [PengendaliRT::class, 'verifikasiSurat'])->name('letters.verify');
        Route::post('/surat/{letter}/tolak', [PengendaliRT::class, 'tolakSurat'])->name('letters.reject');
        Route::post('/kasus/{case}/tindak-lanjut', [PengendaliRT::class, 'perbaruiKasus'])->name('cases.update');
        Route::post('/tamu', [PengendaliRT::class, 'catatTamu'])->name('guests.store');
        Route::post('/informasi', [PengendaliRT::class, 'simpanInformasi'])->name('posts.store');
        Route::put('/informasi/{post}', [PengendaliRT::class, 'perbaruiInformasi'])->name('posts.update');
        Route::delete('/informasi/{post}', [PengendaliRT::class, 'hapusInformasi'])->name('posts.destroy');
        Route::post('/pengumuman-darurat', [PengendaliRT::class, 'ajukanPengumumanDarurat'])->name('announcements.submit');
        Route::post('/laporan', [PengendaliRT::class, 'simpanKasusRT'])->name('cases.store');
    });

    Route::post('/warga/pengajuan-surat', [PengendaliRW::class, 'ajukanSurat'])->name('resident.letters.store');
    Route::patch('/warga/profil', [PengendaliWarga::class, 'perbaruiProfil'])->name('resident.profile.update');
    Route::post('/warga/perubahan-data', [PengendaliWarga::class, 'ajukanPerubahanProfil'])->name('resident.profile-change.store');
    Route::post('/warga/iuran/{entry}/bayar', [PengendaliWarga::class, 'bayarIuran'])->name('resident.dues.pay');
    Route::post('/warga/program-iuran/{program}/bayar', [PengendaliWarga::class, 'bayarProgramIuran'])->name('resident.dues-programs.pay');
    Route::get('/warga/iuran/{entry}/kuitansi', [PengendaliWarga::class, 'tampilkanKuitansi'])->name('resident.dues.receipt');
    Route::post('/warga/tamu', [PengendaliWarga::class, 'laporkanTamu'])->name('resident.guests.store');
    Route::post('/warga/pengaduan', [PengendaliWarga::class, 'laporkanKasus'])->name('resident.cases.store');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::post('/cameras/{camera}/rekam', [PengendaliPengelola::class, 'ubahPerekaman'])->name('cameras.recording.toggle');
        Route::post('/members', [PengendaliPengelola::class, 'simpanAnggota'])->name('members.store');
        Route::put('/members/{user}', [PengendaliPengelola::class, 'perbaruiAnggota'])->name('members.update');
        Route::delete('/members/{user}', [PengendaliPengelola::class, 'hapusAnggota'])->name('members.destroy');
        Route::post('/cameras', [PengendaliPengelola::class, 'simpanKamera'])->name('cameras.store');
        Route::post('/cameras/rekaman', [PengendaliPengelola::class, 'simpanRekamanKamera'])->name('cameras.recordings.store');
        Route::patch('/cameras/rekaman/{recording}', [PengendaliPengelola::class, 'perbaruiRekamanKamera'])->name('cameras.recordings.update');
        Route::delete('/cameras/rekaman/{recording}', [PengendaliPengelola::class, 'hapusRekamanKamera'])->name('cameras.recordings.destroy');
        Route::put('/cameras/{camera}', [PengendaliPengelola::class, 'perbaruiKamera'])->name('cameras.update');
        Route::delete('/cameras/{camera}', [PengendaliPengelola::class, 'hapusKamera'])->name('cameras.destroy');
        Route::post('/posts', [PengendaliPengelola::class, 'simpanInformasi'])->name('posts.store');
        Route::put('/posts/{post}', [PengendaliPengelola::class, 'perbaruiInformasi'])->name('posts.update');
        Route::delete('/posts/{post}', [PengendaliPengelola::class, 'hapusInformasi'])->name('posts.destroy');
    });
});
