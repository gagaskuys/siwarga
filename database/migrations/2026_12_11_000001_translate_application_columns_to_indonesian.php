<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $kolom = [
        'kamera' => [
            'name' => 'nama',
            'location' => 'lokasi',
            'stream_url' => 'url_aliran',
            'access_role' => 'peran_akses',
            'is_active' => 'aktif',
            'recorder_pid' => 'pid_perekam',
            'recorder_status' => 'status_perekam',
            'recorder_error' => 'kesalahan_perekam',
            'recording_started_at' => 'perekaman_dimulai_pada',
        ],
        'informasi_lingkungan' => [
            'type' => 'jenis',
            'title' => 'judul',
            'body' => 'isi',
            'image_path' => 'jalur_gambar',
            'published_at' => 'diterbitkan_pada',
            'created_by' => 'dibuat_oleh',
            'rw_number' => 'nomor_rw',
            'rt_number' => 'nomor_rt',
            'is_urgent' => 'mendesak',
            'approval_status' => 'status_persetujuan',
            'approved_by' => 'disetujui_oleh',
            'approved_at' => 'disetujui_pada',
        ],
        'transaksi_keuangan' => [
            'title' => 'judul',
            'entry_type' => 'jenis_transaksi',
            'amount' => 'jumlah',
            'period' => 'periode',
            'rw_number' => 'nomor_rw',
            'rt_number' => 'nomor_rt',
            'resident_id' => 'warga_id',
            'dues_program_id' => 'program_iuran_id',
            'receipt_number' => 'nomor_kwitansi',
            'note' => 'catatan',
            'recorded_by' => 'dicatat_oleh',
            'verified_by' => 'diverifikasi_oleh',
            'verified_at' => 'diverifikasi_pada',
            'payment_reference' => 'referensi_pembayaran',
            'proof_path' => 'jalur_bukti',
            'snap_token' => 'token_snap',
            'snap_redirect_url' => 'url_pengalihan_snap',
            'payment_method' => 'metode_pembayaran',
        ],
        'laporan_keuangan' => [
            'period' => 'periode',
            'rw_number' => 'nomor_rw',
            'rt_number' => 'nomor_rt',
            'total_income' => 'total_pemasukan',
            'total_expense' => 'total_pengeluaran',
            'summary' => 'ringkasan',
            'submitted_by' => 'diajukan_oleh',
            'approved_by' => 'disetujui_oleh',
            'approved_at' => 'disetujui_pada',
        ],
        'permohonan_surat' => [
            'requester_id' => 'pemohon_id',
            'letter_type' => 'jenis_surat',
            'purpose' => 'keperluan',
            'rw_number' => 'nomor_rw',
            'rt_number' => 'nomor_rt',
            'letter_number' => 'nomor_surat',
            'verification_code' => 'kode_verifikasi',
            'signed_by' => 'ditandatangani_oleh',
            'signed_at' => 'ditandatangani_pada',
            'review_note' => 'catatan_peninjauan',
            'details' => 'rincian',
        ],
        'kasus_lingkungan' => [
            'case_type' => 'jenis_kasus',
            'title' => 'judul',
            'description' => 'deskripsi',
            'location' => 'lokasi',
            'rw_number' => 'nomor_rw',
            'rt_number' => 'nomor_rt',
            'severity' => 'tingkat_keparahan',
            'guest_name' => 'nama_tamu',
            'guest_id_number' => 'nomor_identitas_tamu',
            'guest_destination' => 'tujuan_tamu',
            'guest_phone' => 'telepon_tamu',
            'guest_arrived_at' => 'tamu_tiba_pada',
            'guest_departure_at' => 'tamu_pulang_pada',
            'reporter_id' => 'pelapor_id',
            'handled_by' => 'ditangani_oleh',
            'handled_at' => 'ditangani_pada',
            'handler_note' => 'catatan_penanganan',
        ],
        'pengajuan_perubahan_profil' => [
            'user_id' => 'pengguna_id',
            'rw_number' => 'nomor_rw',
            'rt_number' => 'nomor_rt',
            'requested_fields' => 'kolom_diminta',
            'reason' => 'alasan',
            'reviewed_by' => 'ditinjau_oleh',
            'reviewed_at' => 'ditinjau_pada',
            'review_note' => 'catatan_peninjauan',
        ],
        'program_iuran' => [
            'title' => 'judul',
            'description' => 'deskripsi',
            'amount' => 'jumlah',
            'rw_number' => 'nomor_rw',
            'rt_number' => 'nomor_rt',
            'created_by' => 'dibuat_oleh',
        ],
        'rekaman_kamera' => [
            'camera_id' => 'kamera_id',
            'title' => 'judul',
            'file_path' => 'jalur_berkas',
            'mime_type' => 'tipe_mime',
            'recorded_at' => 'direkam_pada',
            'uploaded_by' => 'diunggah_oleh',
        ],
    ];

    public function up(): void
    {
        foreach ($this->kolom as $table => $kolom) {
            Schema::table($table, function (Blueprint $blueprint) use ($kolom): void {
                foreach ($kolom as $lama => $baru) {
                    if (Schema::hasColumn($blueprint->getTable(), $lama)) {
                        $blueprint->renameColumn($lama, $baru);
                    }
                }
            });
        }
    }

    public function down(): void
    {
        foreach (array_reverse($this->kolom, true) as $table => $kolom) {
            Schema::table($table, function (Blueprint $blueprint) use ($kolom): void {
                foreach (array_reverse($kolom, true) as $lama => $baru) {
                    if (Schema::hasColumn($blueprint->getTable(), $baru)) {
                        $blueprint->renameColumn($baru, $lama);
                    }
                }
            });
        }
    }
};
