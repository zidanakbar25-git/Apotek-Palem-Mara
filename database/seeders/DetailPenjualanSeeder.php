<?php

namespace Database\Seeders;

use App\Models\DetailPenjualan;
use Illuminate\Database\Seeder;

class DetailPenjualanSeeder extends Seeder
{
    public function run(): void
    {
        $details = [
            // TRX-261205-001 (54.000)
            ['penjualan_id' => 1, 'produk_id' => 1, 'batch_obat_id' => 1, 'qty' => 3, 'harga_jual' => 8000.00, 'harga_beli' => 6200.00, 'qty_retur' => 0, 'subtotal' => 24000.00],
            ['penjualan_id' => 1, 'produk_id' => 2, 'batch_obat_id' => 4, 'qty' => 2, 'harga_jual' => 15000.00, 'harga_beli' => 11500.00, 'qty_retur' => 0, 'subtotal' => 30000.00],

            // TRX-261204-002 (154.500)
            ['penjualan_id' => 2, 'produk_id' => 3, 'batch_obat_id' => 5, 'qty' => 3, 'harga_jual' => 16500.00, 'harga_beli' => 12654.00, 'qty_retur' => 0, 'subtotal' => 49500.00],
            ['penjualan_id' => 2, 'produk_id' => 7, 'batch_obat_id' => 9, 'qty' => 1, 'harga_jual' => 105000.00, 'harga_beli' => 88000.00, 'qty_retur' => 0, 'subtotal' => 105000.00],

            // TRX-261203-002 (150.000)
            ['penjualan_id' => 3, 'produk_id' => 4, 'batch_obat_id' => 6, 'qty' => 2, 'harga_jual' => 75000.00, 'harga_beli' => 55000.00, 'qty_retur' => 0, 'subtotal' => 150000.00],

            // TRX-261202-001 (115.000)
            ['penjualan_id' => 4, 'produk_id' => 5, 'batch_obat_id' => 7, 'qty' => 1, 'harga_jual' => 65000.00, 'harga_beli' => 48000.00, 'qty_retur' => 0, 'subtotal' => 65000.00],
            ['penjualan_id' => 4, 'produk_id' => 6, 'batch_obat_id' => 8, 'qty' => 4, 'harga_jual' => 12500.00, 'harga_beli' => 9500.00, 'qty_retur' => 0, 'subtotal' => 50000.00],
        ];

        foreach ($details as $detail) {
            DetailPenjualan::create($detail);
        }
    }
}
