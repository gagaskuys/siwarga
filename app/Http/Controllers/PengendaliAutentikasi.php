<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PengendaliAutentikasi extends Pengendali
{
    public function tampilkanMasuk(): \Illuminate\Http\Response
    {
        return response()->view('autentikasi', ['mode' => 'login'])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }

    public function tampilkanPendaftaran(): View
    {
        $rtAreas = Pengguna::query()
            ->where('role', 'rt')
            ->whereNotNull('rt_number')
            ->whereNotNull('rw_number')
            ->orderBy('rw_number')
            ->orderBy('rt_number')
            ->orderBy('name')
            ->get(['id', 'name', 'rt_number', 'rw_number']);

        return view('autentikasi', ['mode' => 'register', 'rtAreas' => $rtAreas]);
    }

    public function masuk(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Email atau kata sandi tidak cocok.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'))->with('active_section', 'ringkasan');
    }

    public function daftar(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'rt_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query
                    ->where('role', 'rt')
                    ->whereNotNull('rt_number')
                    ->whereNotNull('rw_number')),
            ],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi belum cocok.',
            'rt_id.required' => 'Pilih wilayah RT tempat tinggal Anda.',
            'rt_id.exists' => 'Wilayah RT yang dipilih tidak tersedia. Pilih wilayah yang terdaftar.',
        ]);

        $rt = Pengguna::query()
            ->whereKey($data['rt_id'])
            ->where('role', 'rt')
            ->whereNotNull('rt_number')
            ->whereNotNull('rw_number')
            ->first();

        if (! $rt) {
            return back()
                ->withErrors(['rt_id' => 'Wilayah RT yang dipilih sudah tidak tersedia.'])
                ->withInput($request->except(['password', 'password_confirmation']));
        }

        unset($data['rt_id']);
        $user = Pengguna::create([
            ...$data,
            'role' => 'warga',
            'rt_number' => $rt->rt_number,
            'rw_number' => $rt->rw_number,
        ]);
        return redirect()->route('login')->with('success', 'Pendaftaran berhasil. Silakan masuk menggunakan email dan kata sandi yang baru dibuat.');
    }

    public function arahkanBeranda(): View
    {
        if (auth()->user()->role === 'admin') {
            return app(PengendaliPengelola::class)->beranda();
        }

        if (auth()->user()->role === 'rw') {
            return app(PengendaliRW::class)->beranda();
        }

        if (auth()->user()->role === 'rt') {
            return app(PengendaliRT::class)->beranda();
        }

        if (auth()->user()->role === 'warga') {
            return app(PengendaliWarga::class)->beranda();
        }

        return view('beranda');
    }

    public function keluar(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
