<?php

namespace App\Http\Controllers;

use App\Models\ProgramIuran;
use App\Models\TransaksiKeuangan;
use App\Models\Pengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PengendaliProgramIuran extends Pengendali
{
    public function simpan(Request $request): RedirectResponse
    {
        $scope = $this->cakupanPengurus();
        $amountMode = $request->input('amount_mode', 'fixed');
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:160'],
            'deskripsi' => ['required', 'string', 'max:2000'],
            'amount_mode' => ['sometimes', Rule::in(['fixed', 'voluntary'])],
            'jumlah' => $amountMode === 'voluntary'
                ? ['nullable', 'integer', 'min:1', 'max:1000000000']
                : ['required', 'integer', 'min:1', 'max:1000000000'],
        ]);
        $amount = $amountMode === 'voluntary' ? null : (int) $data['jumlah'];

        $residentQuery = Pengguna::query()
            ->where('role', 'warga')
            ->where('rw_number', $scope['nomor_rw']);
        if ($scope['nomor_rt'] !== null) {
            $residentQuery->where('rt_number', $scope['nomor_rt']);
        }
        $residents = $residentQuery->orderBy('id')->get();

        if ($residents->isEmpty()) {
            return back()
                ->withErrors(['program' => 'Belum ada warga di wilayah ini untuk menerima program iuran.'])
                ->withInput();
        }

        DB::transaction(function () use ($data, $scope, $residents, $amount): void {
            $program = ProgramIuran::create([
                'judul' => $data['judul'],
                'deskripsi' => $data['deskripsi'],
                'jumlah' => $amount,
                'nomor_rw' => $scope['nomor_rw'],
                'nomor_rt' => $scope['nomor_rt'],
                'dibuat_oleh' => auth()->id(),
                'status' => 'active',
            ]);

            if ($amount === null) {
                return;
            }

            foreach ($residents as $resident) {
                TransaksiKeuangan::create([
                    'judul' => $program->judul,
                    'jenis_transaksi' => 'iuran',
                    'jumlah' => $amount,
                    'nomor_rw' => $resident->rw_number,
                    'nomor_rt' => $resident->rt_number,
                    'warga_id' => $resident->id,
                    'program_iuran_id' => $program->id,
                    'status' => 'pending',
                    'catatan' => $program->deskripsi,
                    'dicatat_oleh' => auth()->id(),
                ]);
            }
        });

        return back()->with('success', 'Program iuran berhasil dibuat dan ditampilkan kepada warga di wilayah Anda.');
    }

    public function tutup(ProgramIuran $program): RedirectResponse
    {
        $scope = $this->cakupanPengurus();
        abort_unless(
            $program->nomor_rw === $scope['nomor_rw']
                && ($scope['nomor_rt'] === null || $program->nomor_rt === $scope['nomor_rt']),
            404
        );

        if ($program->status !== 'active') {
            return back()->withErrors(['program' => 'Program iuran ini sudah ditutup.']);
        }

        $program->update(['status' => 'closed']);

        return back()->with('success', 'Program iuran ditutup. Tagihan tetap yang sudah dibuat masih dapat dibayar.');
    }

    public function perbarui(Request $request, ProgramIuran $program): RedirectResponse
    {
        $scope = $this->cakupanPengurus();
        abort_unless(
            $program->nomor_rw === $scope['nomor_rw']
                && ($scope['nomor_rt'] === null || $program->nomor_rt === $scope['nomor_rt']),
            404
        );
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:160'],
            'deskripsi' => ['required', 'string', 'max:2000'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:1000000000'],
        ]);

        $entries = TransaksiKeuangan::query()->where('program_iuran_id', $program->id)->get();
        $paymentStarted = $entries->contains(fn (TransaksiKeuangan $entry): bool => $entry->status !== 'pending');
        if ($paymentStarted && (int) $program->jumlah !== (int) $data['jumlah']) {
            return back()->withErrors([
                'program' => 'Nominal tidak dapat diubah setelah ada warga yang mulai membayar. Anda masih dapat mengubah nama dan keterangan program.',
            ])->withInput();
        }

        DB::transaction(function () use ($program, $data): void {
            $amount = (int) $data['jumlah'];
            $program->update([
                'judul' => $data['judul'],
                'deskripsi' => $data['deskripsi'],
                'jumlah' => $amount,
            ]);

            TransaksiKeuangan::query()
                ->where('program_iuran_id', $program->id)
                ->where('status', 'pending')
                ->update([
                    'judul' => $data['judul'],
                    'catatan' => $data['deskripsi'],
                    'jumlah' => $amount,
                ]);

            $residentQuery = Pengguna::query()
                ->where('role', 'warga')
                ->where('rw_number', $program->nomor_rw);
            if ($program->nomor_rt !== null) {
                $residentQuery->where('rt_number', $program->nomor_rt);
            }

            $existingResidentIds = TransaksiKeuangan::query()
                ->where('program_iuran_id', $program->id)
                ->pluck('warga_id')
                ->all();
            foreach ($residentQuery->whereNotIn('id', $existingResidentIds)->get() as $resident) {
                TransaksiKeuangan::create([
                    'judul' => $data['judul'],
                    'jenis_transaksi' => 'iuran',
                    'jumlah' => $amount,
                    'nomor_rw' => $resident->rw_number,
                    'nomor_rt' => $resident->rt_number,
                    'warga_id' => $resident->id,
                    'program_iuran_id' => $program->id,
                    'status' => 'pending',
                    'catatan' => $data['deskripsi'],
                    'dicatat_oleh' => auth()->id(),
                ]);
            }
        });

        return back()->with('success', 'Program iuran berhasil diperbarui.');
    }

    public function hapus(ProgramIuran $program): RedirectResponse
    {
        $scope = $this->cakupanPengurus();
        abort_unless(
            $program->nomor_rw === $scope['nomor_rw']
                && ($scope['nomor_rt'] === null || $program->nomor_rt === $scope['nomor_rt']),
            404
        );

        if ($program->transaksi()->where('status', 'submitted')->exists()) {
            return back()->withErrors([
                'program' => 'Program tidak dapat dihapus karena ada pembayaran yang sedang diproses.',
            ]);
        }

        DB::transaction(function () use ($program): void {
            $program->transaksi()->where('status', 'pending')->delete();
            // Verified and other historical finance entries are retained; the FK is nullOnDelete.
            $program->delete();
        });

        return back()->with('success', 'Program iuran berhasil dihapus. Riwayat pembayaran yang sudah tercatat tetap disimpan.');
    }

    private function cakupanPengurus(): array
    {
        $user = auth()->user();

        if ($user?->role === 'rt' && filled($user->rt_number) && filled($user->rw_number)) {
            return ['nomor_rw' => $user->rw_number, 'nomor_rt' => $user->rt_number];
        }

        if ($user?->role === 'rw' && filled($user->rw_number)) {
            return ['nomor_rw' => $user->rw_number, 'nomor_rt' => null];
        }

        abort(403, 'Hanya pengurus RT/RW dengan wilayah terdaftar yang dapat mengelola program iuran.');
    }
}
