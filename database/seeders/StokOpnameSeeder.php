<?php

namespace Database\Seeders;

use App\Models\StokOpname;
use Illuminate\Database\Seeder;

class StokOpnameSeeder extends Seeder
{
    public function run(): void
    {
        StokOpname::create([
            'kode' => 'OPN-2026-Q3',
            'periode' => '2026-Q3',
            'label' => 'Triwulan III 2026 (Jul–Sep 2026)',
            'status' => 'Final',
            'submitted_by' => 3, // Siti Rahmawati
            'confirmed_by' => 2, // Apt. Rina Sari
            'confirmed_at' => '2026-09-30 18:10:00',
        ]);

        StokOpname::create([
            'kode' => 'OPN-2026-Q4',
            'periode' => '2026-Q4',
            'label' => 'Triwulan IV 2026 (Okt–Des 2026)',
            'status' => 'Draf',
            'submitted_by' => 3, // Siti Rahmawati
            'confirmed_by' => null,
            'confirmed_at' => null,
        ]);
    }
}
