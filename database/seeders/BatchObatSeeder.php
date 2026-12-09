<?php

namespace Database\Seeders;

use App\Models\BatchObat;
use Illuminate\Database\Seeder;

class BatchObatSeeder extends Seeder
{
    public function run(): void
    {
        $batches = [
            ['produk_id' => 1, 'no_batch' => 'PCM-2601', 'expired_date' => '2027-06-30', 'qty' => 22, 'is_quarantined' => false],
            ['produk_id' => 1, 'no_batch' => 'PCM-2608', 'expired_date' => '2028-02-29', 'qty' => 30, 'is_quarantined' => false],
            ['produk_id' => 2, 'no_batch' => 'AMX-2509', 'expired_date' => '2026-11-30', 'qty' => 5, 'is_quarantined' => false],
            ['produk_id' => 2, 'no_batch' => 'AMX-2603', 'expired_date' => '2027-10-31', 'qty' => 24, 'is_quarantined' => false],
            ['produk_id' => 3, 'no_batch' => 'ACT-2601', 'expired_date' => '2027-01-31', 'qty' => 6, 'is_quarantined' => false],
            ['produk_id' => 4, 'no_batch' => 'MHP-2604', 'expired_date' => '2027-09-30', 'qty' => 12, 'is_quarantined' => false],
            ['produk_id' => 5, 'no_batch' => 'OMR-2602', 'expired_date' => '2029-12-31', 'qty' => 8, 'is_quarantined' => false],
            ['produk_id' => 6, 'no_batch' => 'AML-2605', 'expired_date' => '2027-05-31', 'qty' => 0, 'is_quarantined' => false],
            ['produk_id' => 7, 'no_batch' => 'NRB-2606', 'expired_date' => '2028-04-30', 'qty' => 9, 'is_quarantined' => false],
        ];

        foreach ($batches as $batch) {
            BatchObat::create($batch);
        }
    }
}
