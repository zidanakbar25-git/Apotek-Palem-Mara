<?php

namespace Database\Seeders;

use App\Models\DaftarBelanja;
use Illuminate\Database\Seeder;

class DaftarBelanjaSeeder extends Seeder
{
    public function run(): void
    {
        DaftarBelanja::create([
            'kode' => 'DEF-001',
            'produk_id' => 6, // Amlodipine 5mg
            'supplier_id' => 2,
            'user_id' => 3, // Siti Rahmawati (Staff)
            'pemicu' => 'Stok Habis',
            'qty_rencana_pack' => 5,
            'status' => 'Perlu Dipesan',
            'catatan' => 'Stok 0 strip, permintaan pasien rutin tinggi',
            'tanggal_ditambahkan' => '2026-12-04',
        ]);
    }
}
