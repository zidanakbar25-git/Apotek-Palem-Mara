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
                'penerimaan_id' => 1,
                'produk_id' => 1,
                'qty' => 10,
                'harga_satuan_beli' => 58800.00,
                'diskon_1' => 5.00,
                'diskon_2' => 0.00,
                'ppn' => 11.00,
                'no_batch' => 'PCM-2608',
                'expired_date' => '2028-02-29',
                'harga_beli_unit' => 6200.00,
                'subtotal' => 620000.00,
            ],
            [
                'penerimaan_id' => 2,
                'produk_id' => 2,
                'qty' => 3,
                'harga_satuan_beli' => 109000.00,
                'diskon_1' => 5.00,
                'diskon_2' => 0.00,
                'ppn' => 11.00,
                'no_batch' => 'AMX-2603',
                'expired_date' => '2027-10-31',
                'harga_beli_unit' => 11500.00,
                'subtotal' => 344825.00,
            ],
            [
                'penerimaan_id' => 2,
                'produk_id' => 3,
                'qty' => 3,
                'harga_satuan_beli' => 36000.00,
                'diskon_1' => 5.00,
                'diskon_2' => 0.00,
                'ppn' => 11.00,
                'no_batch' => 'ACT-2601',
                'expired_date' => '2027-01-31',
                'harga_beli_unit' => 12654.00,
                'subtotal' => 113886.00,
            ],
            [
                'penerimaan_id' => 2,
                'produk_id' => 7,
                'qty' => 10,
                'harga_satuan_beli' => 83400.00,
                'diskon_1' => 5.00,
                'diskon_2' => 0.00,
                'ppn' => 11.00,
                'no_batch' => 'NRB-2606',
                'expired_date' => '2028-04-30',
                'harga_beli_unit' => 88000.00,
                'subtotal' => 869213.00,
            ],
            [
                'penerimaan_id' => 3,
                'produk_id' => 5,
                'qty' => 8,
                'harga_satuan_beli' => 48000.00,
                'diskon_1' => 0.00,
                'diskon_2' => 0.00,
                'ppn' => 0.00,
                'no_batch' => 'OMR-2602',
                'expired_date' => '2029-12-31',
                'harga_beli_unit' => 48000.00,
                'subtotal' => 384000.00,
            ],
        ];

        foreach ($details as $detail) {
            DetailPenerimaan::create($detail);
        }
    }
}
