<?php

namespace Database\Seeders;

use App\Models\RiwayatHargaBeli;
use Illuminate\Database\Seeder;

class RiwayatHargaBeliSeeder extends Seeder
{
    public function run(): void
    {
        $riwayats = [
            ['produk_id' => 1, 'tanggal' => '2026-11-10', 'no_referensi' => 'FKT-KF-1102', 'harga_beli' => 6200.00],
            ['produk_id' => 2, 'tanggal' => '2026-11-28', 'no_referensi' => 'FKT-KF-1188', 'harga_beli' => 11500.00],
            ['produk_id' => 3, 'tanggal' => '2026-11-28', 'no_referensi' => 'FKT-KF-1188', 'harga_beli' => 12654.00],
            ['produk_id' => 4, 'tanggal' => '2026-11-15', 'no_referensi' => 'KNS-HS-008', 'harga_beli' => 55000.00],
            ['produk_id' => 5, 'tanggal' => '2026-12-02', 'no_referensi' => 'FKT-AA-0412', 'harga_beli' => 48000.00],
            ['produk_id' => 6, 'tanggal' => '2026-11-05', 'no_referensi' => 'FKT-AA-0390', 'harga_beli' => 9500.00],
            ['produk_id' => 7, 'tanggal' => '2026-11-28', 'no_referensi' => 'FKT-KF-1188', 'harga_beli' => 88000.00],
        ];

        foreach ($riwayats as $riwayat) {
            RiwayatHargaBeli::create($riwayat);
        }
    }
}
