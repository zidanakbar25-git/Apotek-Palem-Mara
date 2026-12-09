<?php

namespace Database\Seeders;

use App\Models\DetailPenjualanBatch;
use Illuminate\Database\Seeder;

class DetailPenjualanBatchSeeder extends Seeder
{
    public function run(): void
    {
        $batches = [
            // TRX-261205-001
            ['id_detail_penjualan' => 1, 'id_batch_barang' => 1, 'jumlah_diambil' => 3, 'jumlah_diretur' => 1],
            ['id_detail_penjualan' => 2, 'id_batch_barang' => 4, 'jumlah_diambil' => 2, 'jumlah_diretur' => 0],

            // TRX-261204-002
            ['id_detail_penjualan' => 3, 'id_batch_barang' => 5, 'jumlah_diambil' => 3, 'jumlah_diretur' => 0],
            ['id_detail_penjualan' => 4, 'id_batch_barang' => 9, 'jumlah_diambil' => 1, 'jumlah_diretur' => 0],

            // TRX-261203-002
            ['id_detail_penjualan' => 5, 'id_batch_barang' => 6, 'jumlah_diambil' => 2, 'jumlah_diretur' => 0],

            // TRX-261202-001
            ['id_detail_penjualan' => 6, 'id_batch_barang' => 7, 'jumlah_diambil' => 1, 'jumlah_diretur' => 0],
            ['id_detail_penjualan' => 7, 'id_batch_barang' => 8, 'jumlah_diambil' => 4, 'jumlah_diretur' => 0],
        ];

        foreach ($batches as $batch) {
            DetailPenjualanBatch::create($batch);
        }
    }
}
