<?php

namespace Database\Seeders;

use App\Models\RiwayatImpor;
use Illuminate\Database\Seeder;

class RiwayatImporSeeder extends Seeder
{
    public function run(): void
    {
        RiwayatImpor::create([
            'waktu' => '2026-11-01 08:30:00',
            'nama_file' => 'stok_awal_palem_mara.xlsx',
            'jumlah_sukses' => 7,
            'jumlah_gagal' => 0,
            'user_id' => 3, // Siti Rahmawati
        ]);
    }
}
