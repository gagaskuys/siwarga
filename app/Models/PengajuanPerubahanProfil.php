<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengajuanPerubahanProfil extends Model
{
    protected $table = 'pengajuan_perubahan_profil';
    protected $fillable = ['pengguna_id', 'nomor_rw', 'nomor_rt', 'kolom_diminta', 'alasan', 'status', 'ditinjau_oleh', 'ditinjau_pada', 'catatan_peninjauan'];

    protected function casts(): array
    {
        return ['kolom_diminta' => 'array', 'ditinjau_pada' => 'datetime'];
    }

    public function warga() { return $this->belongsTo(Pengguna::class, 'pengguna_id'); }
    public function peninjau() { return $this->belongsTo(Pengguna::class, 'ditinjau_oleh'); }
}
