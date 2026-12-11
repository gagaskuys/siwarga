<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PermohonanSurat extends Model
{
    protected $table = 'permohonan_surat';
    protected $fillable = ['pemohon_id', 'jenis_surat', 'keperluan', 'rincian', 'nomor_rw', 'nomor_rt', 'status', 'nomor_surat', 'kode_verifikasi', 'ditandatangani_oleh', 'ditandatangani_pada', 'catatan_peninjauan'];

    protected function casts(): array
    {
        return ['ditandatangani_pada' => 'datetime', 'rincian' => 'array'];
    }

    public function pemohon() { return $this->belongsTo(Pengguna::class, 'pemohon_id'); }
    public function penandatangan() { return $this->belongsTo(Pengguna::class, 'ditandatangani_oleh'); }

    public function barisRincian(): array
    {
        $labels = [
            'application_type' => 'Jenis permohonan',
            'nik' => 'NIK',
            'no_kk' => 'Nomor KK',
            'birth_place' => 'Tempat lahir',
            'birth_date' => 'Tanggal lahir',
            'gender' => 'Jenis kelamin',
            'religion' => 'Agama',
            'marital_status' => 'Status perkawinan',
            'occupation' => 'Pekerjaan',
            'address' => 'Alamat',
            'residence_status' => 'Status tempat tinggal',
            'since_date' => 'Mulai menempati alamat',
            'family_head_name' => 'Nama kepala keluarga',
            'family_members' => 'Data anggota keluarga',
            'monthly_income' => 'Penghasilan per bulan',
            'dependents' => 'Jumlah tanggungan',
            'explanation' => 'Keterangan',
            'other_type' => 'Jenis surat lainnya',
            'description' => 'Rincian permohonan',
        ];

        $rows = [];
        foreach ($this->rincian ?? [] as $key => $value) {
            $rows[$labels[$key] ?? str_replace('_', ' ', ucfirst($key))] = $value;
        }

        return $rows;
    }
}
