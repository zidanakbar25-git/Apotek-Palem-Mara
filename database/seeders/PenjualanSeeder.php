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
                'id_user' => 4,
                'no_transaksi' => 'TRX-261205-001',
                'tanggal' => '2026-12-05',
                'waktu' => '09:15:00',
                'shift' => 'Pagi',
                'total' => 54000.00,
                'uang_diterima' => 60000.00,
                'kembalian' => 6000.00,
                'status' => 'Retur Sebagian',
                'alasan_batal' => null,
            ],
            [
                'id_user' => 2,
                'no_transaksi' => 'TRX-261204-002',
                'tanggal' => '2026-12-04',
                'waktu' => '10:40:00',
                'shift' => 'Pagi',
                'total' => 154500.00,
                'uang_diterima' => 200000.00,
                'kembalian' => 45500.00,
                'status' => 'Selesai',
                'alasan_batal' => null,
            ],
            [
                'id_user' => 4,
                'no_transaksi' => 'TRX-261203-002',
                'tanggal' => '2026-12-03',
                'waktu' => '16:20:00',
                'shift' => 'Malam',
                'total' => 150000.00,
                'uang_diterima' => 150000.00,
                'kembalian' => 0.00,
                'status' => 'Selesai',
                'alasan_batal' => null,
            ],
            [
                'id_user' => 4,
                'no_transaksi' => 'TRX-261202-001',
                'tanggal' => '2026-12-02',
                'waktu' => '18:05:00',
                'shift' => 'Malam',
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
