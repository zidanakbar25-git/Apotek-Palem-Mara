<?php

namespace Database\Seeders;

use App\Models\ReturPenjualan;
use Illuminate\Database\Seeder;

class ReturPenjualanSeeder extends Seeder
{
    public function run(): void
    {
        ReturPenjualan::create([
            'id_penjualan' => 1,
            'id_user' => 2,
            'tanggal' => '2026-12-05 11:20:00',
            'kembalikan_stok' => true,
            'alasan' => 'Pasien kelebihan beli 1 strip, kemasan masih tersegel utuh',
            'total_retur' => 8000.00,
        ]);
    }
}
