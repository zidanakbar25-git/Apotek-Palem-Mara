<?php

namespace Database\Seeders;

use App\Models\DaftarBelanja;
use Illuminate\Database\Seeder;

class DaftarBelanjaSeeder extends Seeder
{
    public function run(): void
    {
        DaftarBelanja::create([
            'id_barang' => 6,
            'id_supplier' => 2,
            'id_user' => 3,
            'pemicu' => 'Stok Habis',
            'rencana_qty' => 5,
            'status' => 'Perlu Dipesan',
            'catatan' => 'Stok 0 strip, permintaan pasien rutin tinggi',
            'tanggal_dibuat' => '2026-12-04',
        ]);
    }
}
