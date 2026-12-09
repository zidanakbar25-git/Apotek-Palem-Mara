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
            // 1. Master Data & User
            UserSeeder::class,
            KategoriSeeder::class,
            SatuanSeeder::class,
            SupplierSeeder::class,

            // 2. Katalog Barang, Riwayat Harga & Batch
            BarangSeeder::class,
            RiwayatHargaSeeder::class,
            BatchBarangSeeder::class,

            // 3. Defekta, Penerimaan Barang Masuk, Retur Supplier & Kartu Stok
            DaftarBelanjaSeeder::class,
            PenerimaanSeeder::class,
            DetailPenerimaanSeeder::class,
            ReturSupplierSeeder::class,
            KartuStokSeeder::class,

            // 4. Stock Opname Triwulanan
            StockOpnameSeeder::class,
            DetailStockOpnameSeeder::class,

            // 5. Penjualan POS, FEFO Batch & Retur Penjualan
            PenjualanSeeder::class,
            DetailPenjualanSeeder::class,
            DetailPenjualanBatchSeeder::class,
            ReturPenjualanSeeder::class,
            DetailReturPenjualanSeeder::class,

            // 6. Konsinyasi, Pengeluaran, Riwayat Impor & Activity Log
            KonsinyasiSeeder::class,
            PengeluaranSeeder::class,
            RiwayatImporSeeder::class,
            ActivityLogSeeder::class,
        ]);
    }
}
