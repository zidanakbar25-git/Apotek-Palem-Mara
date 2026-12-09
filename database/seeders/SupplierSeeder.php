<?php

namespace Database\Seeders;

use App\Models\Supplier;
use Illuminate\Database\Seeder;

class SupplierSeeder extends Seeder
{
    public function run(): void
    {
        $suppliers = [
            [
                'nama_supplier' => 'PT Kimia Farma Trading',
                'kontak' => '022-6651234',
                'jenis_supplier' => 'Kredit',
                'tenor_kredit' => 30,
            ],
            [
                'nama_supplier' => 'PBF Anugrah Argon Medica',
                'kontak' => '022-6655678',
                'jenis_supplier' => 'COD',
                'tenor_kredit' => 0,
            ],
            [
                'nama_supplier' => 'CV Herbal Sehat Nusantara',
                'kontak' => '022-6659012',
                'jenis_supplier' => 'Konsinyasi',
                'tenor_kredit' => 0,
            ],
        ];

        foreach ($suppliers as $supplier) {
            Supplier::create($supplier);
        }
    }
}
