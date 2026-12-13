<?php

namespace App\Http\Controllers;

use App\Models\Kamera;
use App\Models\RekamanKamera;
use App\Models\InformasiLingkungan;
use App\Models\Pengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PengendaliPengelola extends Pengendali
{
    public function beranda(): View
    {
        $this->khususPengelola();
        app(\App\Services\PengelolaRekamanCCTV::class)->sinkronkan();

        return view('pengelola.beranda', [
            'counts' => [
                'warga' => Pengguna::where('role', 'warga')->count(),
                'rt' => Pengguna::where('role', 'rt')->count(),
                'rw' => Pengguna::where('role', 'rw')->count(),
                'kk' => Pengguna::where('role', 'warga')->whereNotNull('no_kk')->distinct('no_kk')->count('no_kk'),
            ],
            'members' => Pengguna::whereIn('role', ['rw', 'rt', 'warga'])->latest()->get(),
            'cameras' => Kamera::with('rekaman.pengunggah')->latest()->get(),
            'posts' => InformasiLingkungan::with('pembuat')->latest()->get(),
        ]);
    }

    public function alirkanKamera(Kamera $camera): \Illuminate\Http\RedirectResponse
    {
        $role = auth()->user()->role;
        abort_unless($camera->aktif && $camera->url_aliran, 404);
        abort_unless(in_array($role, ['admin', 'rw', 'rt'], true) || $camera->peran_akses === 'all' || $camera->peran_akses === $role, 403);

        return redirect()->away($camera->alamatAliranPeramban());
    }

    public function ubahPerekaman(Kamera $camera, Request $request): RedirectResponse
    {
        abort_unless(in_array(auth()->user()->role, ['admin', 'rw'], true), 403);
        abort_unless($request->user()->role !== 'rw' || $camera->aktif, 404);
        $recorder = app(\App\Services\PengelolaRekamanCCTV::class);
        if ($camera->status_perekam === 'recording' && $camera->pid_perekam) {
            $recorder->hentikan($camera);
            $message = 'Perintah berhenti diterima. Video sedang disimpan ke riwayat.';
        } else {
            $recorder->mulai($camera);
            $camera->refresh();
            $message = $camera->status_perekam === 'recording'
                ? 'Perekaman CCTV dimulai dari stream kamera IP.'
                : 'Perekaman gagal dimulai: '.$camera->kesalahan_perekam;
        }

        $section = in_array($request->input('active_section'), ['cctv', 'riwayat'], true)
            ? $request->input('active_section')
            : 'cctv';

        return redirect()->route('dashboard')
            ->with('active_section', $section)
            ->with($camera->status_perekam === 'error' ? 'error' : 'success', $message);
    }

    public function statusRekamanKamera(Kamera $camera): JsonResponse
    {
        $user = auth()->user();
        abort_unless(in_array($user->role, ['admin', 'rw'], true), 403);
        abort_unless($user->role !== 'rw' || $camera->aktif, 404);

        $recorder = app(\App\Services\PengelolaRekamanCCTV::class);
        $recorder->sinkronkanKamera($camera);
        $camera->refresh();
        $startedAt = $camera->perekaman_dimulai_pada;

        return response()->json([
            'status' => $camera->status_perekam,
            'error' => $camera->kesalahan_perekam,
            'started_at' => $startedAt?->timestamp,
            'duration_seconds' => $camera->status_perekam === 'recording' && $startedAt
                ? max(0, now()->diffInSeconds($startedAt))
                : 0,
        ]);
    }

    public function simpanAnggota(Request $request): RedirectResponse
    {
        $this->khususPengelola();
        $role = $request->input('role');
        abort_unless(in_array($role, ['rw', 'rt', 'warga'], true), 422);
        $data = $this->dataAnggota($request, $role);
        $data['password'] = '123456';
        Pengguna::create($data);

        return redirect()->route('dashboard')->with('success', $this->namaPeran($role).' berhasil ditambahkan.')->with('active_section', $role);
    }

    public function perbaruiAnggota(Request $request, Pengguna $user): RedirectResponse
    {
        $this->khususPengelola();
        abort_unless(in_array($user->role, ['rw', 'rt', 'warga'], true), 404);
        $data = $this->dataAnggota($request, $user->role, $user);
        if ($request->filled('password')) {
            $data['password'] = $request->validate(['password' => ['required', 'string', 'min:6']])['password'];
        }
        $user->update($data);

        return back()->with('success', 'Data '.$this->namaPeran($user->role).' berhasil diperbarui.');
    }

    public function hapusAnggota(Pengguna $user): RedirectResponse
    {
        $this->khususPengelola();
        abort_unless(in_array($user->role, ['rw', 'rt', 'warga'], true), 404);
        $user->delete();

        return back()->with('success', 'Data berhasil dihapus.');
    }

    public function simpanKamera(Request $request): RedirectResponse
    {
        $this->khususPengelola();
        $camera = Kamera::create($this->dataKamera($request));
        app(\App\Services\PengelolaRekamanCCTV::class)->sinkronkanKamera($camera);

        return back()->with('success', 'Kamera berhasil ditambahkan.');
    }

    public function perbaruiKamera(Request $request, Kamera $camera): RedirectResponse
    {
        $this->khususPengelola();
        $camera->update($this->dataKamera($request));
        app(\App\Services\PengelolaRekamanCCTV::class)->sinkronkanKamera($camera->fresh());

        return back()->with('success', 'Pengaturan kamera diperbarui.');
    }

    public function hapusKamera(Kamera $camera): RedirectResponse
    {
        $this->khususPengelola();
        app(\App\Services\PengelolaRekamanCCTV::class)->hentikan($camera);
        $camera->delete();

        return back()->with('success', 'Kamera berhasil dihapus.');
    }

    public function simpanRekamanKamera(Request $request): RedirectResponse
    {
        $this->khususPengelola();
        $data = $request->validate([
            'kamera_id' => ['required', 'exists:kamera,id'],
            'judul' => ['required', 'string', 'max:160'],
            'direkam_pada' => ['required', 'date'],
            'video' => ['required', 'file', 'mimes:mp4,webm,mov', 'max:2000000'],
        ]);

        $video = $data['video'];
        RekamanKamera::create([
            'kamera_id' => $data['kamera_id'],
            'judul' => $data['judul'],
            'direkam_pada' => $data['direkam_pada'],
            'jalur_berkas' => $video->store('camera-recordings', 'local'),
            'tipe_mime' => $video->getMimeType() ?: 'application/octet-stream',
            'diunggah_oleh' => auth()->id(),
        ]);

        return back()->with('success', 'Video berhasil ditambahkan ke riwayat CCTV.');
    }

    public function tampilkanRekamanKamera(RekamanKamera $recording): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $user = auth()->user();
        $camera = $recording->kamera;
        $hasAccess = $user->role === 'admin'
            || ($camera && (
                in_array($user->role, ['rt', 'rw'], true)
                || $camera->peran_akses === 'all'
                || $camera->peran_akses === $user->role
            ));
        abort_unless($hasAccess, 404);
        $disk = Storage::disk('public')->exists($recording->jalur_berkas) ? 'public' : 'local';
        abort_unless(Storage::disk($disk)->exists($recording->jalur_berkas), 404);
        $file = Storage::disk($disk)->path($recording->jalur_berkas);
        try {
            app(\App\Services\PengelolaRekamanCCTV::class)->pastikanFormatPutar($file);
        } catch (\Throwable $exception) {
            report($exception);
        }

        return response()->file($file, [
            'Content-Type' => $recording->tipe_mime,
            'Content-Disposition' => 'inline; filename="'.basename($recording->jalur_berkas).'"',
        ]);
    }

    public function perbaruiRekamanKamera(Request $request, RekamanKamera $recording): RedirectResponse
    {
        $this->khususPengelola();
        $data = $request->validate([
            'kamera_id' => ['required', 'exists:kamera,id'],
            'judul' => ['required', 'string', 'max:160'],
            'direkam_pada' => ['required', 'date'],
        ]);
        $recording->update($data);

        return back()->with('success', 'Data video riwayat CCTV berhasil diperbarui.');
    }

    public function hapusRekamanKamera(RekamanKamera $recording): RedirectResponse
    {
        $user = auth()->user();
        abort_unless(in_array($user?->role, ['admin', 'rw'], true), 403);
        abort_unless($user->role !== 'rw' || $recording->kamera?->aktif, 404);
        Storage::disk('public')->delete($recording->jalur_berkas);
        Storage::disk('local')->delete($recording->jalur_berkas);
        $recording->delete();

        return back()->with('success', 'Video riwayat CCTV berhasil dihapus.');
    }

    public function simpanInformasi(Request $request): RedirectResponse
    {
        $this->khususPengelola();
        $data = $this->dataInformasi($request);
        $data['dibuat_oleh'] = auth()->id();
        InformasiLingkungan::create($data);

        return back()->with('success', 'Konten berhasil ditambahkan.');
    }

    public function perbaruiInformasi(Request $request, InformasiLingkungan $post): RedirectResponse
    {
        $this->khususPengelola();
        $data = $this->dataInformasi($request);
        if (isset($data['jalur_gambar']) && $post->jalur_gambar) {
            Storage::disk('public')->delete($post->jalur_gambar);
        }
        $post->update($data);

        return back()->with('success', 'Konten berhasil diperbarui.');
    }

    public function hapusInformasi(InformasiLingkungan $post): RedirectResponse
    {
        $this->khususPengelola();
        if ($post->jalur_gambar) {
            Storage::disk('public')->delete($post->jalur_gambar);
        }
        $post->delete();

        return back()->with('success', 'Konten berhasil dihapus.');
    }

    private function dataAnggota(Request $request, string $role, ?Pengguna $user = null): array
    {
        $id = $user?->id;
        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:1000'],
        ];
        if ($role === 'warga') {
            $rules += [
                'nik' => ['nullable', 'digits:16', Rule::unique('users', 'nik')->ignore($id)],
                'no_kk' => ['nullable', 'digits:16'],
                'status_tinggal' => ['nullable', Rule::in(['Tetap', 'Kontrak', 'Kos', 'Lainnya'])],
                'rt_number' => ['required', 'string', 'max:3'],
                'rw_number' => ['required', 'string', 'max:3'],
            ];
        } elseif ($role === 'rt') {
            $rules += ['rt_number' => ['required', 'string', 'max:3'], 'rw_number' => ['required', 'string', 'max:3']];
        } elseif ($role === 'rw') {
            $rules += ['rw_number' => ['required', 'string', 'max:3']];
        }
        $data = $request->validate($rules);
        $data['role'] = $role;

        return $data;
    }

    private function dataKamera(Request $request): array
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'lokasi' => ['required', 'string', 'max:160'],
            'url_aliran' => ['nullable', 'url', 'max:2048'],
            'peran_akses' => ['required', Rule::in(['all', 'admin', 'rw', 'rt', 'warga'])],
            'aktif' => ['nullable', 'boolean'],
        ]) + ['aktif' => $request->boolean('aktif')];
        if (filled($data['url_aliran'] ?? null)) {
            $camera = new Kamera(['url_aliran' => $data['url_aliran']]);
            $data['url_aliran'] = $camera->alamatAliranPeramban();
        }

        return $data;
    }

    private function dataInformasi(Request $request): array
    {
        $data = $request->validate([
            'jenis' => ['required', Rule::in(['announcement', 'schedule', 'photo'])],
            'judul' => ['required', 'string', 'max:180'],
            'isi' => ['nullable', 'string', 'max:10000'],
            'diterbitkan_pada' => ['nullable', 'date'],
            'image' => ['nullable', 'image', 'max:5120'],
        ]);
        unset($data['image']);
        if ($request->hasFile('image')) {
            $data['jalur_gambar'] = $request->file('image')->store('gallery', 'public');
        }

        return $data;
    }

    private function khususPengelola(): void
    {
        abort_unless(auth()->user()?->role === 'admin', 403);
    }

    private function namaPeran(string $role): string
    {
        return ['rw' => 'RW', 'rt' => 'RT', 'warga' => 'warga'][$role] ?? $role;
    }
}
