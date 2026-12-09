<?php

namespace Database\Seeders;

use App\Models\Satuan;
use Illuminate\Database\Seeder;

class SatuanSeeder extends Seeder
{
    public function run(): void
    {
        $satuans = ['Strip', 'Botol', 'Tablet', 'Box', 'Tube', 'Sachet', 'Unit'];

        foreach ($satuans as $namaSatuan) {
            Satuan::create(['nama_satuan' => $namaSatuan]);
        }
    }
}
