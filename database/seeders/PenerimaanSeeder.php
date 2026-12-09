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
                'no_penerimaan' => 'RCV-261110-01',
                'no_faktur' => 'FKT-KF-1102',
                'id_supplier' => 1,
                'id_user' => 2,
                'jenis_sumber' => 'Faktur Kredit',
                'tanggal' => '2026-11-10',
                'tenor' => 14,
                'tanggal_jatuh_tempo' => '2026-11-24',
                'tanggal_lunas' => null,
                'total_penerimaan' => 620000.00,
                'total_retur' => 0.00,
            ],
            [
                'no_penerimaan' => 'RCV-261128-02',
                'no_faktur' => 'FKT-KF-1188',
                'id_supplier' => 1,
                'id_user' => 3,
                'jenis_sumber' => 'Faktur Kredit',
                'tanggal' => '2026-11-28',
                'tenor' => 30,
                'tanggal_jatuh_tempo' => '2026-12-28',
                'tanggal_lunas' => null,
                'total_penerimaan' => 1327924.00,
                'total_retur' => 12654.00,
            ],
            [
                'no_penerimaan' => 'RCV-261202-03',
                'no_faktur' => 'FKT-AA-0412',
                'id_supplier' => 2,
                'id_user' => 3,
                'jenis_sumber' => 'COD',
                'tanggal' => '2026-12-02',
                'tenor' => 0,
                'tanggal_jatuh_tempo' => '2026-12-02',
                'tanggal_lunas' => '2026-12-02',
                'total_penerimaan' => 384000.00,
                'total_retur' => 0.00,
            ],
        ];

        foreach ($penerimaans as $penerimaan) {
            Penerimaan::create($penerimaan);
        }
    }
}
