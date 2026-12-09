<?php

namespace Database\Seeders;

use App\Models\DetailStockOpname;
use Illuminate\Database\Seeder;

class DetailStockOpnameSeeder extends Seeder
{
    public function run(): void
    {
        $details = [
            // 2026-Q3 (Final) - per batch_barang
            ['id_stock_opname' => 1, 'id_batch_barang' => 1, 'stok_sistem' => 21, 'stok_fisik' => 20, 'selisih' => -1, 'harga_beli_snapshot' => 6200.00, 'alasan' => '1 strip rusak kemasan'],
            ['id_stock_opname' => 1, 'id_batch_barang' => 2, 'stok_sistem' => 30, 'stok_fisik' => 30, 'selisih' => 0, 'harga_beli_snapshot' => 6200.00, 'alasan' => null],
            ['id_stock_opname' => 1, 'id_batch_barang' => 3, 'stok_sistem' => 5, 'stok_fisik' => 5, 'selisih' => 0, 'harga_beli_snapshot' => 11500.00, 'alasan' => null],
            ['id_stock_opname' => 1, 'id_batch_barang' => 4, 'stok_sistem' => 25, 'stok_fisik' => 25, 'selisih' => 0, 'harga_beli_snapshot' => 11500.00, 'alasan' => null],
            ['id_stock_opname' => 1, 'id_batch_barang' => 5, 'stok_sistem' => 9, 'stok_fisik' => 9, 'selisih' => 0, 'harga_beli_snapshot' => 12654.00, 'alasan' => null],
            ['id_stock_opname' => 1, 'id_batch_barang' => 6, 'stok_sistem' => 14, 'stok_fisik' => 14, 'selisih' => 0, 'harga_beli_snapshot' => 55000.00, 'alasan' => null],
            ['id_stock_opname' => 1, 'id_batch_barang' => 7, 'stok_sistem' => 8, 'stok_fisik' => 8, 'selisih' => 0, 'harga_beli_snapshot' => 48000.00, 'alasan' => null],
            ['id_stock_opname' => 1, 'id_batch_barang' => 8, 'stok_sistem' => 4, 'stok_fisik' => 4, 'selisih' => 0, 'harga_beli_snapshot' => 9500.00, 'alasan' => null],
            ['id_stock_opname' => 1, 'id_batch_barang' => 9, 'stok_sistem' => 10, 'stok_fisik' => 10, 'selisih' => 0, 'harga_beli_snapshot' => 88000.00, 'alasan' => null],

            // 2026-Q4 (Draf) - per batch_barang
            ['id_stock_opname' => 2, 'id_batch_barang' => 1, 'stok_sistem' => 22, 'stok_fisik' => 21, 'selisih' => -1, 'harga_beli_snapshot' => 6200.00, 'alasan' => '1 strip kemasan penyok'],
            ['id_stock_opname' => 2, 'id_batch_barang' => 2, 'stok_sistem' => 30, 'stok_fisik' => 30, 'selisih' => 0, 'harga_beli_snapshot' => 6200.00, 'alasan' => null],
            ['id_stock_opname' => 2, 'id_batch_barang' => 3, 'stok_sistem' => 5, 'stok_fisik' => 5, 'selisih' => 0, 'harga_beli_snapshot' => 11500.00, 'alasan' => 'Batch dikarantina (kedaluwarsa)'],
            ['id_stock_opname' => 2, 'id_batch_barang' => 4, 'stok_sistem' => 24, 'stok_fisik' => 24, 'selisih' => 0, 'harga_beli_snapshot' => 11500.00, 'alasan' => null],
            ['id_stock_opname' => 2, 'id_batch_barang' => 5, 'stok_sistem' => 6, 'stok_fisik' => 6, 'selisih' => 0, 'harga_beli_snapshot' => 12654.00, 'alasan' => null],
            ['id_stock_opname' => 2, 'id_batch_barang' => 6, 'stok_sistem' => 12, 'stok_fisik' => 12, 'selisih' => 0, 'harga_beli_snapshot' => 55000.00, 'alasan' => null],
            ['id_stock_opname' => 2, 'id_batch_barang' => 7, 'stok_sistem' => 8, 'stok_fisik' => 9, 'selisih' => 1, 'harga_beli_snapshot' => 48000.00, 'alasan' => '1 unit bonus promo supplier'],
            ['id_stock_opname' => 2, 'id_batch_barang' => 8, 'stok_sistem' => 0, 'stok_fisik' => 0, 'selisih' => 0, 'harga_beli_snapshot' => 9500.00, 'alasan' => null],
            ['id_stock_opname' => 2, 'id_batch_barang' => 9, 'stok_sistem' => 9, 'stok_fisik' => 9, 'selisih' => 0, 'harga_beli_snapshot' => 88000.00, 'alasan' => null],
        ];

        foreach ($details as $detail) {
            DetailStockOpname::create($detail);
        }
    }
}
