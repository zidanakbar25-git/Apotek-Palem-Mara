<?php

namespace Database\Seeders;

use App\Models\DetailPenerimaan;
use Illuminate\Database\Seeder;

class DetailPenerimaanSeeder extends Seeder
{
    public function run(): void
    {
        $details = [
            [
                'id_penerimaan' => 1,
                'id_barang' => 1,
                'id_batch_barang' => 2,
                'jumlah_kemasan' => 10,
                'harga_kemasan' => 58800.00,
                'diskon_1' => 5.00,
                'diskon_2' => 0.00,
                'ppn' => 11.00,
                'harga_beli_satuan' => 6200.00,
                'subtotal' => 620000.00,
            ],
            [
                'id_penerimaan' => 2,
                'id_barang' => 2,
                'id_batch_barang' => 4,
                'jumlah_kemasan' => 3,
                'harga_kemasan' => 109000.00,
                'diskon_1' => 5.00,
                'diskon_2' => 0.00,
                'ppn' => 11.00,
                'harga_beli_satuan' => 11500.00,
                'subtotal' => 344825.00,
            ],
            [
                'id_penerimaan' => 2,
                'id_barang' => 3,
                'id_batch_barang' => 5,
                'jumlah_kemasan' => 3,
                'harga_kemasan' => 36000.00,
                'diskon_1' => 5.00,
                'diskon_2' => 0.00,
                'ppn' => 11.00,
                'harga_beli_satuan' => 12654.00,
                'subtotal' => 113886.00,
            ],
            [
                'id_penerimaan' => 2,
                'id_barang' => 7,
                'id_batch_barang' => 9,
                'jumlah_kemasan' => 10,
                'harga_kemasan' => 83400.00,
                'diskon_1' => 5.00,
                'diskon_2' => 0.00,
                'ppn' => 11.00,
                'harga_beli_satuan' => 88000.00,
                'subtotal' => 869213.00,
            ],
            [
                'id_penerimaan' => 3,
                'id_barang' => 5,
                'id_batch_barang' => 7,
                'jumlah_kemasan' => 8,
                'harga_kemasan' => 48000.00,
                'diskon_1' => 0.00,
                'diskon_2' => 0.00,
                'ppn' => 0.00,
                'harga_beli_satuan' => 48000.00,
                'subtotal' => 384000.00,
            ],
        ];

        foreach ($details as $detail) {
            DetailPenerimaan::create($detail);
        }
    }
}
