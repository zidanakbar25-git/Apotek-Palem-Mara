<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use Illuminate\Database\Seeder;

class AuditLogSeeder extends Seeder
{
    public function run(): void
    {
        $logs = [
            [
                'waktu' => '2026-09-30 18:10:00',
                'user_id' => 2,
                'role' => 'Apoteker',
                'tipe' => 'Penyesuaian Stok',
                'referensi' => 'OPN-2026-Q3',
                'detail' => 'Validasi Final Opname Q3: Paracetamol 500mg selisih -1 strip (1 strip rusak kemasan)',
            ],
            [
                'waktu' => '2026-11-28 10:20:00',
                'user_id' => 3,
                'role' => 'Staff',
                'tipe' => 'Harga Beli',
                'referensi' => 'OBT-003',
                'detail' => 'Actifed Plus Expectorant: Rp 12.200 → Rp 12.654 (Barang Masuk FKT-KF-1188)',
            ],
            [
                'waktu' => '2026-11-28 10:25:00',
                'user_id' => 3,
                'role' => 'Staff',
                'tipe' => 'Harga Jual',
                'referensi' => 'OBT-003',
                'detail' => 'Actifed Plus Expectorant: Rp 16.000 → Rp 16.500 (via Kalkulator di Card Obat)',
            ],
        ];

        foreach ($logs as $log) {
            AuditLog::create($log);
        }
    }
}
