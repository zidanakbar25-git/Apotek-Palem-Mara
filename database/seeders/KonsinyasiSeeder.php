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
                'id_supplier' => 3,
                'id_user' => 2,
                'no_kontra_bon' => 'KB-HS-2611',
                'tanggal_faktur' => '2026-11-20',
                'tanggal_dibayar' => '2026-11-28',
                'tanggal_lunas' => '2026-11-28',
                'jumlah_tagihan' => 220000.00,
                'status' => 'Lunas',
            ],
            [
                'id_supplier' => 3,
                'id_user' => null,
                'no_kontra_bon' => 'KB-HS-2612',
                'tanggal_faktur' => '2026-12-01',
                'tanggal_dibayar' => null,
                'tanggal_lunas' => null,
                'jumlah_tagihan' => 110000.00,
                'status' => 'Tidak Lunas',
            ],
        ];

        foreach ($konsinyasis as $konsinyasi) {
            Konsinyasi::create($konsinyasi);
        }
    }
}
