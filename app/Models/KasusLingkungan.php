<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KasusLingkungan extends Model
{
    protected $table = 'kasus_lingkungan';
    protected $fillable = ['jenis_kasus', 'judul', 'deskripsi', 'lokasi', 'nomor_rw', 'nomor_rt', 'tingkat_keparahan', 'nama_tamu', 'nomor_identitas_tamu', 'tujuan_tamu', 'telepon_tamu', 'tamu_tiba_pada', 'tamu_pulang_pada', 'pelapor_id', 'status', 'ditangani_oleh', 'ditangani_pada', 'catatan_penanganan'];

    protected function casts(): array
    {
        return ['ditangani_pada' => 'datetime', 'tamu_tiba_pada' => 'datetime', 'tamu_pulang_pada' => 'datetime'];
    }

    public function pelapor() { return $this->belongsTo(Pengguna::class, 'pelapor_id'); }
}
