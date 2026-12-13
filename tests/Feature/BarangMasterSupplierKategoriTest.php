<?php

namespace Tests\Feature;

use App\Http\Requests\SaveSupplierRequest;
use App\Models\Kategori;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class BarangMasterSupplierKategoriTest extends TestCase
{
    /**
     * Buat instance pengguna dalam memori sesuai skema tabel user.
     */
    protected function makeUser(string $role, string $namaLengkap, string $username): User
    {
        $user = new User([
            'nama_lengkap' => $namaLengkap,
            'username' => $username,
            'email' => "{$username}@apotekpalemmara.id",
            'role' => $role,
            'status' => 'Aktif',
        ]);
        $user->id_user = 1;

        return $user;
    }

    public function test_supplier_and_kategori_model_formatters_match_ui_spec(): void
    {
        $supKredit = new Supplier(['nama_supplier' => 'PT Kimia Farma Trading', 'kontak' => '022-6651234', 'jenis_supplier' => 'Kredit']);
        $supKredit->id_supplier = 1;

        $supCod = new Supplier(['nama_supplier' => 'PBF Anugrah Argon Medica', 'kontak' => '022-6655678', 'jenis_supplier' => 'COD']);
        $supCod->id_supplier = 2;

        $supKonsinyasi = new Supplier(['nama_supplier' => 'CV Herbal Sehat Nusantara', 'kontak' => '022-6659012', 'jenis_supplier' => 'Konsinyasi']);
        $supKonsinyasi->id_supplier = 3;

        $this->assertSame('SUP-01', $supKredit->kodeSupplier());
        $this->assertSame('info', $supKredit->badgeVariant());
        $this->assertSame('SUP-02', $supCod->kodeSupplier());
        $this->assertSame('success', $supCod->badgeVariant());
        $this->assertSame('SUP-03', $supKonsinyasi->kodeSupplier());
        $this->assertSame('warning', $supKonsinyasi->badgeVariant());

        $katFast = new Kategori(['nama_kategori' => 'Fast Moving', 'margin_min' => 15.00, 'margin_max' => 30.00]);
        $katFast->id_kategori = 1;

        $katManual = new Kategori(['nama_kategori' => 'Konsinyasi (Manual)', 'margin_min' => 0.00, 'margin_max' => 100.00]);
        $katManual->id_kategori = 5;

        $this->assertSame('CAT-1', $katFast->kodeKategori());
        $this->assertSame('15%', $katFast->formattedMarginMin());
        $this->assertSame('30%', $katFast->formattedMarginMax());
        $this->assertSame('CAT-5', $katManual->kodeKategori());
        $this->assertSame('0%', $katManual->formattedMarginMin());
        $this->assertSame('100%', $katManual->formattedMarginMax());
    }

    public function test_supplier_tab_renders_subtabs_table_and_modal_for_staff(): void
    {
        $staff = $this->makeUser('Staff', 'Siti Rahmawati', 'staff');

        $sup1 = new Supplier(['nama_supplier' => 'PT Kimia Farma Trading', 'kontak' => '022-6651234', 'jenis_supplier' => 'Kredit', 'tenor_kredit' => 30]);
        $sup1->id_supplier = 1;
        $sup2 = new Supplier(['nama_supplier' => 'PBF Anugrah Argon Medica', 'kontak' => '022-6655678', 'jenis_supplier' => 'COD', 'tenor_kredit' => 0]);
        $sup2->id_supplier = 2;
        $sup3 = new Supplier(['nama_supplier' => 'CV Herbal Sehat Nusantara', 'kontak' => '022-6659012', 'jenis_supplier' => 'Konsinyasi', 'tenor_kredit' => 0]);
        $sup3->id_supplier = 3;

        $this->actingAs($staff);

        // Uji rute HTTP GET /data-obat?tab=supplier
        $this->actingAs($staff)
            ->get(route('barang.index', ['tab' => 'supplier']))
            ->assertOk()
            ->assertSee('Daftar Supplier')
            ->assertSee('+ Tambah Supplier');

        // Uji render tabel dengan koleksi data supplier sesuai UI
        $html = view('barang.index', [
            'pageTitle' => 'Data Obat & Master',
            'pageSubtitle' => 'Katalog obat, harga jual, supplier, satuan, dan kategori margin.',
            'activeTab' => 'supplier',
            'suppliers' => collect([$sup1, $sup2, $sup3]),
            'kategoris' => collect(),
            'satuans' => collect(),
            'barangs' => collect(),
            'canEditCategory' => false,
        ])->render();

        $this->assertStringContainsString('Daftar Supplier', $html);
        $this->assertStringContainsString('Jenis supplier: Kredit, COD, atau Konsinyasi', $html);
        $this->assertStringContainsString('+ Tambah Supplier', $html);
        $this->assertStringContainsString('SUP-01', $html);
        $this->assertStringContainsString('PT Kimia Farma Trading', $html);
        $this->assertStringContainsString('badge-info', $html);
        $this->assertStringContainsString('SUP-02', $html);
        $this->assertStringContainsString('badge-success', $html);
        $this->assertStringContainsString('SUP-03', $html);
        $this->assertStringContainsString('badge-warning', $html);
        $this->assertStringContainsString('id="supplierModal"', $html);
    }

    public function test_kategori_tab_is_editable_for_both_staff_and_apoteker(): void
    {
        $kat1 = new Kategori(['nama_kategori' => 'Fast Moving', 'margin_min' => 15.00, 'margin_max' => 30.00]);
        $kat1->id_kategori = 1;
        $kat3 = new Kategori(['nama_kategori' => 'Barang > Rp80 Ribu', 'margin_min' => 10.00, 'margin_max' => 25.00]);
        $kat3->id_kategori = 3;

        $staff = $this->makeUser('Staff', 'Siti Rahmawati', 'staff');
        $apoteker = $this->makeUser('Apoteker', 'Apt. Rina Sari, S.Farm', 'apoteker');

        $this->assertTrue($staff->hasPermission('barang:category_edit'));
        $this->assertTrue($apoteker->hasPermission('barang:category_edit'));

        // 1. Staff: Akses tambah & ubah kategori margin aktif
        $this->actingAs($staff)
            ->get(route('barang.index', ['tab' => 'kategori']))
            ->assertOk()
            ->assertSee('+ Tambah Kategori')
            ->assertDontSee('Akses hanya baca.');

        $staffHtml = view('barang.index', [
            'pageTitle' => 'Data Obat & Master',
            'pageSubtitle' => 'Katalog obat, harga jual, supplier, satuan, dan kategori margin.',
            'activeTab' => 'kategori',
            'suppliers' => collect(),
            'kategoris' => collect([$kat1, $kat3]),
            'satuans' => collect(),
            'barangs' => collect(),
            'canEditCategory' => $staff->hasPermission('barang:category_edit'),
        ])->render();

        $this->assertStringContainsString('Kategori &amp; Rentang Margin', $staffHtml);
        $this->assertStringNotContainsString('Akses hanya baca.', $staffHtml);
        $this->assertStringContainsString('CAT-1', $staffHtml);
        $this->assertStringContainsString('Fast Moving', $staffHtml);
        $this->assertStringContainsString('15%', $staffHtml);
        $this->assertStringContainsString('30%', $staffHtml);
        $this->assertStringContainsString('+ Tambah Kategori', $staffHtml);
        $this->assertStringContainsString('id="kategoriModal"', $staffHtml);
        $this->assertStringContainsString('data-edit-kategori', $staffHtml);

        // 2. Apoteker: Akses tambah & ubah kategori margin aktif
        $this->actingAs($apoteker);

        $apotekerHtml = view('barang.index', [
            'pageTitle' => 'Data Obat & Master',
            'pageSubtitle' => 'Katalog obat, harga jual, supplier, satuan, dan kategori margin.',
            'activeTab' => 'kategori',
            'suppliers' => collect(),
            'kategoris' => collect([$kat1, $kat3]),
            'satuans' => collect(),
            'barangs' => collect(),
            'canEditCategory' => $apoteker->hasPermission('barang:category_edit'),
        ])->render();

        $this->assertStringNotContainsString('Akses hanya baca.', $apotekerHtml);
        $this->assertStringContainsString('+ Tambah Kategori', $apotekerHtml);
        $this->assertStringContainsString('id="kategoriModal"', $apotekerHtml);
        $this->assertStringContainsString('data-edit-kategori', $apotekerHtml);
    }

    public function test_server_blocks_owner_and_kasir_from_mutating_kategori_and_supplier(): void
    {
        $owner = $this->makeUser('Owner', 'H. Hendra Wijaya', 'owner');
        $kasir = $this->makeUser('Kasir', 'Budi Santoso', 'kasir');

        $this->actingAs($owner)
            ->post(route('barang.kategori.store'), [
                'nama_kategori' => 'Kategori Ilegal',
                'margin_min' => 10,
                'margin_max' => 20,
            ])
            ->assertForbidden();

        $this->actingAs($kasir)
            ->post(route('barang.kategori.store'), [
                'nama_kategori' => 'Kategori Ilegal',
                'margin_min' => 10,
                'margin_max' => 20,
            ])
            ->assertForbidden();

        $this->actingAs($kasir)
            ->post(route('barang.supplier.store'), [
                'nama_supplier' => 'PT Ilegal',
                'kontak' => '08123456',
                'jenis_supplier' => 'COD',
            ])
            ->assertForbidden();
    }

    public function test_supplier_and_kategori_validation_rules_reject_invalid_payloads(): void
    {
        $supplierRequest = new SaveSupplierRequest;
        $supplierValidator = Validator::make(
            [
                'nama_supplier' => '',
                'kontak' => '',
                'jenis_supplier' => 'TunaiLangsung',
            ],
            $supplierRequest->rules(),
            $supplierRequest->messages()
        );

        $this->assertTrue($supplierValidator->fails());
        $this->assertSame('Nama supplier wajib diisi.', $supplierValidator->errors()->first('nama_supplier'));
        $this->assertSame('Jenis supplier harus berupa Kredit, COD, atau Konsinyasi.', $supplierValidator->errors()->first('jenis_supplier'));

        // Uji aturan margin_max >= margin_min (FR-014, FR-015)
        $marginValidator = Validator::make(
            [
                'margin_min' => 35,
                'margin_max' => 20,
            ],
            [
                'margin_min' => ['required', 'numeric', 'min:0', 'max:999.99'],
                'margin_max' => ['required', 'numeric', 'min:0', 'max:999.99', 'gte:margin_min'],
            ],
            [
                'margin_max.gte' => 'Margin maksimum harus lebih besar atau sama dengan margin minimum.',
            ]
        );

        $this->assertTrue($marginValidator->fails());
        $this->assertSame(
            'Margin maksimum harus lebih besar atau sama dengan margin minimum.',
            $marginValidator->errors()->first('margin_max')
        );
    }
}
