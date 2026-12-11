<?php

namespace Database\Seeders;

use App\Models\Pengguna;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['name' => 'Administrator SIWARGA', 'email' => 'admin@siwarga.com', 'role' => 'admin'],
            ['name' => 'Ketua RT', 'email' => 'rt@siwarga.com', 'role' => 'rt', 'rt_number' => '01', 'rw_number' => '01', 'wilayah' => 'RT 01 / RW 01'],
            ['name' => 'Ketua RW', 'email' => 'rw@siwarga.com', 'role' => 'rw', 'rw_number' => '01', 'wilayah' => 'RW 01'],
            ['name' => 'Warga Demo', 'email' => 'warga@siwarga.com', 'role' => 'warga', 'rt_number' => '01', 'rw_number' => '01', 'nik' => '3174000000000001', 'no_kk' => '3174000000000002', 'status_tinggal' => 'Tetap', 'address' => 'Jl. Merdeka No. 10'],
        ] as $account) {
            Pengguna::updateOrCreate(
                ['email' => $account['email']],
                [...$account, 'password' => Hash::make('123456')],
            );
        }
    }
}
