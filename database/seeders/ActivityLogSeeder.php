<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use Illuminate\Database\Seeder;

class ActivityLogSeeder extends Seeder
{
    public function run(): void
    {
        $logs = [
            [
                'id_user' => 2,
                'tanggal' => '2026-09-30 18:10:00',
                'role_snapshot' => 'Apoteker',
                'aktivitas' => 'Penyesuaian Stok',
                'referensi' => '2026-Q3',
                'keterangan' => 'Validasi Final Opname Q3: Paracetamol 500mg Batch PCM-2601 selisih -1 strip (1 strip rusak kemasan)',
            ],
            [
                'id_user' => 3,
                'tanggal' => '2026-11-28 10:20:00',
                'role_snapshot' => 'Staff',
                'aktivitas' => 'Harga Beli',
                'referensi' => 'OBT-003',
                'keterangan' => 'Actifed Plus Expectorant 60ml: Rp 12.200 -> Rp 12.654 (Barang Masuk FKT-KF-1188)',
            ],
            [
                'id_user' => 3,
                'tanggal' => '2026-11-28 10:25:00',
                'role_snapshot' => 'Staff',
                'aktivitas' => 'Harga Jual',
                'referensi' => 'OBT-003',
                'keterangan' => 'Actifed Plus Expectorant 60ml: Rp 16.000 -> Rp 16.500 (via Kalkulator Harga)',
            ],
            [
                'id_user' => 2,
                'tanggal' => '2026-12-05 11:20:00',
                'role_snapshot' => 'Apoteker',
                'aktivitas' => 'Pembatalan/Retur',
                'referensi' => 'TRX-261205-001',
                'keterangan' => 'Retur sebagian 1 strip Paracetamol 500mg Batch PCM-2601 (dikembalikan ke stok)',
            ],
        ];

        foreach ($logs as $log) {
            ActivityLog::create($log);
        }
    }
}
