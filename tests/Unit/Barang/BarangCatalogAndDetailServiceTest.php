<?php

namespace Tests\Unit\Barang;

use App\Models\Barang;
use App\Models\BatchBarang;
use App\Models\Kategori;
use App\Models\RiwayatHarga;
use App\Models\Satuan;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Barang\BarangCatalogService;
use App\Services\Barang\BarangDetailService;
use App\Services\Barang\BarangPhotoService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BarangCatalogAndDetailServiceTest extends TestCase
{
    public function test_catalog_service_normalizes_filters_and_detects_active_state(): void
    {
        $service = new BarangCatalogService;

        $normalized = $service->normalizeFilters([
            'search' => '  paracetamol  ',
            'jenis_barang' => 'Prekursor',
            'golongan_obat' => 'Bebas Terbatas',
            'kondisi_stok' => 'menipis',
            'status' => 'InvalidStatus',
            'id_kategori' => '2',
            'id_supplier' => '',
        ]);

        $this->assertSame('paracetamol', $normalized['search']);
        $this->assertSame('Prekursor', $normalized['jenis_barang']);
        $this->assertSame('Bebas Terbatas', $normalized['golongan_obat']);
        $this->assertSame('menipis', $normalized['kondisi_stok']);
        $this->assertSame('', $normalized['status']);
        $this->assertSame('2', $normalized['id_kategori']);
        $this->assertTrue($service->hasActiveFilters($normalized));
        $this->assertFalse($service->hasActiveFilters([]));
    }

    public function test_catalog_service_builds_card_view_model_for_standard_and_consignment_drugs(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 15, 10, 0, 0, 'Asia/Jakarta'));

        try {
            $service = new BarangCatalogService;

            $kategori = new Kategori(['nama_kategori' => 'Fast Moving', 'margin_min' => 15, 'margin_max' => 30]);
            $supplier = new Supplier(['nama_supplier' => 'PT Kimia Farma Trading', 'jenis_supplier' => 'Kredit']);
            $strip = new Satuan(['nama_satuan' => 'Strip']);

            $obat = new Barang([
                'kode_barang' => 'OBT-001',
                'nama_barang' => 'Paracetamol 500mg',
                'kandungan' => 'Paracetamol 500mg',
                'bentuk_sediaan' => 'Tablet',
                'jenis_barang' => 'Obat Biasa',
                'golongan_obat' => 'Bebas',
                'harga_beli' => 4500,
                'harga_jual' => 6000,
                'stok_minimum' => 10,
                'foto_url' => 'obat/paracetamol.jpg',
                'status' => 'Aktif',
            ]);
            $obat->setRelation('kategori', $kategori);
            $obat->setRelation('supplier', $supplier);
            $obat->setRelation('satuanJual', $strip);

            $validBatch = new BatchBarang([
                'nomor_batch' => 'PCM-2801',
                'tanggal_kadaluarsa' => '2028-01-31',
                'stok' => 25,
                'status_karantina' => false,
            ]);
            $expiredBatch = new BatchBarang([
                'nomor_batch' => 'PCM-2501',
                'tanggal_kadaluarsa' => '2025-01-31',
                'stok' => 3,
                'status_karantina' => false,
            ]);
            $obat->setRelation('batchBarang', collect([$validBatch, $expiredBatch]));

            $card = $service->buildCardViewModel($obat);

            $this->assertSame(25, $card['valid_stock']);
            $this->assertSame(3, $card['expired_stock']);
            $this->assertSame('Tersedia', $card['availability']['label']);
            $this->assertSame('success', $card['availability']['variant']);
            $this->assertSame('Strip', $card['satuan_jual']);
            $this->assertSame('Fast Moving', $card['kategori_nama']);
            $this->assertSame('PT Kimia Farma Trading', $card['supplier_nama']);
            $this->assertSame('Update Harga', $card['price_action_label']);
            $this->assertSame('calc', $card['price_action_icon']);
            $this->assertStringContainsString('/media/obat/paracetamol.jpg', (string) $card['foto_url']);

            $konsinyasi = new Barang([
                'kode_barang' => 'OBT-KNS-01',
                'nama_barang' => 'Madu Hutan Murni',
                'kandungan' => 'Madu 100%',
                'bentuk_sediaan' => 'Sirup',
                'jenis_barang' => 'Konsinyasi',
                'golongan_obat' => 'Bebas',
                'harga_beli' => 35000,
                'harga_jual' => 45000,
                'stok_minimum' => 5,
                'status' => 'Nonaktif',
            ]);
            $konsinyasi->setRelation('batchBarang', collect());

            $knsCard = $service->buildCardViewModel($konsinyasi);
            $this->assertTrue($knsCard['is_consignment']);
            $this->assertTrue($knsCard['is_inactive']);
            $this->assertSame('Habis', $knsCard['availability']['label']);
            $this->assertSame('bottle', $knsCard['placeholder_icon']);
            $this->assertSame('Harga Manual', $knsCard['price_action_label']);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_detail_service_formats_batches_in_fefo_order_and_summarizes_price_history(): void
    {
        $referenceDate = Carbon::create(2026, 12, 15, 9, 0, 0, 'Asia/Jakarta');
        Carbon::setTestNow($referenceDate);

        try {
            $service = new BarangDetailService;

            $staff = new User([
                'nama_lengkap' => 'Siti Rahmawati',
                'username' => 'staff',
                'role' => 'Staff',
                'status' => 'Aktif',
            ]);
            $kasir = new User([
                'nama_lengkap' => 'Budi Santoso',
                'username' => 'kasir',
                'role' => 'Kasir',
                'status' => 'Aktif',
            ]);

            $this->assertSame('harga', $service->resolveActiveTab('harga', $staff));
            $this->assertSame('ringkasan', $service->resolveActiveTab('harga', $kasir));
            $this->assertSame('ringkasan', $service->resolveActiveTab('edit', $kasir));

            $batchExpired = new BatchBarang([
                'nomor_batch' => 'B-EXP',
                'tanggal_kadaluarsa' => '2026-08-31',
                'stok' => 4,
                'status_karantina' => false,
            ]);
            $batchExpired->id_batch_barang = 1;

            $batchNearEd = new BatchBarang([
                'nomor_batch' => 'B-NEAR',
                'tanggal_kadaluarsa' => '2027-02-28',
                'stok' => 8,
                'status_karantina' => false,
            ]);
            $batchNearEd->id_batch_barang = 2;

            $batchValidLater = new BatchBarang([
                'nomor_batch' => 'B-VALID',
                'tanggal_kadaluarsa' => '2028-06-30',
                'stok' => 20,
                'status_karantina' => false,
            ]);
            $batchValidLater->id_batch_barang = 3;

            $batchQuarantine = new BatchBarang([
                'nomor_batch' => 'B-KAR',
                'tanggal_kadaluarsa' => '2027-11-30',
                'stok' => 2,
                'status_karantina' => true,
            ]);
            $batchQuarantine->id_batch_barang = 4;

            $obat = new Barang([
                'kode_barang' => 'OBT-003',
                'nama_barang' => 'Actifed Plus Expectorant',
                'kandungan' => 'Triprolidine HCl, Pseudoephedrine HCl',
                'bentuk_sediaan' => 'Sirup',
                'jenis_barang' => 'Prekursor',
                'golongan_obat' => 'Bebas Terbatas',
                'isi_per_kemasan' => 3,
                'harga_beli' => 12654,
                'harga_jual' => 16500,
                'stok_minimum' => 5,
                'status' => 'Aktif',
            ]);
            $obat->id_barang = 3;
            $obat->setRelation('kategori', new Kategori(['nama_kategori' => 'Fast Moving', 'margin_min' => 15, 'margin_max' => 30]));
            $obat->setRelation('supplier', new Supplier(['nama_supplier' => 'PT Kimia Farma Trading']));
            $obat->setRelation('satuanBeli', new Satuan(['nama_satuan' => 'Box']));
            $obat->setRelation('satuanJual', new Satuan(['nama_satuan' => 'Botol']));
            $obat->setRelation('batchBarang', collect([$batchValidLater, $batchQuarantine, $batchNearEd, $batchExpired]));

            $riwayatJual = new RiwayatHarga([
                'jenis_harga' => 'Harga Jual',
                'harga_lama' => 16000,
                'harga_baru' => 16500,
                'referensi' => 'UPDATE-CARD',
                'tanggal_perubahan' => $referenceDate,
            ]);
            $riwayatBeli = new RiwayatHarga([
                'jenis_harga' => 'Harga Beli',
                'harga_lama' => 12200,
                'harga_baru' => 12654,
                'referensi' => 'FKT-KF-1188',
                'tanggal_perubahan' => $referenceDate->copy()->subMinutes(5),
            ]);
            $obat->setRelation('riwayatHarga', collect([$riwayatJual, $riwayatBeli]));

            $payload = $service->buildDetailPayload(
                barang: $obat,
                viewer: $staff,
                requestedTab: 'ringkasan',
                queryParams: ['unit_price' => '38000', 'empty_param' => ''],
                referenceDate: $referenceDate,
                loadFromDatabase: false,
            );

            $rows = $payload['batchRows'];
            $this->assertCount(4, $rows);
            $this->assertSame('B-EXP', $rows[0]['nomor_batch']);
            $this->assertSame('Kedaluwarsa', $rows[0]['status_label']);
            $this->assertFalse($rows[0]['is_fefo_next']);

            $this->assertSame('B-NEAR', $rows[1]['nomor_batch']);
            $this->assertSame('Near-ED', $rows[1]['status_label']);
            $this->assertTrue($rows[1]['is_fefo_next']);

            $this->assertSame('B-KAR', $rows[2]['nomor_batch']);
            $this->assertSame('Karantina', $rows[2]['status_label']);
            $this->assertFalse($rows[2]['is_fefo_next']);

            $this->assertSame('B-VALID', $rows[3]['nomor_batch']);
            $this->assertSame('Layak Jual', $rows[3]['status_label']);
            $this->assertFalse($rows[3]['is_fefo_next']);

            $this->assertSame(28, $payload['drugSummary']['valid_stock']);
            $this->assertSame(2, $payload['drugSummary']['sellable_batches']);
            $this->assertSame(2, $payload['priceHistorySummary']['total_records']);
            $this->assertSame(['unit_price' => '38000'], $payload['prefill']);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_photo_service_stores_replaces_deletes_and_protects_local_paths(): void
    {
        Storage::fake('public');

        $photoService = new BarangPhotoService;

        $firstPhoto = UploadedFile::fake()->image('obat-lama.jpg', 240, 240);
        $firstPath = $photoService->storeFile($firstPhoto);

        $this->assertStringStartsWith('obat/', $firstPath);
        Storage::disk('public')->assertExists($firstPath);

        $secondPhoto = UploadedFile::fake()->image('obat-baru.png', 240, 240);
        $secondPath = $photoService->storeFile($secondPhoto, $firstPath);

        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($secondPath);

        $filename = basename($secondPath);
        $resolved = $photoService->resolveAbsolutePath($filename);
        $this->assertNotNull($resolved);
        $this->assertStringEndsWith($filename, (string) $resolved);

        // Pastikan percobaan path traversal hanya membaca basename di dalam folder obat/
        $this->assertNull($photoService->resolveAbsolutePath('../../.env'));

        $photoService->deleteLocalFile($secondPath);
        Storage::disk('public')->assertMissing($secondPath);
    }
}
