<?php

namespace Database\Seeders;

use App\Models\Pengeluaran;
use Illuminate\Database\Seeder;

class PengeluaranSeeder extends Seeder
{
    public function run(): void
    {
        $pengeluarans = [
            [
                'kode' => 'EXP-01',
                'user_id' => 3,
                'tanggal' => '2026-12-02',
                'jenis' => 'COD',
                'catatan' => 'Pembayaran COD PBF Anugrah Argon (FKT-AA-0412)',
                'nominal' => 384000.00,
            ],
            [
                'kode' => 'EXP-02',
                'user_id' => 2,
                'tanggal' => '2026-12-03',
                'jenis' => 'Operasional Apotek',
                'catatan' => 'Listrik, air & plastik etiket',
                'nominal' => 145000.00,
            ],
            [
                'kode' => 'EXP-03',
                'user_id' => 2,
                'tanggal' => '2026-12-04',
                'jenis' => 'Operasional Apotek',
                'catatan' => 'Kertas struk thermal 58mm (2 pack)',
                'nominal' => 48000.00,
            ],
        ];

        foreach ($pengeluarans as $pengeluaran) {
            Pengeluaran::create($pengeluaran);
        }
    }
}
