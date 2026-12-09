<?php

namespace Database\Seeders;

use App\Models\Kategori;
use Illuminate\Database\Seeder;

class KategoriSeeder extends Seeder
{
    public function run(): void
    {
        $kategoris = [
            ['nama_kategori' => 'Fast Moving', 'margin_min' => 15.00, 'margin_max' => 30.00],
            ['nama_kategori' => 'Low Moving', 'margin_min' => 10.00, 'margin_max' => 50.00],
            ['nama_kategori' => 'Barang > Rp80 Ribu', 'margin_min' => 10.00, 'margin_max' => 25.00],
            ['nama_kategori' => 'Pertimbangan Khusus', 'margin_min' => 10.00, 'margin_max' => 30.00],
            ['nama_kategori' => 'Konsinyasi (Manual)', 'margin_min' => 0.00, 'margin_max' => 100.00],
            ['nama_kategori' => 'Alat Kesehatan', 'margin_min' => 20.00, 'margin_max' => 45.00],
        ];

        foreach ($kategoris as $kategori) {
            Kategori::create($kategori);
        }
    }
}
