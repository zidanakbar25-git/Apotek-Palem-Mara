<?php

namespace Tests\Feature\Barang;

use App\Http\Requests\Barang\FilterBarangCatalogRequest;
use App\Http\Requests\Barang\UploadFotoBarangRequest;
use App\Models\Barang;
use App\Models\BatchBarang;
use App\Models\Kategori;
use App\Models\RiwayatHarga;
use App\Models\Satuan;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Barang\BarangCatalogService;
use App\Services\Barang\BarangDetailService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class DaftarDetailFotoObatTest extends TestCase
{
    private function makeUser(string $role, string $namaLengkap, string $username): User
    {
        $user = new User([
            'nama_lengkap' => $namaLengkap,
            'username' => $username,
            'email' => "{$username}@apotekpalemmara.id",
            'role' => $role,
            'status' => 'Aktif',
        ]);
        $user->id_user = match ($role) {
            'Owner' => 1,
            'Apoteker' => 2,
            'Staff' => 3,
            default => 4,
        };

        return $user;
    }

    public function test_staff_and_apoteker_can_access_catalog_while_owner_and_kasir_are_forbidden(): void
    {
        $staff = $this->makeUser('Staff', 'Siti Rahmawati', 'staff');
        $apoteker = $this->makeUser('Apoteker', 'Apt. Rina Sari, S.Farm', 'apoteker');
        $owner = $this->makeUser('Owner', 'H. Hendra Wijaya', 'owner');
        $kasir = $this->makeUser('Kasir', 'Budi Santoso', 'kasir');

        $this->actingAs($staff)
            ->get(route('barang.index'))
            ->assertOk()
            ->assertSee('Daftar Obat')
            ->assertSee('Semua Golongan')
            ->assertSee('Semua Kondisi Stok');

        $this->actingAs($apoteker)
            ->get(route('barang.index'))
            ->assertOk()
            ->assertSee('catalog-grid');

        $this->actingAs($owner)
            ->get(route('barang.index'))
            ->assertForbidden();

        $this->actingAs($kasir)
            ->get(route('barang.index'))
            ->assertForbidden();
    }

    public function test_card_catalog_view_renders_cards_quick_chips_filters_and_photo_or_placeholder(): void
    {
        $staff = $this->makeUser('Staff', 'Siti Rahmawati', 'staff');
        $this->actingAs($staff);

        $katFast = new Kategori(['nama_kategori' => 'Fast Moving', 'margin_min' => 15, 'margin_max' => 30]);
        $katFast->id_kategori = 1;
        $supKf = new Supplier(['nama_supplier' => 'PT Kimia Farma Trading', 'jenis_supplier' => 'Kredit']);
        $supKf->id_supplier = 1;
        $strip = new Satuan(['nama_satuan' => 'Strip']);
        $strip->id_satuan = 1;

        $obatFoto = new Barang([
            'kode_barang' => 'OBT-001',
            'nama_barang' => 'Paracetamol 500mg',
            'kandungan' => 'Paracetamol 500mg',
            'bentuk_sediaan' => 'Tablet',
            'jenis_barang' => 'Obat Biasa',
            'golongan_obat' => 'Bebas',
            'harga_beli' => 4500,
            'harga_jual' => 6000,
            'stok_minimum' => 10,
            'foto_url' => 'obat/paracetamol-lokal.jpg',
            'status' => 'Aktif',
        ]);
        $obatFoto->id_barang = 1;
        $obatFoto->setRelation('kategori', $katFast);
        $obatFoto->setRelation('supplier', $supKf);
        $obatFoto->setRelation('satuanJual', $strip);
        $obatFoto->setRelation('batchBarang', collect([
            new BatchBarang([
                'nomor_batch' => 'PCM-2805',
                'tanggal_kadaluarsa' => '2028-05-31',
                'stok' => 40,
                'status_karantina' => false,
            ]),
        ]));

        $obatKonsinyasi = new Barang([
            'kode_barang' => 'OBT-007',
            'nama_barang' => 'Minyak Kayu Putih Titipan',
            'kandungan' => 'Oleum Cajuputi 100%',
            'bentuk_sediaan' => 'Cair',
            'jenis_barang' => 'Konsinyasi',
            'golongan_obat' => 'Bebas',
            'harga_beli' => 18000,
            'harga_jual' => 22000,
            'stok_minimum' => 5,
            'foto_url' => null,
            'status' => 'Aktif',
        ]);
        $obatKonsinyasi->id_barang = 7;
        $obatKonsinyasi->setRelation('kategori', $katFast);
        $obatKonsinyasi->setRelation('supplier', $supKf);
        $obatKonsinyasi->setRelation('satuanJual', $strip);
        $obatKonsinyasi->setRelation('batchBarang', collect());

        $paginator = new LengthAwarePaginator(
            items: collect([$obatFoto, $obatKonsinyasi]),
            total: 2,
            perPage: 12,
            currentPage: 1,
        );

        $catalogService = new BarangCatalogService;

        $html = view('barang.index', [
            'pageTitle' => 'Data Obat & Master',
            'pageSubtitle' => 'Katalog obat, harga jual, supplier, satuan, dan kategori margin.',
            'activeTab' => 'katalog',
            'viewMode' => 'card',
            'catalogFilters' => $catalogService->normalizeFilters([]),
            'hasActiveFilter' => false,
            'catalogSummary' => [
                'total' => 2,
                'aktif' => 2,
                'menipis' => 0,
                'habis' => 1,
                'ed_atau_near_ed' => 0,
            ],
            'catalogService' => $catalogService,
            'suppliers' => collect([$supKf]),
            'kategoris' => collect([$katFast]),
            'satuans' => collect([$strip]),
            'barangs' => $paginator,
            'jenisBarang' => BarangCatalogService::JENIS_OPTIONS,
            'golonganObat' => BarangCatalogService::GOLONGAN_OPTIONS,
            'canCrudBarang' => true,
            'canEditPrice' => true,
            'canEditCategory' => true,
        ])->render();

        $this->assertStringContainsString('catalog-grid', $html);
        $this->assertStringContainsString('Semua Katalog', $html);
        $this->assertStringContainsString('Semua Golongan', $html);
        $this->assertStringContainsString('/media/obat/paracetamol-lokal.jpg', $html);
        $this->assertStringContainsString('Belum ada foto', $html);
        $this->assertStringContainsString('Update Harga', $html);
        $this->assertStringContainsString('Harga Manual', $html);
        $this->assertStringContainsString('Fast Moving', $html);
        $this->assertStringContainsString('PT Kimia Farma Trading', $html);
    }

    public function test_detail_view_renders_edit_update_harga_ganti_foto_buttons_batches_and_price_history(): void
    {
        $apoteker = $this->makeUser('Apoteker', 'Apt. Rina Sari, S.Farm', 'apoteker');
        $this->actingAs($apoteker);

        $katFast = new Kategori(['nama_kategori' => 'Fast Moving', 'margin_min' => 15, 'margin_max' => 30]);
        $katFast->id_kategori = 1;
        $supKf = new Supplier(['nama_supplier' => 'PT Kimia Farma Trading', 'jenis_supplier' => 'Kredit']);
        $supKf->id_supplier = 1;
        $box = new Satuan(['nama_satuan' => 'Box']);
        $box->id_satuan = 1;
        $strip = new Satuan(['nama_satuan' => 'Strip']);
        $strip->id_satuan = 2;

        $obat = new Barang([
            'kode_barang' => 'OBT-001',
            'nama_barang' => 'Paracetamol 500mg',
            'kandungan' => 'Paracetamol 500mg',
            'bentuk_sediaan' => 'Tablet',
            'jenis_barang' => 'Obat Biasa',
            'golongan_obat' => 'Bebas',
            'id_kategori' => 1,
            'id_supplier' => 1,
            'id_satuan_beli' => 1,
            'id_satuan_jual' => 2,
            'isi_per_kemasan' => 10,
            'harga_beli' => 4500,
            'harga_jual' => 6000,
            'stok_minimum' => 10,
            'foto_url' => 'obat/paracetamol.webp',
            'status' => 'Aktif',
        ]);
        $obat->id_barang = 1;
        $obat->setRelation('kategori', $katFast);
        $obat->setRelation('supplier', $supKf);
        $obat->setRelation('satuanBeli', $box);
        $obat->setRelation('satuanJual', $strip);

        $batchFefo = new BatchBarang([
            'nomor_batch' => 'PCM-2706',
            'tanggal_kadaluarsa' => '2027-06-30',
            'stok' => 30,
            'status_karantina' => false,
        ]);
        $batchFefo->id_batch_barang = 10;
        $obat->setRelation('batchBarang', collect([$batchFefo]));

        $riwayat = new RiwayatHarga([
            'jenis_harga' => 'Harga Jual',
            'harga_lama' => 5500,
            'harga_baru' => 6000,
            'referensi' => 'UPDATE-CARD',
            'tanggal_perubahan' => Carbon::create(2026, 12, 20, 14, 30, 0, 'Asia/Jakarta'),
        ]);
        $riwayat->setRelation('user', $apoteker);
        $obat->setRelation('riwayatHarga', new EloquentCollection([$riwayat]));
        $obat->setRelation('detailPenerimaan', new EloquentCollection);

        $detailService = new BarangDetailService;
        $payload = $detailService->buildDetailPayload(
            barang: $obat,
            viewer: $apoteker,
            requestedTab: 'ringkasan',
            loadFromDatabase: false,
        );

        $html = view('barang.show', array_merge($payload, [
            'pageTitle' => 'Data Obat & Master',
            'pageSubtitle' => 'Katalog obat, harga jual, supplier, satuan, dan kategori margin.',
            'kategoris' => collect([$katFast]),
            'suppliers' => collect([$supKf]),
            'satuans' => collect([$box, $strip]),
            'jenisBarang' => BarangCatalogService::JENIS_OPTIONS,
            'golonganObat' => BarangCatalogService::GOLONGAN_OPTIONS,
        ]))->render();

        $this->assertStringContainsString('Ganti Foto', $html);
        $this->assertStringContainsString('Ganti Foto Obat', $html);
        $this->assertStringContainsString('Hapus Foto', $html);
        $this->assertStringContainsString('Update Harga', $html);
        $this->assertStringContainsString('Edit Obat', $html);
        $this->assertStringContainsString('Prioritas FEFO', $html);
        $this->assertStringContainsString('PCM-2706', $html);
        $this->assertStringContainsString('Catatan Perubahan Harga', $html);
        $this->assertStringContainsString('UPDATE-CARD', $html);
    }

    public function test_catalog_filter_and_photo_upload_requests_validate_inputs(): void
    {
        $filterRequest = new FilterBarangCatalogRequest;
        $invalidFilter = Validator::make(
            [
                'view' => 'carousel',
                'jenis_barang' => 'Obat Ajaib',
                'kondisi_stok' => 'penuh',
            ],
            $filterRequest->rules(),
            $filterRequest->messages(),
        );

        $this->assertTrue($invalidFilter->fails());
        $this->assertSame('Mode tampilan katalog harus berupa Card atau Tabel.', $invalidFilter->errors()->first('view'));
        $this->assertSame('Filter jenis barang tidak valid.', $invalidFilter->errors()->first('jenis_barang'));
        $this->assertSame('Filter kondisi stok tidak valid.', $invalidFilter->errors()->first('kondisi_stok'));

        $photoRequest = new UploadFotoBarangRequest;
        $oversizedPhoto = UploadedFile::fake()->image('besar.jpg', 800, 800)->size(3000);
        $invalidPhoto = Validator::make(
            ['foto' => $oversizedPhoto],
            $photoRequest->rules(),
            $photoRequest->messages(),
        );

        $this->assertTrue($invalidPhoto->fails());
        $this->assertSame('Ukuran foto maksimal 2 MB.', $invalidPhoto->errors()->first('foto'));
    }
}
