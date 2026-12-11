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

class PengendaliRT extends Pengendali
{
    public function beranda(): View
    {
        $this->khususRT();
        app(\App\Services\PengelolaRekamanCCTV::class)->sinkronkan();
        $residents = $this->daftarWarga();
        $entries = TransaksiKeuangan::with('warga')->where('nomor_rt', $this->nomorRT())->latest()->get();
        $duesPrograms = ProgramIuran::with('pembuat')
            ->withCount('transaksi as entries_count')
            ->withCount(['transaksi as paid_entries_count' => fn ($query) => $query->where('status', 'verified')])
            ->withCount(['transaksi as started_entries_count' => fn ($query) => $query->where('status', '!=', 'pending')])
            ->where('nomor_rw', $this->nomorRW())
            ->where(fn ($query) => $query->whereNull('nomor_rt')->orWhere('nomor_rt', $this->nomorRT()))
            ->latest()
            ->get();
        $letters = PermohonanSurat::with('pemohon')->where('nomor_rt', $this->nomorRT())->latest()->get();
        $cases = KasusLingkungan::with('pelapor')->where('nomor_rt', $this->nomorRT())->latest()->get();
        $posts = InformasiLingkungan::where(function ($query) {
            $query->whereNull('nomor_rt')->orWhere(function ($specificRt) {
                $specificRt->where('nomor_rt', $this->nomorRT())->where('nomor_rw', $this->nomorRW());
            });
        })->latest()->get();

        return view('rt.beranda', [
            'rtNumber' => $this->nomorRT(), 'rwNumber' => $this->nomorRW(), 'residents' => $residents,
            'transaksi' => $entries, 'duesPrograms' => $duesPrograms,
            'reports' => LaporanKeuangan::where('nomor_rt', $this->nomorRT())->latest()->get(),
            'letters' => $letters, 'cases' => $cases, 'posts' => $posts,
            'profileChanges' => PengajuanPerubahanProfil::with('warga')->where('nomor_rw',$this->nomorRW())->where('nomor_rt',$this->nomorRT())->where('status','pending')->latest()->get(),
            'cameras' => Kamera::with('rekaman.pengunggah')
                ->where(fn ($query) => $query->where('aktif', true)->orWhereHas('rekaman'))
                ->latest()->get(),
            'counts' => [
                'residents' => $residents->count(),
                'families' => $residents->whereNotNull('no_kk')->pluck('no_kk')->unique()->count(),
                'pendingPayments' => $entries->whereIn('status', ['pending','submitted'])->count(),
                'letters' => $letters->where('status', 'pending')->count(),
                'cases' => $cases->whereIn('status', ['open', 'follow_up', 'escalated'])->count(),
                'income' => $entries->where('status', 'verified')->whereIn('jenis_transaksi', ['iuran', 'pemasukan'])->sum('jumlah'),
                'expense' => $entries->where('status', 'verified')->where('jenis_transaksi', 'pengeluaran')->sum('jumlah'),
            ],
        ]);
    }

