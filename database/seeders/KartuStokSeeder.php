<?php

namespace Database\Seeders;

use App\Models\KartuStok;
use Illuminate\Database\Seeder;

class KartuStokSeeder extends Seeder
{
    public function run(): void
    {
        $kartus = [
            [
                'waktu' => '2026-11-28 10:15:00',
                'produk_id' => 3,
                'user_id' => 3,
                'tipe' => 'Barang Masuk',
                'referensi' => 'FKT-KF-1188',
                'qty_masuk' => 9,
                'qty_keluar' => 0,
                'saldo' => 9,
                'catatan' => 'Batch ACT-2601 (ED Jan 2027)',
            ],
            [
                'waktu' => '2026-12-02 11:00:00',
                'produk_id' => 5,
                'user_id' => 3,
                'tipe' => 'Barang Masuk',
                'referensi' => 'FKT-AA-0412',
                'qty_masuk' => 8,
                'qty_keluar' => 0,
                'saldo' => 8,
                'catatan' => 'Batch OMR-2602',
            ],
            [
                'waktu' => '2026-12-03 16:20:00',
                'produk_id' => 4,
                'user_id' => 4,
                'tipe' => 'Penjualan',
                'referensi' => 'TRX-261203-002',
                'qty_masuk' => 0,
                'qty_keluar' => 2,
                'saldo' => 12,
                'catatan' => 'FEFO Batch MHP-2604',
            ],
            [
                'waktu' => '2026-12-04 09:15:00',
                'produk_id' => 1,
                'user_id' => 4,
                'tipe' => 'Penjualan',
                'referensi' => 'TRX-261204-001',
                'qty_masuk' => 0,
                'qty_keluar' => 3,
                'saldo' => 52,
                'catatan' => 'FEFO Batch PCM-2601',
            ],
            [
                'waktu' => '2026-12-04 10:40:00',
                'produk_id' => 3,
                'user_id' => 2,
                'tipe' => 'Penjualan',
                'referensi' => 'TRX-261204-002',
                'qty_masuk' => 0,
                'qty_keluar' => 3,
                'saldo' => 6,
                'catatan' => 'FEFO Batch ACT-2601',
            ],
        ];

        foreach ($kartus as $kartu) {
            KartuStok::create($kartu);
        }
    }
}
