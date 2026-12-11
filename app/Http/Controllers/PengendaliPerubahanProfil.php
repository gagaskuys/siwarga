<?php

namespace App\Http\Controllers;

use App\Models\PengajuanPerubahanProfil;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PengendaliPerubahanProfil extends Pengendali
{
    public function setujui(PengajuanPerubahanProfil $change): RedirectResponse
    {
        $this->pastikanAksesPerubahan($change);
        abort_unless($change->status === 'pending', 422);
        $fields = array_intersect_key($change->kolom_diminta, array_flip(['name','email','nik','no_kk','status_tinggal','phone','address']));
        $change->warga->update($fields + ['profile_updated_once' => true]);
        $change->update(['status'=>'approved','ditinjau_oleh'=>auth()->id(),'ditinjau_pada'=>now()]);

        return back()->with('success', 'Perubahan data warga disetujui dan profil diperbarui.');
    }

    public function tolak(Request $request, PengajuanPerubahanProfil $change): RedirectResponse
    {
        $this->pastikanAksesPerubahan($change);
        abort_unless($change->status === 'pending', 422);
        $data = $request->validate(['catatan_peninjauan'=>['required','string','max:1000']]);
        $change->update(['status'=>'rejected','ditinjau_oleh'=>auth()->id(),'ditinjau_pada'=>now(),'catatan_peninjauan'=>$data['catatan_peninjauan']]);

        return back()->with('success', 'Pengajuan perubahan data ditolak dengan catatan.');
    }

    private function pastikanAksesPerubahan(PengajuanPerubahanProfil $change): void
    {
        $user = auth()->user();
        abort_unless($user->role === 'rt',403);
        abort_unless($change->warga && $change->warga->rw_number === $user->rw_number,404);
        if ($user->role === 'rt') {
            abort_unless($change->warga->rt_number === $user->rt_number,404);
        }
    }
}
