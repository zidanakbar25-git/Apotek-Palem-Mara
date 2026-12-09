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
                'id_user' => 3,
                'id_penerimaan' => 3,
                'tanggal' => '2026-12-02',
                'jenis_pengeluaran' => 'COD',
                'keterangan' => 'Pembayaran COD PBF Anugrah Argon Medica (FKT-AA-0412)',
                'jumlah' => 384000.00,
            ],
            [
                'id_user' => 2,
                'id_penerimaan' => null,
                'tanggal' => '2026-12-03',
                'jenis_pengeluaran' => 'Operasional Apotek',
                'keterangan' => 'Listrik, air & plastik etiket',
                'jumlah' => 145000.00,
            ],
            [
                'id_user' => 2,
                'id_penerimaan' => null,
                'tanggal' => '2026-12-04',
                'jenis_pengeluaran' => 'Operasional Apotek',
                'keterangan' => 'Kertas struk thermal 58mm (2 pack)',
                'jumlah' => 48000.00,
            ],
        ];

        foreach ($pengeluarans as $pengeluaran) {
            Pengeluaran::create($pengeluaran);
        }
    }
}
