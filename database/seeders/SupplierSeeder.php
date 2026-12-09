<?php

namespace Database\Seeders;

use App\Models\Supplier;
use Illuminate\Database\Seeder;

class SupplierSeeder extends Seeder
{
    public function run(): void
    {
        $suppliers = [
            ['kode' => 'SUP-01', 'nama' => 'PT Kimia Farma Trading', 'kontak' => '022-6651234', 'jenis' => 'Kredit', 'is_active' => true],
            ['kode' => 'SUP-02', 'nama' => 'PBF Anugrah Argon Medica', 'kontak' => '022-6655678', 'jenis' => 'COD', 'is_active' => true],
            ['kode' => 'SUP-03', 'nama' => 'CV Herbal Sehat Nusantara', 'kontak' => '022-6659012', 'jenis' => 'Konsinyasi', 'is_active' => true],
        ];

        foreach ($suppliers as $supplier) {
            Supplier::create($supplier);
        }
    }
}
