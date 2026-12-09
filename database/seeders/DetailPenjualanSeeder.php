<?php

namespace Database\Seeders;

use App\Models\DetailPenjualan;
use Illuminate\Database\Seeder;

class DetailPenjualanSeeder extends Seeder
{
    public function run(): void
    {
        $details = [
            // TRX-261205-001 (54.000, 1 strip Paracetamol diretur)
            ['id_penjualan' => 1, 'id_barang' => 1, 'jumlah' => 3, 'jumlah_retur' => 1, 'harga_jual' => 8000.00, 'harga_beli' => 6200.00, 'subtotal' => 24000.00],
            ['id_penjualan' => 1, 'id_barang' => 2, 'jumlah' => 2, 'jumlah_retur' => 0, 'harga_jual' => 15000.00, 'harga_beli' => 11500.00, 'subtotal' => 30000.00],

            // TRX-261204-002 (154.500)
            ['id_penjualan' => 2, 'id_barang' => 3, 'jumlah' => 3, 'jumlah_retur' => 0, 'harga_jual' => 16500.00, 'harga_beli' => 12654.00, 'subtotal' => 49500.00],
            ['id_penjualan' => 2, 'id_barang' => 7, 'jumlah' => 1, 'jumlah_retur' => 0, 'harga_jual' => 105000.00, 'harga_beli' => 88000.00, 'subtotal' => 105000.00],

            // TRX-261203-002 (150.000)
            ['id_penjualan' => 3, 'id_barang' => 4, 'jumlah' => 2, 'jumlah_retur' => 0, 'harga_jual' => 75000.00, 'harga_beli' => 55000.00, 'subtotal' => 150000.00],

            // TRX-261202-001 (115.000)
            ['id_penjualan' => 4, 'id_barang' => 5, 'jumlah' => 1, 'jumlah_retur' => 0, 'harga_jual' => 65000.00, 'harga_beli' => 48000.00, 'subtotal' => 65000.00],
            ['id_penjualan' => 4, 'id_barang' => 6, 'jumlah' => 4, 'jumlah_retur' => 0, 'harga_jual' => 12500.00, 'harga_beli' => 9500.00, 'subtotal' => 50000.00],
        ];

        foreach ($details as $detail) {
            DetailPenjualan::create($detail);
        }
    }
}
