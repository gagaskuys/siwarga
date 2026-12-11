<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProgramIuran extends Model
{
    protected $table = 'program_iuran';
    protected $fillable = [
        'judul',
        'deskripsi',
        'jumlah',
        'nomor_rw',
        'nomor_rt',
        'dibuat_oleh',
        'status',
    ];

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dibuat_oleh');
    }

    public function transaksi(): HasMany
    {
        return $this->hasMany(TransaksiKeuangan::class, 'program_iuran_id');
    }
}
