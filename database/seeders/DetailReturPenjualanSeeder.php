<?php

namespace Database\Seeders;

use App\Models\DetailReturPenjualan;
use Illuminate\Database\Seeder;

class DetailReturPenjualanSeeder extends Seeder
{
    public function run(): void
    {
        DetailReturPenjualan::create([
            'id_retur_jual' => 1,
            'id_detail_penjualan' => 1,
            'id_batch_barang' => 1,
            'jumlah_retur' => 1,
            'subtotal_retur' => 8000.00,
        ]);
    }
}
