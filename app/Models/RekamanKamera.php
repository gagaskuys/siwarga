<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RekamanKamera extends Model
{
    protected $table = 'rekaman_kamera';
    protected $fillable = ['kamera_id', 'judul', 'jalur_berkas', 'tipe_mime', 'direkam_pada', 'diunggah_oleh'];

    protected function casts(): array
    {
        return ['direkam_pada' => 'datetime'];
    }

    public function kamera(): BelongsTo
    {
        return $this->belongsTo(Kamera::class, 'kamera_id');
    }

    public function pengunggah(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'diunggah_oleh');
    }
}
