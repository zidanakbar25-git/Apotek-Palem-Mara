<?php

namespace Database\Seeders;

use App\Models\StockOpname;
use Illuminate\Database\Seeder;

class StockOpnameSeeder extends Seeder
{
    public function run(): void
    {
        StockOpname::create([
            'periode' => '2026-Q3',
            'label' => 'Triwulan III 2026 (Jul–Sep 2026)',
            'cakupan' => 'Semua Barang',
            'status' => 'Final',
            'tanggal_dibuat' => '2026-09-30 16:00:00',
            'tanggal_konfirmasi' => '2026-09-30 18:10:00',
            'id_user_draf' => 3,
            'id_user_validasi' => 2,
        ]);

        StockOpname::create([
            'periode' => '2026-Q4',
            'label' => 'Triwulan IV 2026 (Okt–Des 2026)',
            'cakupan' => 'Semua Barang',
            'status' => 'Draf',
            'tanggal_dibuat' => '2026-12-05 15:00:00',
            'tanggal_konfirmasi' => null,
            'id_user_draf' => 3,
            'id_user_validasi' => null,
        ]);
    }
}
