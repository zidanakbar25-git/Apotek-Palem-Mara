<?php

namespace Database\Seeders;

use App\Models\DetailStokOpname;
use Illuminate\Database\Seeder;

class DetailStokOpnameSeeder extends Seeder
{
    public function run(): void
    {
        $details = [
            // OPN-2026-Q3 (Final)
            ['stok_opname_id' => 1, 'produk_id' => 1, 'stok_awal' => 48, 'stok_sistem' => 51, 'stok_fisik' => 50, 'selisih' => -1, 'harga_beli' => 6200.00, 'alasan' => '1 strip rusak kemasan'],
            ['stok_opname_id' => 1, 'produk_id' => 2, 'stok_awal' => 28, 'stok_sistem' => 30, 'stok_fisik' => 30, 'selisih' => 0, 'harga_beli' => 11500.00, 'alasan' => null],
            ['stok_opname_id' => 1, 'produk_id' => 3, 'stok_awal' => 6, 'stok_sistem' => 9, 'stok_fisik' => 9, 'selisih' => 0, 'harga_beli' => 12654.00, 'alasan' => null],
            ['stok_opname_id' => 1, 'produk_id' => 4, 'stok_awal' => 15, 'stok_sistem' => 14, 'stok_fisik' => 14, 'selisih' => 0, 'harga_beli' => 55000.00, 'alasan' => null],
            ['stok_opname_id' => 1, 'produk_id' => 5, 'stok_awal' => 7, 'stok_sistem' => 8, 'stok_fisik' => 8, 'selisih' => 0, 'harga_beli' => 48000.00, 'alasan' => null],
            ['stok_opname_id' => 1, 'produk_id' => 6, 'stok_awal' => 6, 'stok_sistem' => 4, 'stok_fisik' => 4, 'selisih' => 0, 'harga_beli' => 9500.00, 'alasan' => null],
            ['stok_opname_id' => 1, 'produk_id' => 7, 'stok_awal' => 9, 'stok_sistem' => 10, 'stok_fisik' => 10, 'selisih' => 0, 'harga_beli' => 88000.00, 'alasan' => null],

            // OPN-2026-Q4 (Draf)
            ['stok_opname_id' => 2, 'produk_id' => 1, 'stok_awal' => 50, 'stok_sistem' => 52, 'stok_fisik' => 51, 'selisih' => -1, 'harga_beli' => 6200.00, 'alasan' => '1 strip kemasan penyok'],
            ['stok_opname_id' => 2, 'produk_id' => 2, 'stok_awal' => 30, 'stok_sistem' => 29, 'stok_fisik' => 29, 'selisih' => 0, 'harga_beli' => 11500.00, 'alasan' => null],
            ['stok_opname_id' => 2, 'produk_id' => 3, 'stok_awal' => 9, 'stok_sistem' => 6, 'stok_fisik' => 6, 'selisih' => 0, 'harga_beli' => 12654.00, 'alasan' => null],
            ['stok_opname_id' => 2, 'produk_id' => 4, 'stok_awal' => 14, 'stok_sistem' => 12, 'stok_fisik' => 12, 'selisih' => 0, 'harga_beli' => 55000.00, 'alasan' => null],
            ['stok_opname_id' => 2, 'produk_id' => 5, 'stok_awal' => 8, 'stok_sistem' => 8, 'stok_fisik' => 9, 'selisih' => 1, 'harga_beli' => 48000.00, 'alasan' => '1 unit bonus promo supplier'],
            ['stok_opname_id' => 2, 'produk_id' => 6, 'stok_awal' => 4, 'stok_sistem' => 0, 'stok_fisik' => 0, 'selisih' => 0, 'harga_beli' => 9500.00, 'alasan' => null],
            ['stok_opname_id' => 2, 'produk_id' => 7, 'stok_awal' => 10, 'stok_sistem' => 9, 'stok_fisik' => 9, 'selisih' => 0, 'harga_beli' => 88000.00, 'alasan' => null],
        ];

        foreach ($details as $detail) {
            DetailStokOpname::create($detail);
        }
    }
}
