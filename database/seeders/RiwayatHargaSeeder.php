<?php

namespace Database\Seeders;

use App\Models\RiwayatHarga;
use Illuminate\Database\Seeder;

class RiwayatHargaSeeder extends Seeder
{
    public function run(): void
    {
        $riwayats = [
            [
                'id_barang' => 1,
                'id_user' => 2,
                'jenis_harga' => 'Harga Beli',
                'referensi' => 'FKT-KF-1102',
                'harga_lama' => 6000.00,
                'harga_baru' => 6200.00,
                'tanggal_perubahan' => '2026-11-10 09:00:00',
            ],
            [
                'id_barang' => 2,
                'id_user' => 3,
                'jenis_harga' => 'Harga Beli',
                'referensi' => 'FKT-KF-1188',
                'harga_lama' => 11200.00,
                'harga_baru' => 11500.00,
                'tanggal_perubahan' => '2026-11-28 10:15:00',
            ],
            [
                'id_barang' => 3,
                'id_user' => 3,
                'jenis_harga' => 'Harga Beli',
                'referensi' => 'FKT-KF-1188',
                'harga_lama' => 12200.00,
                'harga_baru' => 12654.00,
                'tanggal_perubahan' => '2026-11-28 10:20:00',
            ],
            [
                'id_barang' => 3,
                'id_user' => 3,
                'jenis_harga' => 'Harga Jual',
                'referensi' => 'OBT-003',
                'harga_lama' => 16000.00,
                'harga_baru' => 16500.00,
                'tanggal_perubahan' => '2026-11-28 10:25:00',
            ],
            [
                'id_barang' => 4,
                'id_user' => 2,
                'jenis_harga' => 'Harga Beli',
                'referensi' => 'KB-HS-2611',
                'harga_lama' => 52000.00,
                'harga_baru' => 55000.00,
                'tanggal_perubahan' => '2026-11-15 11:00:00',
            ],
            [
                'id_barang' => 5,
                'id_user' => 3,
                'jenis_harga' => 'Harga Beli',
                'referensi' => 'FKT-AA-0412',
                'harga_lama' => 47500.00,
                'harga_baru' => 48000.00,
                'tanggal_perubahan' => '2026-12-02 11:05:00',
            ],
            [
                'id_barang' => 6,
                'id_user' => 3,
                'jenis_harga' => 'Harga Beli',
                'referensi' => 'FKT-AA-0390',
                'harga_lama' => 9200.00,
                'harga_baru' => 9500.00,
                'tanggal_perubahan' => '2026-11-05 14:30:00',
            ],
            [
                'id_barang' => 7,
                'id_user' => 3,
                'jenis_harga' => 'Harga Beli',
                'referensi' => 'FKT-KF-1188',
                'harga_lama' => 86000.00,
                'harga_baru' => 88000.00,
                'tanggal_perubahan' => '2026-11-28 10:18:00',
            ],
        ];

        foreach ($riwayats as $riwayat) {
            RiwayatHarga::create($riwayat);
        }
    }
}
