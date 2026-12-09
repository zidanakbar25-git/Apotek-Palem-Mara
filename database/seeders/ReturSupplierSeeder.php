<?php

namespace Database\Seeders;

use App\Models\ReturSupplier;
use Illuminate\Database\Seeder;

class ReturSupplierSeeder extends Seeder
{
    public function run(): void
    {
        ReturSupplier::create([
            'id_penerimaan' => 2,
            'id_batch_barang' => 5,
            'id_user' => 2,
            'tanggal' => '2026-11-29',
            'jumlah' => 1,
            'nilai_retur' => 12654.00,
            'alasan' => '1 botol segel tutup rusak saat penerimaan dari PBF',
        ]);
    }
}
