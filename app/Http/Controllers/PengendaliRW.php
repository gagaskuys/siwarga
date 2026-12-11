<?php

namespace App\Http\Controllers;

use App\Models\Kamera;
use App\Models\KasusLingkungan;
use App\Models\InformasiLingkungan;
use App\Models\ProgramIuran;
use App\Models\TransaksiKeuangan;
use App\Models\LaporanKeuangan;
use App\Models\PermohonanSurat;
use App\Models\PengajuanPerubahanProfil;
use App\Models\Pengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PengendaliRW extends Pengendali
{
    public function beranda(): View
    {
        $this->khususRW();
        app(\App\Services\PengelolaRekamanCCTV::class)->sinkronkan();
        $rw = $this->nomorRW();
        $warga = $this->penggunaWilayah('warga');
        $rts = $this->penggunaWilayah('rt');
        $entryQuery = TransaksiKeuangan::query()->where('nomor_rw', $rw);
        $entries = (clone $entryQuery)->with('warga')->latest()->get();
        $duesPrograms = ProgramIuran::with('pembuat')
            ->withCount('transaksi as entries_count')
            ->withCount(['transaksi as paid_entries_count' => fn ($query) => $query->where('status', 'verified')])
            ->withCount(['transaksi as started_entries_count' => fn ($query) => $query->where('status', '!=', 'pending')])
            ->where('nomor_rw', $rw)
            ->latest()
            ->get();
        $cases = KasusLingkungan::with('pelapor')->where('nomor_rw', $rw)->latest()->get();
        $letters = PermohonanSurat::with('pemohon')->where('nomor_rw', $rw)->latest()->get();
        $posts = InformasiLingkungan::latest()->get();

        return view('rw.beranda', [
            'rwNumber' => $rw,
            'warga' => $warga,
            'rts' => $rts,
            'cameras' => Kamera::with('rekaman.pengunggah')
                ->where(fn ($query) => $query->where('aktif', true)->orWhereHas('rekaman'))
                ->latest()->get(),
            'posts' => $posts->filter(fn ($post) => $post->nomor_rw === null || $post->nomor_rw === $rw),
            'transaksi' => $entries,
            'duesPrograms' => $duesPrograms,
            'reports' => LaporanKeuangan::with('pengaju')->where('nomor_rw', $rw)->latest()->get(),
            'letters' => $letters,
            'profileChanges' => PengajuanPerubahanProfil::with('warga')->where('nomor_rw',$rw)->where('status','pending')->latest()->get(),
            'cases' => $cases,
            'counts' => [
                'warga' => $warga->count(),
                'kk' => $warga->whereNotNull('no_kk')->pluck('no_kk')->unique()->count(),
                'rt' => $rts->count(),
                'pending' => $entries->whereIn('status', ['pending','submitted'])->count(),
                'letters' => $letters->whereIn('status', ['pending', 'verified_rt'])->count(),
                'cases' => $cases->whereIn('status', ['open', 'follow_up'])->count(),
                'income' => $entries->where('status', 'verified')->whereIn('jenis_transaksi', ['iuran', 'pemasukan'])->sum('jumlah'),
                'expense' => $entries->where('status', 'verified')->where('jenis_transaksi', 'pengeluaran')->sum('jumlah'),
            ],
        ]);
    }

    public function simpanTransaksi(Request $request): RedirectResponse
    {
        $this->khususRW();
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:160'],
            'jenis_transaksi' => ['required', Rule::in(['iuran', 'pemasukan', 'pengeluaran'])],
            'jumlah' => ['required', 'integer', 'min:1'],
            'periode' => ['nullable', 'string', 'max:30'],
            'warga_id' => ['nullable', 'exists:users,id', 'required_if:jenis_transaksi,iuran'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ]);
        if (! empty($data['warga_id'])) {
            abort_unless($this->penggunaWilayah('warga')->contains('id', (int) $data['warga_id']), 422, 'Warga tidak termasuk wilayah RW ini.');
        }
        $data += [
            'nomor_rw' => $this->nomorRW(),
            'dicatat_oleh' => auth()->id(),
            'status' => $data['jenis_transaksi'] === 'iuran' ? 'pending' : 'verified',
        ];
        if ($data['status'] === 'verified') {
            $data['diverifikasi_oleh'] = auth()->id();
            $data['diverifikasi_pada'] = now();
            $data['nomor_kwitansi'] = $this->buatNomorKuitansi();
        }
        TransaksiKeuangan::create($data);

        return back()->with('success', $data['jenis_transaksi'] === 'iuran' ? 'Iuran tercatat dan menunggu verifikasi pembayaran.' : 'Transaksi kas berhasil dicatat.');
    }

    public function verifikasiPembayaran(TransaksiKeuangan $entry): RedirectResponse
    {
        $this->pastikanTransaksi($entry);
        abort_unless($entry->jenis_transaksi === 'iuran' && in_array($entry->status, ['pending','submitted'], true), 422);
        $entry->update(['status' => 'verified', 'diverifikasi_oleh' => auth()->id(), 'diverifikasi_pada' => now(), 'nomor_kwitansi' => $this->buatNomorKuitansi()]);

        return back()->with('success', 'Pembayaran diverifikasi. Kuitansi sudah dapat dicetak.');
    }

    public function tampilkanKuitansi(TransaksiKeuangan $entry): View
    {
        $this->pastikanTransaksi($entry);
        abort_unless($entry->status === 'verified', 404);

        return view('rw.kuitansi', ['entry' => $entry->load('warga','pemverifikasi')]);
    }

    public function simpanLaporanKeuangan(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->role === 'rt', 403);
        $data = $request->validate([
            'periode' => ['required', 'string', 'max:50'],
            'total_pemasukan' => ['required', 'integer', 'min:0'],
            'total_pengeluaran' => ['required', 'integer', 'min:0'],
            'ringkasan' => ['nullable', 'string', 'max:3000'],
        ]);
        LaporanKeuangan::create($data + ['nomor_rw' => auth()->user()->rw_number, 'nomor_rt' => auth()->user()->rt_number, 'diajukan_oleh' => auth()->id()]);

        return back()->with('success', 'Laporan keuangan dikirim untuk persetujuan.');
    }

    public function ajukanSurat(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->role === 'warga', 403);
        $user = auth()->user();
        if (! filled($user->rt_number) || ! filled($user->rw_number)) {
            return back()->withErrors([
                'wilayah' => 'Akun Anda belum memiliki wilayah RT/RW. Lengkapi profil dan pilih wilayah yang sesuai melalui menu Profil Saya.',
            ]);
        }
        $data = $request->validate([
            'jenis_surat' => ['required', Rule::in(['Domisili', 'Pengantar KTP', 'Pengantar KK', 'Tidak Mampu', 'Lainnya'])],
            'keperluan' => ['required', 'string', 'max:2000'],
        ]);
        $detailRules = match ($data['jenis_surat']) {
            'Domisili' => [
                'details' => ['required', 'array:residence_status,address,since_date'],
                'details.residence_status' => ['required', Rule::in(['Tetap', 'Kontrak', 'Kos', 'Lainnya'])],
                'details.address' => ['required', 'string', 'max:1000'],
                'details.since_date' => ['required', 'date', 'before_or_equal:today'],
            ],
            'Pengantar KTP' => [
                'details' => ['required', 'array:application_type,nik,no_kk,birth_place,birth_date,gender,religion,marital_status,occupation,address'],
                'details.application_type' => ['required', Rule::in(['Baru', 'Perubahan data', 'Hilang', 'Rusak'])],
                'details.nik' => ['required', 'digits:16'],
                'details.no_kk' => ['required', 'digits:16'],
                'details.birth_place' => ['required', 'string', 'max:100'],
                'details.birth_date' => ['required', 'date', 'before_or_equal:today'],
                'details.gender' => ['required', Rule::in(['Laki-laki', 'Perempuan'])],
                'details.religion' => ['required', Rule::in(['Islam', 'Kristen Protestan', 'Katolik', 'Hindu', 'Buddha', 'Konghucu', 'Lainnya'])],
                'details.marital_status' => ['required', Rule::in(['Belum kawin', 'Kawin', 'Cerai hidup', 'Cerai mati'])],
                'details.occupation' => ['required', 'string', 'max:120'],
                'details.address' => ['required', 'string', 'max:1000'],
            ],
            'Pengantar KK' => [
                'details' => ['required', 'array:application_type,no_kk,family_head_name,family_members,address'],
                'details.application_type' => ['required', Rule::in(['Baru', 'Perubahan data', 'Hilang', 'Rusak'])],
                'details.no_kk' => ['nullable', 'digits:16'],
                'details.family_head_name' => ['required', 'string', 'max:120'],
                'details.family_members' => ['required', 'string', 'max:3000'],
                'details.address' => ['required', 'string', 'max:1000'],
            ],
            'Tidak Mampu' => [
                'details' => ['required', 'array:occupation,monthly_income,dependents,explanation'],
                'details.occupation' => ['required', 'string', 'max:120'],
                'details.monthly_income' => ['required', 'numeric', 'min:0', 'max:1000000000'],
                'details.dependents' => ['required', 'integer', 'min:0', 'max:30'],
                'details.explanation' => ['required', 'string', 'max:1500'],
            ],
            'Lainnya' => [
                'details' => ['required', 'array:other_type,description'],
                'details.other_type' => ['required', 'string', 'max:120'],
                'details.description' => ['required', 'string', 'max:3000'],
            ],
        };
        $details = $request->validate($detailRules)['details'];

        PermohonanSurat::create($data + [
            'rincian' => $details,
            'pemohon_id' => $user->id,
            'nomor_rw' => $user->rw_number,
            'nomor_rt' => $user->rt_number,
        ]);

        return back()->with('success', 'Pengajuan surat berhasil dikirim ke pengurus RW.');
    }

    public function simpanKasusRT(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->role === 'rt', 403);
        if (! filled(auth()->user()->rw_number)) {
            return back()->withErrors(['wilayah' => 'Wilayah RW akun RT ini belum ditetapkan. Hubungi administrator.']);
        }
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:180'], 'deskripsi' => ['nullable', 'string', 'max:3000'],
            'lokasi' => ['nullable', 'string', 'max:180'], 'tingkat_keparahan' => ['required', Rule::in(['normal', 'penting', 'darurat'])],
        ]);
        KasusLingkungan::create($data + ['jenis_kasus' => 'laporan', 'nomor_rw' => auth()->user()->rw_number, 'pelapor_id' => auth()->id()]);

        return back()->with('success', 'Laporan berhasil diteruskan kepada pengurus RW.');
    }

    public function ajukanPengumumanDarurat(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->role === 'rt', 403);
        if (! filled(auth()->user()->rw_number)) {
            return back()->withErrors(['wilayah' => 'Wilayah RW akun RT ini belum ditetapkan. Hubungi administrator.']);
        }
        $data = $request->validate(['judul' => ['required', 'string', 'max:180'], 'isi' => ['required', 'string', 'max:5000']]);
        InformasiLingkungan::create($data + [
            'jenis' => 'announcement', 'mendesak' => true, 'status_persetujuan' => 'pending',
            'dibuat_oleh' => auth()->id(), 'nomor_rw' => auth()->user()->rw_number,
        ]);

        return back()->with('success', 'Pengumuman penting dikirim ke RW untuk persetujuan.');
    }

    public function setujuiLaporanKeuangan(LaporanKeuangan $report): RedirectResponse
    {
        $this->khususRW();
        abort_unless($report->nomor_rw === $this->nomorRW() && $report->status === 'pending', 404);
        $report->update(['status' => 'approved', 'disetujui_oleh' => auth()->id(), 'disetujui_pada' => now()]);

        return back()->with('success', 'Laporan keuangan disetujui.');
    }

    public function simpanInformasi(Request $request): RedirectResponse
    {
        $this->khususRW();
        $data = $this->dataInformasi($request);
        $urgent = $request->boolean('mendesak') && $data['jenis'] === 'announcement';
        $data += ['mendesak' => $urgent, 'status_persetujuan' => $urgent ? 'pending' : 'approved', 'dibuat_oleh' => auth()->id(), 'nomor_rw' => $this->nomorRW()];
        InformasiLingkungan::create($data);

        return back()->with('success', $urgent ? 'Pengumuman darurat dikirim untuk persetujuan.' : 'Informasi berhasil diterbitkan.');
    }

    public function perbaruiInformasi(Request $request, InformasiLingkungan $post): RedirectResponse
    {
        $this->khususRW();
        abort_unless($post->dibuat_oleh === auth()->id(), 404);
        $data = $this->dataInformasi($request);
        $urgent = $request->boolean('mendesak') && $data['jenis'] === 'announcement';
        $data['mendesak'] = $urgent;
        if ($urgent && (! $post->mendesak || $post->status_persetujuan !== 'approved')) {
            $data['status_persetujuan'] = 'pending';
        } elseif (! $urgent && $post->status_persetujuan === 'pending') {
            $data['status_persetujuan'] = 'approved';
        }
        if (isset($data['jalur_gambar']) && $post->jalur_gambar) {
            Storage::disk('public')->delete($post->jalur_gambar);
        }
        $post->update($data);

        return back()->with('success', 'Informasi berhasil diperbarui.');
    }

    public function hapusInformasi(InformasiLingkungan $post): RedirectResponse
    {
        $this->khususRW();
        abort_unless($post->dibuat_oleh === auth()->id(), 404);
        if ($post->jalur_gambar) Storage::disk('public')->delete($post->jalur_gambar);
        $post->delete();

        return back()->with('success', 'Informasi berhasil dihapus.');
    }

    public function setujuiPengumuman(InformasiLingkungan $post): RedirectResponse
    {
        $this->khususRW();
        abort_unless($post->jenis === 'announcement' && $post->mendesak && $post->status_persetujuan === 'pending', 404);
        abort_unless($post->nomor_rw === $this->nomorRW(), 404);
        $post->update(['status_persetujuan' => 'approved', 'disetujui_oleh' => auth()->id(), 'disetujui_pada' => now(), 'diterbitkan_pada' => $post->diterbitkan_pada ?: now()]);

        return back()->with('success', 'Pengumuman penting disetujui dan diterbitkan.');
    }

    public function tolakPengumuman(InformasiLingkungan $post): RedirectResponse
    {
        $this->khususRW();
        abort_unless($post->jenis === 'announcement' && $post->mendesak && $post->status_persetujuan === 'pending', 404);
        abort_unless($post->nomor_rw === $this->nomorRW(), 404);
        $post->update(['status_persetujuan' => 'rejected', 'disetujui_oleh' => auth()->id(), 'disetujui_pada' => now()]);

        return back()->with('success', 'Pengumuman darurat ditolak.');
    }

    public function setujuiSurat(PermohonanSurat $letter): RedirectResponse
    {
        $this->pastikanSurat($letter);
        abort_unless(in_array($letter->status, ['pending', 'verified_rt'], true), 422);
        do { $code = Str::upper(Str::random(12)); } while (PermohonanSurat::where('kode_verifikasi', $code)->exists());
        $letter->update([
            'status' => 'approved',
            'nomor_surat' => sprintf('SK/%s/%s/%04d', $this->nomorRW() ?: 'RW', now()->format('Ymd'), $letter->id),
            'kode_verifikasi' => $code,
            'ditandatangani_oleh' => auth()->id(),
            'ditandatangani_pada' => now(),
        ]);

        return back()->with('success', 'Surat disetujui dan ditandatangani secara digital.');
    }

    public function tolakSurat(Request $request, PermohonanSurat $letter): RedirectResponse
    {
        $this->pastikanSurat($letter);
        abort_unless(in_array($letter->status, ['pending', 'verified_rt'], true), 422);
        $data = $request->validate(['catatan_peninjauan' => ['required', 'string', 'max:1000']]);
        $letter->update(['status' => 'rejected', 'catatan_peninjauan' => $data['catatan_peninjauan'], 'ditandatangani_oleh' => auth()->id(), 'ditandatangani_pada' => now()]);

        return back()->with('success', 'Pengajuan surat ditolak dengan catatan.');
    }

    public function cetakSurat(PermohonanSurat $letter): View
    {
        abort_unless(auth()->user()->role === 'admin' || auth()->id() === $letter->pemohon_id || ($this->adalahRW() && $letter->nomor_rw === $this->nomorRW()), 403);
        abort_unless($letter->status === 'approved' && $letter->kode_verifikasi, 404);

        return view('rw.surat', ['letter' => $letter->load('pemohon', 'penandatangan')]);
    }

    public function tampilkanVerifikasiSurat(string $code): View
    {
        $letter = PermohonanSurat::with('pemohon', 'penandatangan')->where('kode_verifikasi', $code)->firstOrFail();

        return view('rw.verifikasi-surat', ['letter' => $letter]);
    }

    public function perbaruiKasus(Request $request, KasusLingkungan $case): RedirectResponse
    {
        $this->khususRW();
        abort_unless($case->nomor_rw === $this->nomorRW(), 404);
        $data = $request->validate(['status' => ['required', Rule::in(['follow_up', 'escalated', 'resolved'])], 'catatan_peninjauan' => ['nullable', 'string', 'max:1000']]);
        $case->update(['status' => $data['status'], 'catatan_penanganan' => $data['catatan_peninjauan'], 'ditangani_oleh' => auth()->id(), 'ditangani_pada' => now()]);

        return back()->with('success', match ($data['status']) { 'escalated' => 'Kasus dieskalasikan untuk penanganan lanjutan.', 'resolved' => 'Laporan ditandai selesai.', default => 'Laporan masuk tindak lanjut.' });
    }

    public function catatTamu(Request $request): RedirectResponse
    {
        abort_unless(in_array(auth()->user()->role, ['rw', 'rt'], true), 403);
        $data = $request->validate([
            'nama_tamu' => ['required', 'string', 'max:150'],
            'nomor_identitas_tamu' => ['nullable', 'string', 'max:40'],
            'tujuan_tamu' => ['required', 'string', 'max:250'],
            'lokasi' => ['nullable', 'string', 'max:180'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
        ]);
        if (! filled(auth()->user()->rw_number)) {
            return back()->withErrors(['wilayah' => 'Wilayah RW akun ini belum ditetapkan. Hubungi administrator.']);
        }
        KasusLingkungan::create($data + [
            'jenis_kasus' => 'tamu', 'judul' => 'Tamu: '.$data['nama_tamu'], 'nomor_rw' => auth()->user()->rw_number,
            'pelapor_id' => auth()->id(), 'tingkat_keparahan' => 'normal', 'status' => 'open',
        ]);

        return back()->with('success', 'Tamu berhasil dicatat dalam buku wajib lapor.');
    }

    public function buatNomorKuitansi() { return 'KWT-'.now()->format('ymd').'-'.Str::upper(Str::random(5)); }

    private function khususRW(): void { abort_unless($this->adalahRW() && $this->nomorRW(), 403, 'Nomor wilayah RW belum ditetapkan oleh admin.'); }
    private function adalahRW(): bool { return auth()->user()?->role === 'rw'; }
    private function nomorRW(): ?string { return auth()->user()->rw_number; }

    private function penggunaWilayah(string $role)
    {
        return Pengguna::where('role', $role)->when($this->nomorRW(), fn ($query, $rw) => $query->where('rw_number', $rw))->latest()->get();
    }

    private function pastikanTransaksi(TransaksiKeuangan $entry): void { $this->khususRW(); abort_unless($entry->nomor_rw === $this->nomorRW(), 404); }
    private function pastikanSurat(PermohonanSurat $letter): void { $this->khususRW(); abort_unless($letter->nomor_rw === $this->nomorRW(), 404); }

    private function dataInformasi(Request $request): array
    {
        $data = $request->validate([
            'jenis' => ['required', Rule::in(['announcement', 'schedule', 'photo'])],
            'judul' => ['required', 'string', 'max:180'], 'isi' => ['nullable', 'string', 'max:10000'],
            'diterbitkan_pada' => ['nullable', 'date'], 'image' => ['nullable', 'image', 'max:5120'],
        ]);
        unset($data['image']);
        if ($request->hasFile('image')) $data['jalur_gambar'] = $request->file('image')->store('gallery', 'public');

        return $data;
    }
}
