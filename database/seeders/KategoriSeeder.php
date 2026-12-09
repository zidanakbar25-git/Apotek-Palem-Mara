<?php

namespace Database\Seeders;

use App\Models\Kategori;
use Illuminate\Database\Seeder;

class KategoriSeeder extends Seeder
{
    public function run(): void
    {
        $kategoris = [
            ['kode' => 'CAT-1', 'nama' => 'Fast Moving', 'min_margin' => 15, 'max_margin' => 30],
            ['kode' => 'CAT-2', 'nama' => 'Low Moving', 'min_margin' => 10, 'max_margin' => 50],
            ['kode' => 'CAT-3', 'nama' => 'Barang > Rp80 Ribu', 'min_margin' => 10, 'max_margin' => 25],
            ['kode' => 'CAT-4', 'nama' => 'Pertimbangan Khusus', 'min_margin' => 10, 'max_margin' => 30],
            ['kode' => 'CAT-5', 'nama' => 'Konsinyasi (Manual)', 'min_margin' => 0, 'max_margin' => 100],
            ['kode' => 'CAT-6', 'nama' => 'Alat Kesehatan', 'min_margin' => 20, 'max_margin' => 45],
        ];

        foreach ($kategoris as $kategori) {
            Kategori::create($kategori);
        }
    }
}
