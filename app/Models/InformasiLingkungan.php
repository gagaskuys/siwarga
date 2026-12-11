<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InformasiLingkungan extends Model
{
    protected $table = 'informasi_lingkungan';
    protected $fillable = ['jenis', 'judul', 'isi', 'jalur_gambar', 'diterbitkan_pada', 'dibuat_oleh', 'nomor_rw', 'nomor_rt', 'mendesak', 'status_persetujuan', 'disetujui_oleh', 'disetujui_pada'];

    protected function casts(): array
    {
        return ['diterbitkan_pada' => 'datetime'];
    }

    public function pembuat()
    {
        return $this->belongsTo(Pengguna::class, 'dibuat_oleh');
    }
}
