<?php

namespace Tests\Unit\Services;

use App\Models\Barang;
use App\Models\BatchBarang;
use App\Models\Kategori;
use App\Models\Satuan;
use App\Models\Supplier;
use App\Services\DaftarBelanjaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DaftarBelanjaServiceTest extends TestCase
{
    use RefreshDatabase;

    private DaftarBelanjaService $service;

    private Kategori $kategori;

    private Satuan $satuanBox;

    private Satuan $satuanStrip;

    private Supplier $supplierA;

    private Supplier $supplierB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new DaftarBelanjaService;

        $this->kategori = Kategori::create([
            'nama_kategori' => 'Fast Moving',
            'margin_min' => 15,
            'margin_max' => 30,
        ]);

        $this->satuanBox = Satuan::create(['nama_satuan' => 'Box']);
        $this->satuanStrip = Satuan::create(['nama_satuan' => 'Strip']);

        $this->supplierA = Supplier::create([
            'nama_supplier' => 'PT Anugrah Argon Medica',
            'kontak' => '022-777111',
            'jenis_supplier' => 'Kredit',
            'tenor_kredit' => 30,
        ]);

        $this->supplierB = Supplier::create([
            'nama_supplier' => 'PT Enseval Putera Megatrading',
            'kontak' => '022-888222',
            'jenis_supplier' => 'COD',
            'tenor_kredit' => 0,
        ]);
    }

    public function test_otomatis_mendeteksi_barang_aktif_habis_menipis_kedaluwarsa_dan_mengecualikan_aman_atau_nonaktif(): void
    {
        // 1. Aktif & Stok Habis (0) -> masuk pemicu Stok Habis
        $barangHabis = $this->createBarang('OBT-HBS', 'Amlodipine 5mg', $this->supplierA, 10, 'Aktif');
        $this->createBatch($barangHabis, 'B-HBS', 6, 0);

        // 2. Aktif & Stok Menipis (<= stok_minimum) -> masuk pemicu Stok Menipis
        $barangMenipis = $this->createBarang('OBT-MNP', 'Actifed Sirup', $this->supplierA, 8, 'Aktif');
        $this->createBatch($barangMenipis, 'B-MNP', 5, 8);

        // 3. Aktif & Hanya punya batch kedaluwarsa (stok aktif aman > stok_minimum) -> masuk pemicu Kedaluwarsa
        $barangEd = $this->createBarang('OBT-ED', 'Amoxicillin 500mg', $this->supplierB, 10, 'Aktif');
        $this->createBatch($barangEd, 'B-ED-AKTIF', 10, 24);
        $this->createBatch($barangEd, 'B-ED-LAMA', -2, 5);

        // 4. Aktif & Stok Menipis + Kedaluwarsa -> kedua label pemicu muncul
        $barangGanda = $this->createBarang('OBT-GND', 'Cetirizine 10mg', $this->supplierB, 10, 'Aktif');
        $this->createBatch($barangGanda, 'B-GND-AKTIF', 8, 4);
        $this->createBatch($barangGanda, 'B-GND-ED', -1, 3);

        // 5. Aktif & Aman (> stok_minimum, tidak ada ED) -> TIDAK masuk
        $barangAman = $this->createBarang('OBT-AMN', 'Paracetamol 500mg', $this->supplierA, 10, 'Aktif');
        $this->createBatch($barangAman, 'B-AMN', 12, 50);

        // 6. Nonaktif & Stok 0 -> TIDAK masuk
        $this->createBarang('OBT-NON', 'Obat Nonaktif', $this->supplierA, 10, 'Nonaktif');

        $result = $this->service->getGroupedBySupplier();

        $this->assertSame(4, $result['summary']['total_items']);
        $this->assertSame(2, $result['summary']['total_suppliers']);
        $this->assertSame(1, $result['summary']['count_habis']);
        $this->assertSame(2, $result['summary']['count_menipis']);
        $this->assertSame(2, $result['summary']['count_kedaluwarsa']);
        $this->assertSame(2, $result['summary']['total_expired_batches']);

        $itemsByKode = $result['items']->keyBy('kode_barang');

        $this->assertSame(['Stok Habis'], $itemsByKode['OBT-HBS']['pemicu_codes']);
        $this->assertSame(['Stok Menipis'], $itemsByKode['OBT-MNP']['pemicu_codes']);
        $this->assertSame(['Kedaluwarsa'], $itemsByKode['OBT-ED']['pemicu_codes']);
        $this->assertSame(['Stok Menipis', 'Kedaluwarsa'], $itemsByKode['OBT-GND']['pemicu_codes']);
        $this->assertFalse($itemsByKode->has('OBT-AMN'));
        $this->assertFalse($itemsByKode->has('OBT-NON'));

        // Cek pengelompokan per supplier utama
        $groupsBySupplier = $result['groups']->keyBy('id_supplier');
        $this->assertCount(2, $groupsBySupplier[$this->supplierA->id_supplier]['items']);
        $this->assertCount(2, $groupsBySupplier[$this->supplierB->id_supplier]['items']);
    }

    public function test_rumus_usulan_qty_mengikuti_config_tbc(): void
    {
        $barang = $this->createBarang('OBT-QTY', 'Vitamin C', $this->supplierA, 10, 'Aktif');

        // Default config: multiplier=2, include_expired_replacement=true, min_qty=1
        // Stok aktif 4, stok min 10 -> target 20, deficit 16 + ED 3 = 19
        $this->assertSame(19, $this->service->calculateSuggestedQty($barang, 4, 3));

        // Ubah config multiplier menjadi 3 & matikan penggantian ED
        config()->set('apotek.daftar_belanja.target_stok_multiplier', 3);
        config()->set('apotek.daftar_belanja.include_expired_replacement', false);

        // Target 30, deficit 26 + ED 0 = 26
        $this->assertSame(26, $this->service->calculateSuggestedQty($barang, 4, 3));

        // Jika stok aktif sudah aman (> target) dan penggantian ED mati, tetap minimal min_qty
        config()->set('apotek.daftar_belanja.min_qty', 2);
        $this->assertSame(2, $this->service->calculateSuggestedQty($barang, 40, 5));
    }

    private function createBarang(
        string $kode,
        string $nama,
        Supplier $supplier,
        int $stokMinimum,
        string $status,
    ): Barang {
        return Barang::create([
            'kode_barang' => $kode,
            'nama_barang' => $nama,
            'kandungan' => 'Zat aktif uji',
            'bentuk_sediaan' => 'Tablet',
            'jenis_barang' => 'Obat Biasa',
            'golongan_obat' => 'Bebas',
            'id_kategori' => $this->kategori->id_kategori,
            'id_supplier' => $supplier->id_supplier,
            'id_satuan_beli' => $this->satuanBox->id_satuan,
            'id_satuan_jual' => $this->satuanStrip->id_satuan,
            'isi_per_kemasan' => 10,
            'harga_beli' => 5000,
            'harga_jual' => 7000,
            'stok_minimum' => $stokMinimum,
            'status' => $status,
        ]);
    }

    private function createBatch(Barang $barang, string $nomorBatch, int $monthsOffset, int $stok): BatchBarang
    {
        $date = $monthsOffset >= 0
            ? Carbon::now('Asia/Jakarta')->addMonths($monthsOffset)->endOfMonth()->toDateString()
            : Carbon::now('Asia/Jakarta')->subMonths(abs($monthsOffset))->endOfMonth()->toDateString();

        return BatchBarang::create([
            'id_barang' => $barang->id_barang,
            'nomor_batch' => $nomorBatch,
            'tanggal_kadaluarsa' => $date,
            'stok' => $stok,
            'status_karantina' => false,
        ]);
    }
}
