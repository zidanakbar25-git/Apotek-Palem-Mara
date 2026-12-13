<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\PenerimaanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PenerimaanBarangTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected int $supplierId;
    protected int $barangId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'role' => 'Apoteker',
            'status' => 'Aktif',
        ]);

        $kategoriId = DB::table('kategori')->insertGetId([
            'nama_kategori' => 'Obat Tablet Test',
            'margin_min' => 10,
            'margin_max' => 30,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_kategori');

        $this->supplierId = DB::table('supplier')->insertGetId([
            'nama_supplier' => 'PT Supplier Test',
            'kontak' => '081234567890',
            'jenis_supplier' => 'Kredit',
            'tenor_kredit' => 30,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_supplier');

        $satuanBeliId = DB::table('satuan')->insertGetId([
            'nama_satuan' => 'Dus Test',
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_satuan');

        $satuanJualId = DB::table('satuan')->insertGetId([
            'nama_satuan' => 'Tablet Test',
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_satuan');

        $this->barangId = DB::table('barang')->insertGetId([
            'kode_barang' => 'OBT-TEST-001',
            'nama_barang' => 'Paracetamol Test',
            'kandungan' => 'Paracetamol 500 mg',
            'bentuk_sediaan' => 'Tablet',
            'jenis_barang' => 'Obat Biasa',
            'golongan_obat' => 'Bebas',
            'id_kategori' => $kategoriId,
            'id_supplier' => $this->supplierId,
            'id_satuan_beli' => $satuanBeliId,
            'id_satuan_jual' => $satuanJualId,
            'isi_per_kemasan' => 10,
            'harga_beli' => 8000,
            'harga_jual' => 12000,
            'stok_minimum' => 5,
            'status' => 'Aktif',
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_barang');
    }

    /**
     * Membuat data penerimaan untuk pengujian.
     */
    protected function dataPenerimaan(
        string $nomorBatch = 'BATCH-001'
    ): array {
        return [
            'no_penerimaan' => 'TRM-TEST-001',
            'no_faktur' => 'FAKTUR-TEST-001',
            'id_supplier' => $this->supplierId,
            'jenis_sumber' => 'Faktur Kredit',
            'tanggal' => '2026-12-01',
            'tenor' => 30,

            'detail' => [
                [
                    'id_barang' => $this->barangId,
                    'nomor_batch' => $nomorBatch,
                    'tanggal_kadaluarsa' => '2028-12-31',
                    'jumlah_kemasan' => 2,
                    'harga_kemasan' => 100000,
                    'diskon_1' => 0,
                    'diskon_2' => 0,
                    'ppn' => 0,
                ],
            ],
        ];
    }

    /**
     * Penerimaan berhasil membuat header, detail, dan batch.
     */
    public function test_penerimaan_berhasil_disimpan(): void
    {
        $service = app(PenerimaanService::class);

        $penerimaan = $service->store(
            $this->dataPenerimaan(),
            (int) $this->user->getKey()
        );

        $this->assertDatabaseHas('penerimaan', [
            'id_penerimaan' => $penerimaan->id_penerimaan,
            'no_penerimaan' => 'TRM-TEST-001',
            'no_faktur' => 'FAKTUR-TEST-001',
            'id_supplier' => $this->supplierId,
            'total_penerimaan' => 200000,
        ]);

        $this->assertDatabaseHas('batch_barang', [
            'id_barang' => $this->barangId,
            'nomor_batch' => 'BATCH-001',
            'stok' => 20,
        ]);

        $this->assertDatabaseHas('detail_penerimaan', [
            'id_penerimaan' => $penerimaan->id_penerimaan,
            'id_barang' => $this->barangId,
            'jumlah_kemasan' => 2,
            'harga_beli_satuan' => 10000,
            'subtotal' => 200000,
        ]);
    }

    /**
     * Penerimaan menambah stok batch yang sudah ada.
     */
    public function test_penerimaan_menambah_stok_batch_lama(): void
    {
        $batchId = DB::table('batch_barang')->insertGetId([
            'id_barang' => $this->barangId,
            'nomor_batch' => 'BATCH-LAMA',
            'tanggal_kadaluarsa' => '2028-12-31',
            'stok' => 50,
            'status_karantina' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_batch_barang');

        $data = $this->dataPenerimaan('BATCH-LAMA');

        app(PenerimaanService::class)->store(
            $data,
            (int) $this->user->getKey()
        );

        $this->assertDatabaseHas('batch_barang', [
            'id_batch_barang' => $batchId,
            'stok' => 70,
        ]);

        $this->assertDatabaseCount('batch_barang', 1);
    }

    /**
     * Penerimaan mencatat mutasi barang masuk pada kartu stok.
     */
    public function test_penerimaan_mencatat_kartu_stok(): void
    {
        app(PenerimaanService::class)->store(
            $this->dataPenerimaan(),
            (int) $this->user->getKey()
        );

        $this->assertDatabaseHas('kartu_stok', [
            'id_barang' => $this->barangId,
            'id_user' => $this->user->getKey(),
            'jenis_mutasi' => 'Barang Masuk',
            'no_referensi' => 'FAKTUR-TEST-001',
            'qty_masuk' => 20,
            'qty_keluar' => 0,
            'stok_sebelum' => 0,
            'stok_sesudah' => 20,
        ]);
    }

    /**
     * Harga beli terakhir dan riwayat harga diperbarui.
     */
    public function test_harga_beli_terakhir_dan_riwayat_diperbarui(): void
    {
        app(PenerimaanService::class)->store(
            $this->dataPenerimaan(),
            (int) $this->user->getKey()
        );

        $this->assertDatabaseHas('barang', [
            'id_barang' => $this->barangId,
            'harga_beli' => 10000,
        ]);

        $this->assertDatabaseHas('riwayat_harga', [
            'id_barang' => $this->barangId,
            'id_user' => $this->user->getKey(),
            'jenis_harga' => 'Harga Beli',
            'referensi' => 'TRM-TEST-001',
            'harga_lama' => 8000,
            'harga_baru' => 10000,
        ]);
    }

    /**
     * Batch dengan tanggal kedaluwarsa berbeda harus ditolak.
     */
    public function test_batch_dengan_kadaluarsa_berbeda_ditolak(): void
    {
        DB::table('batch_barang')->insert([
            'id_barang' => $this->barangId,
            'nomor_batch' => 'BATCH-EXISTING',
            'tanggal_kadaluarsa' => '2028-12-31',
            'stok' => 10,
            'status_karantina' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $data = $this->dataPenerimaan('BATCH-EXISTING');

        $data['detail'][0]['tanggal_kadaluarsa'] = '2029-12-31';

        try {
            app(PenerimaanService::class)->store(
                $data,
                (int) $this->user->getKey()
            );

            $this->fail('Seharusnya penerimaan ditolak.');
        } catch (ValidationException $exception) {
            $this->assertNotEmpty($exception->errors());
        }

        $this->assertDatabaseMissing('penerimaan', [
            'no_penerimaan' => 'TRM-TEST-001',
        ]);

        $this->assertDatabaseHas('batch_barang', [
            'nomor_batch' => 'BATCH-EXISTING',
            'stok' => 10,
        ]);
    }
}
