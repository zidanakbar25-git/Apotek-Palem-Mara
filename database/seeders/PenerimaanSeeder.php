<?php

namespace Database\Seeders;

use App\Models\Penerimaan;
use Illuminate\Database\Seeder;

class PenerimaanSeeder extends Seeder
{
    public function run(): void
    {
        $penerimaans = [
            [
                'kode' => 'RCV-261110-01',
                'tanggal' => '2026-11-10',
                'supplier_id' => 1,
                'user_id' => 2, // Apt. Rina Sari
                'jenis_sumber' => 'Faktur Kredit',
                'no_faktur' => 'FKT-KF-1102',
                'tenor' => 14,
                'tanggal_jatuh_tempo' => '2026-11-24',
                'tanggal_lunas' => null,
                'total_nominal' => 620000.00,
                'total_retur' => 0.00,
            ],
            [
                'kode' => 'RCV-261128-02',
                'tanggal' => '2026-11-28',
                'supplier_id' => 1,
                'user_id' => 3, // Siti Rahmawati
                'jenis_sumber' => 'Faktur Kredit',
                'no_faktur' => 'FKT-KF-1188',
                'tenor' => 30,
                'tanggal_jatuh_tempo' => '2026-12-28',
                'tanggal_lunas' => null,
                'total_nominal' => 1327924.00,
                'total_retur' => 0.00,
            ],
            [
                'kode' => 'RCV-261202-03',
                'tanggal' => '2026-12-02',
                'supplier_id' => 2,
                'user_id' => 3, // Siti Rahmawati
                'jenis_sumber' => 'COD',
                'no_faktur' => 'FKT-AA-0412',
                'tenor' => 0,
                'tanggal_jatuh_tempo' => '2026-12-02',
                'tanggal_lunas' => '2026-12-02',
                'total_nominal' => 384000.00,
                'total_retur' => 0.00,
            ],
        ];

        foreach ($penerimaans as $penerimaan) {
            Penerimaan::create($penerimaan);
        }
    }
}
