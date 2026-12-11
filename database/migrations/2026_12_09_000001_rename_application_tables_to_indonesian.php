<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $namaTabel = [
        'cameras' => 'kamera',
        'camera_recordings' => 'rekaman_kamera',
        'community_posts' => 'informasi_lingkungan',
        'community_cases' => 'kasus_lingkungan',
        'finance_entries' => 'transaksi_keuangan',
        'finance_reports' => 'laporan_keuangan',
        'letter_requests' => 'permohonan_surat',
        'profile_change_requests' => 'pengajuan_perubahan_profil',
        'dues_programs' => 'program_iuran',
    ];

    public function up(): void
    {
        foreach ($this->namaTabel as $lama => $baru) {
            if (Schema::hasTable($lama) && ! Schema::hasTable($baru)) {
                Schema::rename($lama, $baru);
            }
        }
    }

    public function down(): void
    {
        foreach (array_reverse($this->namaTabel, true) as $lama => $baru) {
            if (Schema::hasTable($baru) && ! Schema::hasTable($lama)) {
                Schema::rename($baru, $lama);
            }
        }
    }
};
