<?php

namespace App\Http\Controllers;

use App\Models\Kamera;
use App\Models\KasusLingkungan;
use App\Models\InformasiLingkungan;
use App\Models\ProgramIuran;
use App\Models\TransaksiKeuangan;
use App\Models\PermohonanSurat;
use App\Models\PengajuanPerubahanProfil;
use App\Models\Pengguna;
use App\Services\StatusPembayaranMidtrans;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PengendaliWarga extends Pengendali
{
    public function beranda(): View
    {
        $this->khususWarga();
        app(\App\Services\PengelolaRekamanCCTV::class)->sinkronkan();
        $user = auth()->user();
        $entries = TransaksiKeuangan::where('warga_id', $user->id)->latest()->get();
        $paymentStatusCheckFailed = false;
        $midtransPaymentStatus = app(StatusPembayaranMidtrans::class);
        foreach ($entries->where('status', 'submitted') as $entry) {
            if (! $midtransPaymentStatus->perbaruiStatus($entry)) {
                $paymentStatusCheckFailed = true;
            }
        }
        $entries = TransaksiKeuangan::where('warga_id', $user->id)->latest()->get();

        $posts = InformasiLingkungan::where('status_persetujuan','approved')
            ->where(function ($query) use ($user) {
                $query->whereNull('nomor_rw')->orWhere('nomor_rw',$user->rw_number);
            })
            ->where(function ($query) use ($user) {
                $query->whereNull('nomor_rt')->orWhere('nomor_rt',$user->rt_number);
            })
            ->latest()->get();

        return view('warga.beranda',[
            'user'=>$user,
            'transaksi'=>$entries,
            'paymentStatusCheckFailed'=>$paymentStatusCheckFailed,
            'paymentMethods'=>config('services.midtrans.payment_methods'),
            'duesPrograms'=>$this->sudahMemilikiWilayah($user)
                ? ProgramIuran::query()
                    ->where('nomor_rw',$user->rw_number)
                    ->where('status','active')
                    ->where(fn($query)=>$query->whereNull('nomor_rt')->orWhere('nomor_rt',$user->rt_number))
                    ->with(['transaksi'=>fn($query)=>$query->where('warga_id',$user->id)])
                    ->latest()
                    ->get()
                : collect(),
            'letters'=>PermohonanSurat::where('pemohon_id',$user->id)->latest()->get(),
            'cases'=>KasusLingkungan::where('pelapor_id',$user->id)->latest()->get(),
            'changes'=>PengajuanPerubahanProfil::where('pengguna_id',$user->id)->latest()->get(),
            'posts'=>$posts,
            'cameras'=>Kamera::with('rekaman.pengunggah')
                ->where('peran_akses','all')
                ->where(fn($query)=>$query->where('aktif',true)->orWhereHas('rekaman'))
                ->latest()->get(),
            'regionAssigned'=>filled($user->rt_number) && filled($user->rw_number),
            'rtAreas'=>Pengguna::query()
                ->where('role','rt')
                ->whereNotNull('rt_number')
                ->whereNotNull('rw_number')
                ->orderBy('rw_number')
                ->orderBy('rt_number')
                ->orderBy('name')
                ->get(['id','name','rt_number','rw_number']),
        ]);
    }

    public function perbaruiProfil(Request $request): RedirectResponse
    {
        $this->khususWarga();
        $user=auth()->user();
        if ($this->sudahMemilikiWilayah($user)) {
            return back()->withErrors([
                'profile' => 'Perubahan profil harus diajukan kepada RT dan menunggu persetujuan.',
            ]);
        }

        $data=$this->dataProfil($request,$user);
        $region=$request->validate([
            'rt_id'=>[
                'required',
                'integer',
                Rule::exists('users','id')->where(fn($query)=>$query
                    ->where('role','rt')
                    ->whereNotNull('rt_number')
                    ->whereNotNull('rw_number')),
            ],
        ], [
            'rt_id.required'=>'Pilih wilayah RT/RW tempat tinggal Anda.',
            'rt_id.exists'=>'Wilayah RT/RW yang dipilih tidak tersedia.',
        ]);
        $rt=Pengguna::query()
            ->whereKey($region['rt_id'])
            ->where('role','rt')
            ->whereNotNull('rt_number')
            ->whereNotNull('rw_number')
            ->first();

        if (! $rt) {
            return back()
                ->withErrors(['rt_id'=>'Wilayah RT/RW yang dipilih sudah tidak tersedia.'])
                ->withInput($request->except(['password','password_confirmation']));
        }

        $user->update($data+[
            'rt_number'=>$rt->rt_number,
            'rw_number'=>$rt->rw_number,
        ]);

        return back()->with('success','Profil dan wilayah RT/RW berhasil diperbarui.');
    }

    public function ajukanPerubahanProfil(Request $request): RedirectResponse
    {
        $this->khususWarga();
        $user=auth()->user();
        if (! $this->sudahMemilikiWilayah($user)) {
            return back()->withErrors([
                'profile' => 'Akun tanpa wilayah dapat memperbarui profil langsung melalui formulir Profil Saya.',
            ]);
        }
        if (PengajuanPerubahanProfil::where('pengguna_id',$user->id)->where('status','pending')->exists()) {
            return back()->withErrors(['profile' => 'Anda sudah memiliki pengajuan perubahan data yang menunggu keputusan.']);
        }
        $data=$this->dataProfil($request,$user);
        $reason=$request->validate(['alasan'=>['required','string','max:1500']])['alasan'];
        $fields=array_filter($data,fn($value,$key)=>$value !== $user->{$key},ARRAY_FILTER_USE_BOTH);
        if ($fields === []) {
            return back()->withErrors(['profile' => 'Tidak ada perubahan data yang diajukan.']);
        }
        PengajuanPerubahanProfil::create(['pengguna_id'=>$user->id,'nomor_rw'=>$user->rw_number,'nomor_rt'=>$user->rt_number,'kolom_diminta'=>$fields,'alasan'=>$reason]);

        return back()->with('success','Pengajuan perubahan profil dikirim kepada pengurus RT/RW.');
    }

    public function bayarIuran(Request $request, TransaksiKeuangan $entry): RedirectResponse|View
    {
        $this->khususWarga();
        abort_unless(
            $entry->warga_id === auth()->id()
                && $entry->jenis_transaksi === 'iuran'
                && in_array($entry->status, ['pending', 'submitted'], true),
            404
        );

        if ($entry->status === 'submitted' && filled($entry->token_snap)) {
            return $this->tampilkanHalamanSnap($entry);
        }
        if ($entry->status === 'submitted' && filled($entry->url_pengalihan_snap)) {
            return redirect()->away($entry->url_pengalihan_snap);
        }

        return $this->mulaiPembayaranMidtrans($entry, $this->validasiMetodePembayaran($request));
    }

    public function bayarProgramIuran(Request $request, ProgramIuran $program): RedirectResponse|View
    {
        $this->khususWarga();
        $user = auth()->user();
        abort_unless(
            $program->status === 'active'
                && $program->nomor_rw === $user->rw_number
                && ($program->nomor_rt === null || $program->nomor_rt === $user->rt_number),
            404
        );
        if ($configurationError = $this->kesalahanKonfigurasiMidtrans()) {
            return back()->withErrors(['payment' => $configurationError])->withInput();
        }

        $entry = TransaksiKeuangan::query()
            ->where('program_iuran_id', $program->id)
            ->where('warga_id', $user->id)
            ->first();

        if ($entry && $entry->status === 'verified') {
            abort(404);
        }
        if ($entry && $entry->status === 'submitted' && filled($entry->token_snap)) {
            return $this->tampilkanHalamanSnap($entry);
        }
        if ($entry && $entry->status === 'submitted' && filled($entry->url_pengalihan_snap)) {
            return redirect()->away($entry->url_pengalihan_snap);
        }
        if ($entry) {
            abort_unless($entry->status === 'pending', 404);
        }

        $paymentMethod = $this->validasiMetodePembayaran($request);
        if ($program->jumlah === null) {
            $amount = $request->validate([
                'jumlah' => ['required', 'integer', 'min:1', 'max:1000000000'],
            ])['jumlah'];

            $entry ??= TransaksiKeuangan::create([
                'judul' => $program->judul,
                'jenis_transaksi' => 'iuran',
                'jumlah' => $amount,
                'nomor_rw' => $user->rw_number,
                'nomor_rt' => $user->rt_number,
                'warga_id' => $user->id,
                'program_iuran_id' => $program->id,
                'status' => 'pending',
                'catatan' => $program->deskripsi,
                'dicatat_oleh' => $program->dibuat_oleh,
            ]);
            if ($entry->wasRecentlyCreated === false) {
                $entry->update([
                    'jumlah' => $amount,
                    'judul' => $program->judul,
                    'catatan' => $program->deskripsi,
                ]);
            }
        } else {
            $entry ??= TransaksiKeuangan::firstOrCreate(
                [
                    'program_iuran_id' => $program->id,
                    'warga_id' => $user->id,
                ],
                [
                    'judul' => $program->judul,
                    'jenis_transaksi' => 'iuran',
                    'jumlah' => $program->jumlah,
                    'nomor_rw' => $user->rw_number,
                    'nomor_rt' => $user->rt_number,
                    'status' => 'pending',
                    'catatan' => $program->deskripsi,
                    'dicatat_oleh' => $program->dibuat_oleh,
                ]
            );
        }

        return $this->mulaiPembayaranMidtrans($entry, $paymentMethod);
    }

    private function validasiMetodePembayaran(Request $request): string
    {
        return $request->validate([
            'metode_pembayaran' => ['required', Rule::in(array_keys(config('services.midtrans.payment_methods', [])))],
        ])['metode_pembayaran'];
    }

    private function mulaiPembayaranMidtrans(TransaksiKeuangan $entry, string $paymentMethod): RedirectResponse|View
    {
        if ($configurationError = $this->kesalahanKonfigurasiMidtrans()) {
            return back()->withErrors(['payment' => $configurationError])->withInput();
        }

        $orderId = 'SIWAGRA-'.$entry->id.'-'.now()->format('YmdHis').'-'.Str::upper(Str::random(5));
        try {
            $midtransRequest = Http::connectTimeout(5)
                ->timeout(15)
                ->withBasicAuth(config('services.midtrans.server_key'), '')
                ->acceptJson();
            if (filled(config('services.midtrans.notification_url'))) {
                $midtransRequest->withHeaders([
                    'X-Override-Notification' => config('services.midtrans.notification_url'),
                ]);
            }
            $response = $midtransRequest->post(config('services.midtrans.snap_url'), [
                'transaction_details' => ['order_id' => $orderId, 'gross_amount' => (int) $entry->jumlah],
                // QRIS is provided by Midtrans through the GoPay Snap channel.
                'enabled_payments' => [$paymentMethod],
                'item_details' => [['id' => (string) $entry->id, 'price' => (int) $entry->jumlah, 'quantity' => 1, 'name' => substr($entry->judul, 0, 50)]],
                'customer_details' => ['first_name' => auth()->user()->name, 'email' => auth()->user()->email],
            ]);
        } catch (ConnectionException $exception) {
            report($exception);

            return back()
                ->withErrors(['payment' => 'Tidak dapat terhubung ke Midtrans. Silakan coba lagi.'])
                ->withInput();
        }

        $snapToken = $response->json('token');
        $redirectUrl = $response->json('redirect_url');
        if (! $response->successful() || ! is_string($snapToken) || $snapToken === '' || ! is_string($redirectUrl) || $redirectUrl === '') {
            $messages = $response->json('error_messages', []);
            $details = is_array($messages)
                ? implode(' ', array_filter($messages, 'is_string'))
                : '';
            if ($response->status() === 401) {
                $details = 'Kredensial ditolak. Pastikan Server Key berasal dari environment Midtrans yang sama dengan endpoint.';
            }

            return back()->withErrors([
                'payment' => $details !== ''
                    ? 'Midtrans menolak transaksi: '.$details
                    : ($response->successful()
                        ? 'Midtrans mengembalikan data checkout yang tidak lengkap. Silakan coba lagi.'
                        : 'Midtrans gagal membuat transaksi (HTTP '.$response->status().'). Periksa kredensial dan kanal pembayaran.'),
            ])->withInput();
        }
        $entry->update([
            'status' => 'submitted',
            'referensi_pembayaran' => $orderId,
            'token_snap' => $snapToken,
            'url_pengalihan_snap' => $redirectUrl,
            'metode_pembayaran' => $paymentMethod,
        ]);

        return $this->tampilkanHalamanSnap($entry);
    }

    private function tampilkanHalamanSnap(TransaksiKeuangan $entry): View
    {
        $host = parse_url((string) config('services.midtrans.snap_url'), PHP_URL_HOST);
        $snapJsUrl = is_string($host) && str_contains($host, 'sandbox')
            ? 'https://app.sandbox.midtrans.com/snap/snap.js'
            : 'https://app.midtrans.com/snap/snap.js';

        return view('warga.pembayaran', [
            'entry' => $entry,
            'snapToken' => $entry->token_snap,
            'clientKey' => config('services.midtrans.client_key'),
            'snapJsUrl' => $snapJsUrl,
        ]);
    }

    private function kesalahanKonfigurasiMidtrans(): ?string
    {
        $serverKey = (string) config('services.midtrans.server_key');
        $clientKey = (string) config('services.midtrans.client_key');
        if ($serverKey === '' || $clientKey === '') {
            return 'Pembayaran belum tersedia. Isi Server Key dan Client Key Sandbox pada file .env.';
        }

        $host = parse_url((string) config('services.midtrans.snap_url'), PHP_URL_HOST);
        $isSandboxEndpoint = is_string($host) && str_contains($host, 'sandbox');
        $hasSandboxKeys = str_starts_with($serverKey, 'SB-Mid-server-')
            && str_starts_with($clientKey, 'SB-Mid-client-');
        $hasProductionKeys = str_starts_with($serverKey, 'Mid-server-')
            && str_starts_with($clientKey, 'Mid-client-');

        if ($isSandboxEndpoint && ! $hasSandboxKeys) {
            return 'Endpoint Sandbox memerlukan pasangan Server Key dan Client Key Sandbox dari dashboard Midtrans Sandbox.';
        }
        if (! $isSandboxEndpoint && ! $hasProductionKeys) {
            return 'Endpoint Production memerlukan pasangan Server Key dan Client Key Production yang sesuai.';
        }

        return null;
    }

    public function tampilkanKuitansi(TransaksiKeuangan $entry): View
    {
        $this->khususWarga();
        abort_unless($entry->warga_id===auth()->id()&&$entry->status==='verified',404);

        return view('rw.kuitansi',['entry'=>$entry->load('warga','pemverifikasi')]);
    }

    public function tampilkanBuktiPembayaran(TransaksiKeuangan $entry): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $user=auth()->user();
        abort_unless(in_array($user->role,['rt','rw'],true),403);
        abort_unless($entry->jalur_bukti && $entry->nomor_rw===$user->rw_number,404);
        if($user->role==='rt')abort_unless($entry->nomor_rt===$user->rt_number,404);

        return Storage::disk('local')->download($entry->jalur_bukti);
    }

    public function laporkanTamu(Request $request): RedirectResponse
    {
        $this->khususWarga();
        $user=auth()->user();
        if (! $this->sudahMemilikiWilayah($user)) {
            return $this->responsWilayahBelumDiatur();
        }
        $data=$request->validate([
            'nama_tamu'=>['required','string','max:150'],'nomor_identitas_tamu'=>['nullable','string','max:40'],
            'telepon_tamu'=>['nullable','string','max:30'],'tujuan_tamu'=>['required','string','max:250'],
            'tamu_tiba_pada'=>['required','date',function($attribute,$value,$fail){$arrival=\Illuminate\Support\Carbon::parse($value);if($arrival->isFuture()||$arrival->lt(now()->subDay()))$fail('Tamu wajib dilaporkan maksimal 1×24 jam sejak waktu kedatangan.');}],
            'tamu_pulang_pada'=>['nullable','date','after:tamu_tiba_pada'],'deskripsi'=>['nullable','string','max:1000'],
        ]);
        KasusLingkungan::create($data+[
            'jenis_kasus'=>'tamu','judul'=>'Tamu: '.$data['nama_tamu'],'lokasi'=>$user->address,
            'nomor_rw'=>$user->rw_number,'nomor_rt'=>$user->rt_number,'pelapor_id'=>$user->id,'tingkat_keparahan'=>'normal','status'=>'open',
        ]);

        return back()->with('success','Data tamu dilaporkan kepada RT/RW.');
    }

    public function laporkanKasus(Request $request): RedirectResponse
    {
        $this->khususWarga();
        $user=auth()->user();
        if (! $this->sudahMemilikiWilayah($user)) {
            return $this->responsWilayahBelumDiatur();
        }
        $data=$request->validate(['judul'=>['required','string','max:180'],'deskripsi'=>['required','string','max:3000'],'lokasi'=>['nullable','string','max:180'],'tingkat_keparahan'=>['required',Rule::in(['normal','penting','darurat'])]]);
        KasusLingkungan::create($data+['jenis_kasus'=>'pengaduan','nomor_rw'=>$user->rw_number,'nomor_rt'=>$user->rt_number,'pelapor_id'=>$user->id]);

        return back()->with('success','Pengaduan dikirim kepada RT/RW.');
    }

    private function dataProfil(Request $request, Pengguna $user): array
    {
        return $request->validate([
            'name'=>['required','string','max:120'],'email'=>['required','email','max:255',Rule::unique('users','email')->ignore($user->id)],
            'nik'=>['nullable','digits:16',Rule::unique('users','nik')->ignore($user->id)],'no_kk'=>['nullable','digits:16'],
            'status_tinggal'=>['nullable',Rule::in(['Tetap','Kontrak','Kos','Lainnya'])],
            'phone'=>['nullable','string','max:30'],'address'=>['nullable','string','max:1000'],
        ]);
    }

    private function sudahMemilikiWilayah(Pengguna $user): bool
    {
        return filled($user->rt_number) && filled($user->rw_number);
    }

    private function responsWilayahBelumDiatur(): RedirectResponse
    {
        return back()->withErrors([
            'wilayah' => 'Akun Anda belum memiliki wilayah RT/RW. Lengkapi profil dan pilih wilayah yang sesuai melalui menu Profil Saya.',
        ]);
    }

    private function khususWarga(): void { abort_unless(auth()->user()?->role==='warga',403); }
}
