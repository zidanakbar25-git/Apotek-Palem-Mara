<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Barang;
use App\Models\BatchBarang;
use App\Models\DaftarBelanja;
use App\Models\DetailPenerimaan;
use App\Models\DetailPenjualan;
use App\Models\DetailPenjualanBatch;
use App\Models\DetailReturPenjualan;
use App\Models\DetailStockOpname;
use App\Models\KartuStok;
use App\Models\Kategori;
use App\Models\Konsinyasi;
use App\Models\Penerimaan;
use App\Models\Pengeluaran;
use App\Models\Penjualan;
use App\Models\ReturPenjualan;
use App\Models\ReturSupplier;
use App\Models\RiwayatHarga;
use App\Models\RiwayatImpor;
use App\Models\Satuan;
use App\Models\StockOpname;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ErdSchemaAndSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_erd_tables_and_columns_exist(): void
    {
        $expectedSchema = [
            'user' => ['id_user', 'nama_lengkap', 'username', 'password', 'role', 'status'],
            'kategori' => ['id_kategori', 'nama_kategori', 'margin_min', 'margin_max'],
            'satuan' => ['id_satuan', 'nama_satuan'],
            'supplier' => ['id_supplier', 'nama_supplier', 'kontak', 'jenis_supplier', 'tenor_kredit'],
            'barang' => ['id_barang', 'kode_barang', 'nama_barang', 'kandungan', 'bentuk_sediaan', 'jenis_barang', 'golongan_obat', 'id_kategori', 'id_supplier', 'id_satuan_beli', 'id_satuan_jual', 'isi_per_kemasan', 'harga_beli', 'harga_jual', 'stok_minimum', 'foto_url', 'status'],
            'riwayat_harga' => ['id_riwayat_harga', 'id_barang', 'id_user', 'jenis_harga', 'referensi', 'harga_lama', 'harga_baru', 'tanggal_perubahan'],
            'batch_barang' => ['id_batch_barang', 'id_barang', 'nomor_batch', 'tanggal_kadaluarsa', 'stok', 'status_karantina'],
            'daftar_belanja' => ['id_defekta', 'id_barang', 'id_supplier', 'id_user', 'pemicu', 'rencana_qty', 'status', 'catatan', 'tanggal_dibuat'],
            'penerimaan' => ['id_penerimaan', 'no_penerimaan', 'no_faktur', 'id_supplier', 'id_user', 'jenis_sumber', 'tanggal', 'tenor', 'tanggal_jatuh_tempo', 'tanggal_lunas', 'total_penerimaan', 'total_retur'],
            'detail_penerimaan' => ['id_detail_penerimaan', 'id_penerimaan', 'id_barang', 'id_batch_barang', 'jumlah_kemasan', 'harga_kemasan', 'diskon_1', 'diskon_2', 'ppn', 'harga_beli_satuan', 'subtotal'],
            'retur_supplier' => ['id_retur_supplier', 'id_penerimaan', 'id_batch_barang', 'id_user', 'tanggal', 'jumlah', 'nilai_retur', 'alasan'],
            'kartu_stok' => ['id_kartu_stok', 'id_barang', 'id_batch_barang', 'id_user', 'tanggal', 'jenis_mutasi', 'no_referensi', 'keterangan', 'qty_masuk', 'qty_keluar', 'stok_sebelum', 'stok_sesudah'],
            'stock_opname' => ['id_stock_opname', 'periode', 'label', 'cakupan', 'status', 'tanggal_dibuat', 'tanggal_konfirmasi', 'id_user_draf', 'id_user_validasi'],
            'detail_stock_opname' => ['id_detail_opname', 'id_stock_opname', 'id_batch_barang', 'stok_sistem', 'stok_fisik', 'selisih', 'harga_beli_snapshot', 'alasan'],
            'penjualan' => ['id_penjualan', 'id_user', 'no_transaksi', 'tanggal', 'waktu', 'shift', 'total', 'uang_diterima', 'kembalian', 'status', 'alasan_batal'],
            'detail_penjualan' => ['id_detail_penjualan', 'id_penjualan', 'id_barang', 'jumlah', 'jumlah_retur', 'harga_jual', 'harga_beli', 'subtotal'],
            'detail_penjualan_batch' => ['id_detail_penj_batch', 'id_detail_penjualan', 'id_batch_barang', 'jumlah_diambil', 'jumlah_diretur'],
            'retur_penjualan' => ['id_retur_jual', 'id_penjualan', 'id_user', 'tanggal', 'kembalikan_stok', 'alasan', 'total_retur'],
            'detail_retur_penjualan' => ['id_detail_retur_jual', 'id_retur_jual', 'id_detail_penjualan', 'id_batch_barang', 'jumlah_retur', 'subtotal_retur'],
            'konsinyasi' => ['id_konsinyasi', 'id_supplier', 'id_user', 'no_kontra_bon', 'tanggal_faktur', 'tanggal_dibayar', 'tanggal_lunas', 'jumlah_tagihan', 'status'],
            'pengeluaran' => ['id_pengeluaran', 'id_user', 'id_penerimaan', 'tanggal', 'jenis_pengeluaran', 'keterangan', 'jumlah'],
            'riwayat_impor' => ['id_impor', 'id_user', 'tanggal', 'nama_file', 'jumlah_berhasil', 'jumlah_gagal'],
            'activity_log' => ['id_activity', 'id_user', 'tanggal', 'role_snapshot', 'aktivitas', 'referensi', 'keterangan'],
        ];

        $this->assertCount(23, $expectedSchema);

        foreach ($expectedSchema as $table => $columns) {
            $this->assertTrue(Schema::hasTable($table), "Table [{$table}] does not exist.");
            $this->assertTrue(
                Schema::hasColumns($table, $columns),
                "Table [{$table}] is missing expected ERD columns."
            );
        }
    }

    public function test_database_seeder_populates_all_tables_and_eloquent_relations_resolve(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertGreaterThan(0, User::count());
        $this->assertGreaterThan(0, Kategori::count());
        $this->assertGreaterThan(0, Satuan::count());
        $this->assertGreaterThan(0, Supplier::count());
        $this->assertGreaterThan(0, Barang::count());
        $this->assertGreaterThan(0, RiwayatHarga::count());
        $this->assertGreaterThan(0, BatchBarang::count());
        $this->assertGreaterThan(0, DaftarBelanja::count());
        $this->assertGreaterThan(0, Penerimaan::count());
        $this->assertGreaterThan(0, DetailPenerimaan::count());
        $this->assertGreaterThan(0, ReturSupplier::count());
        $this->assertGreaterThan(0, KartuStok::count());
        $this->assertGreaterThan(0, StockOpname::count());
        $this->assertGreaterThan(0, DetailStockOpname::count());
        $this->assertGreaterThan(0, Penjualan::count());
        $this->assertGreaterThan(0, DetailPenjualan::count());
        $this->assertGreaterThan(0, DetailPenjualanBatch::count());
        $this->assertGreaterThan(0, ReturPenjualan::count());
        $this->assertGreaterThan(0, DetailReturPenjualan::count());
        $this->assertGreaterThan(0, Konsinyasi::count());
        $this->assertGreaterThan(0, Pengeluaran::count());
        $this->assertGreaterThan(0, RiwayatImpor::count());
        $this->assertGreaterThan(0, ActivityLog::count());

        $barang = Barang::with(['kategori', 'supplier', 'satuanBeli', 'satuanJual', 'batchBarang', 'riwayatHarga'])->firstOrFail();
        $this->assertNotNull($barang->kategori);
        $this->assertNotNull($barang->supplier);
        $this->assertNotNull($barang->satuanBeli);
        $this->assertNotNull($barang->satuanJual);
        $this->assertGreaterThan(0, $barang->batchBarang->count());

        $penjualan = Penjualan::with([
            'user',
            'detailPenjualan.barang',
            'detailPenjualan.detailPenjualanBatch.batchBarang',
            'returPenjualan.detailReturPenjualan.batchBarang',
        ])->firstOrFail();
        $this->assertNotNull($penjualan->user);
        $this->assertGreaterThan(0, $penjualan->detailPenjualan->count());
        $this->assertGreaterThan(0, $penjualan->detailPenjualan->first()->detailPenjualanBatch->count());
        $this->assertGreaterThan(0, $penjualan->returPenjualan->count());
        $this->assertGreaterThan(0, $penjualan->returPenjualan->first()->detailReturPenjualan->count());

        $penerimaanCod = Penerimaan::with(['supplier', 'user', 'detailPenerimaan.batchBarang', 'pengeluaran'])
            ->where('jenis_sumber', 'COD')
            ->firstOrFail();
        $this->assertNotNull($penerimaanCod->pengeluaran);
        $this->assertSame($penerimaanCod->id_penerimaan, $penerimaanCod->pengeluaran->id_penerimaan);

        $returSupplier = ReturSupplier::with(['penerimaan', 'batchBarang', 'user'])->firstOrFail();
        $this->assertNotNull($returSupplier->penerimaan);
        $this->assertNotNull($returSupplier->batchBarang);
        $this->assertNotNull($returSupplier->user);

        $opnameFinal = StockOpname::with(['userDraf', 'userValidasi', 'detailStockOpname.batchBarang'])
            ->where('status', 'Final')
            ->firstOrFail();
        $this->assertNotNull($opnameFinal->userDraf);
        $this->assertNotNull($opnameFinal->userValidasi);
        $this->assertGreaterThan(0, $opnameFinal->detailStockOpname->count());
        $this->assertNotNull($opnameFinal->detailStockOpname->first()->batchBarang);

        $factoryUser = User::factory()->create();
        $this->assertNotNull($factoryUser->id_user);
    }
}
