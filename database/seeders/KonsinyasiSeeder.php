<?php

namespace Database\Seeders;

use App\Models\Konsinyasi;
use Illuminate\Database\Seeder;

class KonsinyasiSeeder extends Seeder
{
    public function run(): void
    {
        $konsinyasis = [
            [
                'kode' => 'KNS-01',
                'supplier_id' => 3,
                'no_kontra_bon' => 'KB-HS-2611',
                'tanggal_faktur' => '2026-11-20',
                'tanggal_bayar' => '2026-11-28',
                'nominal' => 220000.00,
                'tanggal_lunas' => '2026-11-28',
                'status' => 'Lunas',
            ],
            [
                'kode' => 'KNS-02',
                'supplier_id' => 3,
                'no_kontra_bon' => 'KB-HS-2612',
                'tanggal_faktur' => '2026-12-01',
                'tanggal_bayar' => null,
                'nominal' => 110000.00,
                'tanggal_lunas' => null,
                'status' => 'Tidak Lunas',
            ],
        ];

        foreach ($konsinyasis as $konsinyasi) {
            Konsinyasi::create($konsinyasi);
        }
    }
}
