<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            // 1. Master Data & Auth
            UserSeeder::class,
            KategoriSeeder::class,
            SatuanSeeder::class,
            SupplierSeeder::class,

            // 2. Katalog Obat, Riwayat Harga & Batch
            ProdukSeeder::class,
            RiwayatHargaBeliSeeder::class,
            BatchObatSeeder::class,

            // 3. Defekta, Penerimaan Barang Masuk & Kartu Stok
            DaftarBelanjaSeeder::class,
            PenerimaanSeeder::class,
            DetailPenerimaanSeeder::class,
            KartuStokSeeder::class,

            // 4. Stock Opname Triwulanan
            StokOpnameSeeder::class,
            DetailStokOpnameSeeder::class,

            // 5. Penjualan POS
            PenjualanSeeder::class,
            DetailPenjualanSeeder::class,

            // 6. Konsinyasi, Pengeluaran, Impor & Audit Log
            KonsinyasiSeeder::class,
            PengeluaranSeeder::class,
            RiwayatImporSeeder::class,
            AuditLogSeeder::class,
        ]);
    }
}
