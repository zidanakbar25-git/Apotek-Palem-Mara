<?php

namespace Database\Seeders;

use App\Models\Penjualan;
use Illuminate\Database\Seeder;

class PenjualanSeeder extends Seeder
{
    public function run(): void
    {
        $penjualans = [
            [
                'no_transaksi' => 'TRX-261205-001',
                'tanggal_transaksi' => '2026-12-05 09:15:00',
                'shift' => 'Pagi',
                'user_id' => 4, // Budi Santoso (Kasir)
                'total' => 54000.00,
                'uang_diterima' => 60000.00,
                'kembalian' => 6000.00,
                'status' => 'Selesai',
                'alasan_batal' => null,
            ],
            [
                'no_transaksi' => 'TRX-261204-002',
                'tanggal_transaksi' => '2026-12-04 10:40:00',
                'shift' => 'Pagi',
                'user_id' => 2, // Apt. Rina Sari
                'total' => 154500.00,
                'uang_diterima' => 200000.00,
                'kembalian' => 45500.00,
                'status' => 'Selesai',
                'alasan_batal' => null,
            ],
            [
                'no_transaksi' => 'TRX-261203-002',
                'tanggal_transaksi' => '2026-12-03 16:20:00',
                'shift' => 'Malam',
                'user_id' => 4, // Budi Santoso (Kasir)
                'total' => 150000.00,
                'uang_diterima' => 150000.00,
                'kembalian' => 0.00,
                'status' => 'Selesai',
                'alasan_batal' => null,
            ],
            [
                'no_transaksi' => 'TRX-261202-001',
                'tanggal_transaksi' => '2026-12-02 18:05:00',
                'shift' => 'Malam',
                'user_id' => 4, // Budi Santoso (Kasir)
                'total' => 115000.00,
                'uang_diterima' => 120000.00,
                'kembalian' => 5000.00,
                'status' => 'Selesai',
                'alasan_batal' => null,
            ],
        ];

        foreach ($penjualans as $penjualan) {
            Penjualan::create($penjualan);
        }
    }
}
