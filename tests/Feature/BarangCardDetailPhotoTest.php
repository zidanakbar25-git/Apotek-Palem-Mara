<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\Barang;
use App\Models\Kategori;
use App\Models\Satuan;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BarangCardDetailPhotoTest extends TestCase
{
    use RefreshDatabase;

    private User $apoteker;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->apoteker = User::where('username', 'apoteker')->firstOrFail();
        $this->staff = User::where('username', 'staff')->firstOrFail();
    }

    public function test_katalog_obat_renders_card_view_by_default_and_supports_table_toggle_and_stock_filters(): void
    {
        $this->actingAs($this->staff)
            ->get(route('barang.index'))
            ->assertOk()
            ->assertSee('catalog-grid')
            ->assertSee('Paracetamol 500mg')
            ->assertSee('Update Harga')
            ->assertSee('Harga Manual')
            ->assertSee('Semua Golongan')
            ->assertSee('Semua Kondisi Stok');

        $this->actingAs($this->staff)
            ->get(route('barang.index', ['tab' => 'katalog', 'view' => 'table']))
            ->assertOk()
            ->assertSee('table-apm')
            ->assertSee('Paracetamol 500mg');

        $this->actingAs($this->staff)
            ->get(route('barang.index', ['tab' => 'katalog', 'kondisi_stok' => 'habis']))
            ->assertOk()
            ->assertSee('Amlodipine 5mg')
            ->assertDontSee('Paracetamol 500mg');
    }

    public function test_detail_obat_renders_three_integrated_tabs_including_kalkulator_harga(): void
    {
        $obat = Barang::where('kode_barang', 'OBT-001')->firstOrFail();

        $this->actingAs($this->staff)
            ->get(route('barang.show', ['barang' => $obat, 'tab' => 'ringkasan']))
            ->assertOk()
            ->assertSee('Paracetamol 500mg')
            ->assertSee('Edit Obat')
            ->assertSee('Update Harga')
            ->assertSee('Tambah Foto')
            ->assertSee('Ringkasan &amp; Batch', false)
            ->assertSee('Update Harga &amp; Kalkulator', false)
            ->assertSee('Edit Data Obat')
            ->assertSee('Stok per Batch &amp; Kedaluwarsa', false);

        $this->actingAs($this->staff)
            ->get(route('barang.show', ['barang' => $obat, 'tab' => 'harga']))
            ->assertOk()
            ->assertSee('1. Hitung Harga Beli per Strip (Kalkulator)')
            ->assertSee('2. Pilih Margin &amp; Terapkan Harga Jual', false);

        $this->actingAs($this->staff)
            ->get(route('barang.show', ['barang' => $obat, 'tab' => 'edit']))
            ->assertOk()
            ->assertSee('Simpan Perubahan Data Obat');
    }

    public function test_store_barang_rejects_duplicate_name_and_kandungan(): void
    {
        $kat = Kategori::firstOrFail();
        $sup = Supplier::firstOrFail();
        $sat = Satuan::firstOrFail();

        $this->actingAs($this->staff)
            ->from(route('barang.create'))
            ->post(route('barang.store'), [
                'kode_barang' => 'OBT-DUP-999',
                'nama_barang' => 'paracetamol 500mg',
                'kandungan' => 'PARACETAMOL 500MG',
                'bentuk_sediaan' => 'Tablet',
                'jenis_barang' => 'Obat Biasa',
                'golongan_obat' => 'Bebas',
                'id_kategori' => $kat->id_kategori,
                'id_supplier' => $sup->id_supplier,
                'id_satuan_beli' => $sat->id_satuan,
                'id_satuan_jual' => $sat->id_satuan,
                'isi_per_kemasan' => 10,
                'harga_beli' => 6000,
                'harga_jual' => 8000,
                'stok_minimum' => 5,
                'status' => 'Aktif',
            ])
            ->assertRedirect(route('barang.create'))
            ->assertSessionHasErrors('nama_barang');
    }

    public function test_photo_upload_delete_and_validation_and_toggle_status(): void
    {
        Storage::fake('public');

        $obat = Barang::where('kode_barang', 'OBT-001')->firstOrFail();

        // Format bukan gambar ditolak
        $badFile = UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf');
        $this->actingAs($this->staff)
            ->from(route('barang.show', $obat))
            ->post(route('barang.foto.upload', $obat), ['foto' => $badFile])
            ->assertRedirect(route('barang.show', $obat))
            ->assertSessionHasErrors('foto');

        // Upload JPG valid berhasil disimpan ke public/obat
        $validImage = UploadedFile::fake()->image('paracetamol.jpg', 300, 300);
        $this->actingAs($this->staff)
            ->from(route('barang.show', $obat))
            ->post(route('barang.foto.upload', $obat), ['foto' => $validImage])
            ->assertRedirect(route('barang.show', $obat))
            ->assertSessionHas('success');

        $obat->refresh();
        $this->assertNotNull($obat->foto_url);
        $this->assertStringStartsWith('obat/', (string) $obat->foto_url);
        Storage::disk('public')->assertExists((string) $obat->foto_url);

        // Hapus foto
        $oldPath = (string) $obat->foto_url;
        $this->actingAs($this->staff)
            ->from(route('barang.show', $obat))
            ->delete(route('barang.foto.delete', $obat))
            ->assertRedirect(route('barang.show', $obat))
            ->assertSessionHas('success');

        $obat->refresh();
        $this->assertNull($obat->foto_url);
        Storage::disk('public')->assertMissing($oldPath);

        // Toggle status Aktif -> Nonaktif -> Aktif
        $this->actingAs($this->staff)
            ->from(route('barang.show', $obat))
            ->patch(route('barang.toggle-status', $obat))
            ->assertRedirect(route('barang.show', $obat));
        $this->assertSame('Nonaktif', $obat->fresh()->status);

        $this->actingAs($this->staff)
            ->from(route('barang.show', $obat))
            ->patch(route('barang.toggle-status', $obat))
            ->assertRedirect(route('barang.show', $obat));
        $this->assertSame('Aktif', $obat->fresh()->status);
    }

    public function test_audit_log_accepts_expanded_v3_activity_types_and_user_update_keeps_username_immutable(): void
    {
        // Audit log jenis v3 diterima dan tersimpan
        ActivityLog::create([
            'id_user' => $this->apoteker->id_user,
            'tanggal' => now(),
            'role_snapshot' => 'Apoteker',
            'aktivitas' => ActivityLog::AKTIVITAS_PELUNASAN_FAKTUR,
            'referensi' => 'FKT-KF-1102',
            'keterangan' => 'Pelunasan faktur uji',
        ]);

        $this->actingAs($this->apoteker)
            ->get(route('audit.index', ['jenis' => ActivityLog::AKTIVITAS_PELUNASAN_FAKTUR]))
            ->assertOk()
            ->assertSee('Pelunasan Faktur')
            ->assertSee('FKT-KF-1102');

        // Edit akun mempertahankan username asli (readonly)
        $kasir = User::create([
            'nama_lengkap' => 'Kasir Uji',
            'username' => 'kasir_tetap',
            'email' => 'kasir.tetap@apotekpalemmara.id',
            'password' => Hash::make('password123'),
            'role' => Role::KASIR->value,
            'status' => 'Aktif',
        ]);

        $this->actingAs($this->apoteker)
            ->put(route('akun.update', $kasir), [
                'nama_lengkap' => 'Kasir Uji Diubah',
                'username' => 'username_mencoba_ganti',
                'email' => 'kasir.tetap@apotekpalemmara.id',
                'role' => Role::STAFF->value,
            ])
            ->assertRedirect(route('akun.index'));

        $kasir->refresh();
        $this->assertSame('Kasir Uji Diubah', $kasir->nama_lengkap);
        $this->assertSame('kasir_tetap', $kasir->username);
        $this->assertSame(Role::STAFF->value, $kasir->role);
    }
}
