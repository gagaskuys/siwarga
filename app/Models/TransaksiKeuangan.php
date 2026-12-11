<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransaksiKeuangan extends Model
{
    protected $table = 'transaksi_keuangan';
    protected $fillable = ['judul', 'jenis_transaksi', 'jumlah', 'periode', 'nomor_rw', 'nomor_rt', 'warga_id', 'program_iuran_id', 'status', 'nomor_kwitansi', 'catatan', 'dicatat_oleh', 'diverifikasi_oleh', 'diverifikasi_pada', 'referensi_pembayaran', 'jalur_bukti', 'token_snap', 'url_pengalihan_snap', 'metode_pembayaran'];

    protected function casts(): array
    {
        return ['diverifikasi_pada' => 'datetime'];
    }

    public function warga() { return $this->belongsTo(Pengguna::class, 'warga_id'); }
    public function pemverifikasi() { return $this->belongsTo(Pengguna::class, 'diverifikasi_oleh'); }

    public function programIuran(): BelongsTo
    {
        return $this->belongsTo(ProgramIuran::class, 'program_iuran_id');
    }
}
