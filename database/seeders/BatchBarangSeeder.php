<?php

namespace Database\Seeders;

use App\Models\BatchBarang;
use Illuminate\Database\Seeder;

class BatchBarangSeeder extends Seeder
{
    public function run(): void
    {
        $batches = [
            ['id_barang' => 1, 'nomor_batch' => 'PCM-2601', 'tanggal_kadaluarsa' => '2027-06-30', 'stok' => 22, 'status_karantina' => false],
            ['id_barang' => 1, 'nomor_batch' => 'PCM-2608', 'tanggal_kadaluarsa' => '2028-02-29', 'stok' => 30, 'status_karantina' => false],
            ['id_barang' => 2, 'nomor_batch' => 'AMX-2509', 'tanggal_kadaluarsa' => '2026-11-30', 'stok' => 5, 'status_karantina' => true],
            ['id_barang' => 2, 'nomor_batch' => 'AMX-2603', 'tanggal_kadaluarsa' => '2027-10-31', 'stok' => 24, 'status_karantina' => false],
            ['id_barang' => 3, 'nomor_batch' => 'ACT-2601', 'tanggal_kadaluarsa' => '2027-01-31', 'stok' => 6, 'status_karantina' => false],
            ['id_barang' => 4, 'nomor_batch' => 'MHP-2604', 'tanggal_kadaluarsa' => '2027-09-30', 'stok' => 12, 'status_karantina' => false],
            ['id_barang' => 5, 'nomor_batch' => 'OMR-2602', 'tanggal_kadaluarsa' => '2029-12-31', 'stok' => 8, 'status_karantina' => false],
            ['id_barang' => 6, 'nomor_batch' => 'AML-2605', 'tanggal_kadaluarsa' => '2027-05-31', 'stok' => 0, 'status_karantina' => false],
            ['id_barang' => 7, 'nomor_batch' => 'NRB-2606', 'tanggal_kadaluarsa' => '2028-04-30', 'stok' => 9, 'status_karantina' => false],
        ];

        foreach ($batches as $batch) {
            BatchBarang::create($batch);
        }
    }
}
