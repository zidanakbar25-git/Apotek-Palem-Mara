<?php

namespace Database\Seeders;

use App\Models\RiwayatImpor;
use Illuminate\Database\Seeder;

class RiwayatImporSeeder extends Seeder
{
    public function run(): void
    {
        RiwayatImpor::create([
            'id_user' => 3,
            'tanggal' => '2026-11-01 08:30:00',
            'nama_file' => 'stok_awal_palem_mara.xlsx',
            'jumlah_berhasil' => 7,
            'jumlah_gagal' => 0,
        ]);
    }
}
