<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LaporanKeuangan extends Model
{
    protected $table = 'laporan_keuangan';
    protected $fillable = ['periode', 'nomor_rw', 'nomor_rt', 'total_pemasukan', 'total_pengeluaran', 'ringkasan', 'status', 'diajukan_oleh', 'disetujui_oleh', 'disetujui_pada'];

    protected function casts(): array
    {
        return ['disetujui_pada' => 'datetime'];
    }

    public function pengaju() { return $this->belongsTo(Pengguna::class, 'diajukan_oleh'); }
}