    public function simpanWarga(Request $request): RedirectResponse
    {
        $this->khususRT();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'], 'nik' => ['nullable', 'digits:16', 'unique:users,nik'],
            'no_kk' => ['nullable', 'digits:16'], 'status_tinggal' => ['nullable', Rule::in(['Tetap','Kontrak','Kos','Lainnya'])],
            'phone' => ['nullable', 'string', 'max:30'], 'address' => ['nullable', 'string', 'max:1000'],
        ]);
        $data['role'] = 'warga';
        $data['rt_number'] = $this->nomorRT();
        $data['rw_number'] = $this->nomorRW();
        Pengguna::create($data);

        return back()->with('success', 'Warga berhasil ditambahkan ke data RT '.$this->nomorRT().'.');
    }

    public function perbaruiWarga(Request $request, Pengguna $user): RedirectResponse
    {
        $this->pastikanWarga($user);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users','email')->ignore($user->id)],
            'nik' => ['nullable', 'digits:16', Rule::unique('users','nik')->ignore($user->id)],
            'no_kk' => ['nullable', 'digits:16'], 'status_tinggal' => ['nullable', Rule::in(['Tetap','Kontrak','Kos','Lainnya'])],
            'phone' => ['nullable', 'string', 'max:30'], 'address' => ['nullable', 'string', 'max:1000'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);
        if (empty($data['password'])) unset($data['password']);
        $user->update($data);

        return back()->with('success', 'Data warga berhasil diperbarui.');
    }

    public function hapusWarga(Pengguna $user): RedirectResponse
    {
        $this->pastikanWarga($user);
        $user->delete();

        return back()->with('success', 'Data warga berhasil dihapus.');
    }

    public function simpanTransaksi(Request $request): RedirectResponse
    {
        $this->khususRT();
        $data = $request->validate([
            'judul' => ['required','string','max:160'], 'jenis_transaksi' => ['required', Rule::in(['iuran','pemasukan','pengeluaran'])],
            'jumlah' => ['required','integer','min:1'], 'periode' => ['nullable','string','max:30'],
            'warga_id' => ['nullable','exists:users,id','required_if:jenis_transaksi,iuran'], 'catatan' => ['nullable','string','max:2000'],
        ]);
        if (! empty($data['warga_id'])) abort_unless($this->daftarWarga()->contains('id',(int)$data['warga_id']), 422, 'Warga tidak termasuk wilayah RT ini.');
        $data += ['nomor_rw'=>$this->nomorRW(),'nomor_rt'=>$this->nomorRT(),'dicatat_oleh'=>auth()->id(),'status'=>$data['jenis_transaksi']==='iuran'?'pending':'verified'];
        if ($data['status']==='verified') $data += ['diverifikasi_oleh'=>auth()->id(),'diverifikasi_pada'=>now(),'nomor_kwitansi'=>$this->buatNomorKuitansi()];
        TransaksiKeuangan::create($data);

        return back()->with('success',$data['jenis_transaksi']==='iuran'?'Iuran dicatat dan menunggu verifikasi.':'Transaksi kas berhasil dicatat.');
    }

    public function verifikasiPembayaran(TransaksiKeuangan $entry): RedirectResponse
    {
        $this->pastikanTransaksi($entry);
        abort_unless($entry->jenis_transaksi==='iuran' && in_array($entry->status,['pending','submitted'],true),422);
        $entry->update(['status'=>'verified','diverifikasi_oleh'=>auth()->id(),'diverifikasi_pada'=>now(),'nomor_kwitansi'=>$this->buatNomorKuitansi()]);

        return back()->with('success','Pembayaran diverifikasi dan kuitansi tersedia.');
    }

    public function tampilkanKuitansi(TransaksiKeuangan $entry): View
    {
        $this->pastikanTransaksi($entry);
        abort_unless($entry->status==='verified',404);

        return view('rw.kuitansi',['entry'=>$entry->load('warga','pemverifikasi')]);
    }

    public function ajukanLaporanKeuangan(Request $request): RedirectResponse
    {
        $this->khususRT();
        $data=$request->validate(['periode'=>['required','string','max:50'],'total_pemasukan'=>['required','integer','min:0'],'total_pengeluaran'=>['required','integer','min:0'],'ringkasan'=>['nullable','string','max:3000']]);
        LaporanKeuangan::create($data+['nomor_rw'=>$this->nomorRW(),'nomor_rt'=>$this->nomorRT(),'diajukan_oleh'=>auth()->id()]);

        return back()->with('success','Laporan keuangan dikirim kepada RW untuk persetujuan.');
    }

    public function simpanKasusRT(Request $request): RedirectResponse
    {
        $this->khususRT();
        $data=$request->validate(['judul'=>['required','string','max:180'],'deskripsi'=>['nullable','string','max:3000'],'lokasi'=>['nullable','string','max:180'],'tingkat_keparahan'=>['required',Rule::in(['normal','penting','darurat'])]]);
        KasusLingkungan::create($data+['jenis_kasus'=>'laporan','nomor_rw'=>$this->nomorRW(),'nomor_rt'=>$this->nomorRT(),'pelapor_id'=>auth()->id()]);

        return back()->with('success','Laporan berhasil diteruskan kepada RW.');
    }

    public function ajukanPengumumanDarurat(Request $request): RedirectResponse
    {
        $this->khususRT();
        $data=$request->validate(['judul'=>['required','string','max:180'],'isi'=>['required','string','max:5000']]);
        InformasiLingkungan::create($data+['jenis'=>'announcement','mendesak'=>true,'status_persetujuan'=>'pending','dibuat_oleh'=>auth()->id(),'nomor_rw'=>$this->nomorRW(),'nomor_rt'=>$this->nomorRT()]);

        return back()->with('success','Pengumuman penting menunggu persetujuan RW.');
    }

    public function verifikasiSurat(PermohonanSurat $letter): RedirectResponse
    {
        $this->pastikanSurat($letter);
        abort_unless($letter->status==='pending',422);
        $letter->update(['status'=>'verified_rt','catatan_peninjauan'=>'Diverifikasi oleh RT '.$this->nomorRT().' pada '.now()->format('d/m/Y H:i')]);

        return back()->with('success','Pengajuan surat telah diverifikasi dan diteruskan ke RW untuk persetujuan akhir.');
    }

    public function tolakSurat(Request $request, PermohonanSurat $letter): RedirectResponse
    {
        $this->pastikanSurat($letter);
        abort_unless($letter->status==='pending',422);
        $data=$request->validate(['catatan_peninjauan'=>['required','string','max:1000']]);
        $letter->update(['status'=>'rejected','catatan_peninjauan'=>$data['catatan_peninjauan']]);

        return back()->with('success','Pengajuan surat ditolak dengan catatan.');
    }

    public function perbaruiKasus(Request $request, KasusLingkungan $case): RedirectResponse
    {
        $this->pastikanKasus($case);
        $data=$request->validate(['status'=>['required',Rule::in(['follow_up','escalated','resolved'])],'catatan_peninjauan'=>['nullable','string','max:1000']]);
        $case->update(['status'=>$data['status'],'catatan_penanganan'=>$data['catatan_peninjauan'],'ditangani_oleh'=>auth()->id(),'ditangani_pada'=>now()]);

        return back()->with('success',$data['status']==='escalated'?'Laporan dieskalasikan kepada RW.':'Status tindak lanjut laporan diperbarui.');
    }

    public function catatTamu(Request $request): RedirectResponse
    {
        $this->khususRT();
        $data=$request->validate(['nama_tamu'=>['required','string','max:150'],'nomor_identitas_tamu'=>['nullable','string','max:40'],'tujuan_tamu'=>['required','string','max:250'],'lokasi'=>['nullable','string','max:180'],'deskripsi'=>['nullable','string','max:1000']]);
        KasusLingkungan::create($data+['jenis_kasus'=>'tamu','judul'=>'Tamu: '.$data['nama_tamu'],'nomor_rw'=>$this->nomorRW(),'nomor_rt'=>$this->nomorRT(),'pelapor_id'=>auth()->id(),'tingkat_keparahan'=>'normal']);

        return back()->with('success','Tamu berhasil dicatat dalam buku wajib lapor RT.');
    }

    public function simpanInformasi(Request $request): RedirectResponse
    {
        $this->khususRT();
        $data=$this->dataInformasi($request);$urgent=$request->boolean('mendesak')&&$data['jenis']==='announcement';
        InformasiLingkungan::create($data+['mendesak'=>$urgent,'status_persetujuan'=>$urgent?'pending':'approved','dibuat_oleh'=>auth()->id(),'nomor_rw'=>$this->nomorRW(),'nomor_rt'=>$this->nomorRT()]);

        return back()->with('success',$urgent?'Pengumuman penting menunggu persetujuan RW.':'Informasi berhasil diterbitkan.');
    }

    public function perbaruiInformasi(Request $request, InformasiLingkungan $post): RedirectResponse
    {
        $this->khususRT();abort_unless($post->dibuat_oleh===auth()->id()&&$post->nomor_rt===$this->nomorRT(),404);
        $data=$this->dataInformasi($request);$urgent=$request->boolean('mendesak')&&$data['jenis']==='announcement';$data['mendesak']=$urgent;
        if($urgent&&(!$post->mendesak||$post->status_persetujuan!=='approved'))$data['status_persetujuan']='pending';elseif(!$urgent&&$post->status_persetujuan==='pending')$data['status_persetujuan']='approved';
        if(isset($data['jalur_gambar'])&&$post->jalur_gambar)Storage::disk('public')->delete($post->jalur_gambar);$post->update($data);

        return back()->with('success','Konten berhasil diperbarui.');
    }

    public function hapusInformasi(InformasiLingkungan $post): RedirectResponse
    {
        $this->khususRT();abort_unless($post->dibuat_oleh===auth()->id()&&$post->nomor_rt===$this->nomorRT(),404);if($post->jalur_gambar)Storage::disk('public')->delete($post->jalur_gambar);$post->delete();

        return back()->with('success','Konten berhasil dihapus.');
    }

    private function khususRT(): void { abort_unless(auth()->user()?->role==='rt'&&$this->nomorRT()&&$this->nomorRW(),403,'Nomor wilayah RT/RW akun ini belum ditetapkan oleh admin.'); }
    private function nomorRT(): ?string { return auth()->user()->rt_number; }
    private function nomorRW(): ?string { return auth()->user()->rw_number; }
    private function daftarWarga() { return Pengguna::where('role','warga')->where('rt_number',$this->nomorRT())->where('rw_number',$this->nomorRW())->orderBy('name')->get(); }
    private function pastikanWarga(Pengguna $user): void { $this->khususRT();abort_unless($user->role==='warga'&&$user->rt_number===$this->nomorRT()&&$user->rw_number===$this->nomorRW(),404); }
    private function pastikanTransaksi(TransaksiKeuangan $entry): void { $this->khususRT();abort_unless($entry->nomor_rt===$this->nomorRT()&&$entry->nomor_rw===$this->nomorRW(),404); }
    private function pastikanSurat(PermohonanSurat $letter): void { $this->khususRT();abort_unless($letter->nomor_rt===$this->nomorRT()&&$letter->nomor_rw===$this->nomorRW(),404); }
    private function pastikanKasus(KasusLingkungan $case): void { $this->khususRT();abort_unless($case->nomor_rt===$this->nomorRT()&&$case->nomor_rw===$this->nomorRW(),404); }
    private function buatNomorKuitansi(): string { return 'KWT-'.now()->format('ymd').'-'.Str::upper(Str::random(5)); }

    private function dataInformasi(Request $request): array
    {
        $data=$request->validate(['jenis'=>['required',Rule::in(['announcement','schedule','photo'])],'judul'=>['required','string','max:180'],'isi'=>['nullable','string','max:10000'],'diterbitkan_pada'=>['nullable','date'],'image'=>['nullable','image','max:5120']]);unset($data['image']);
        if($request->hasFile('image'))$data['jalur_gambar']=$request->file('image')->store('gallery','public');

        return $data;
    }
}
