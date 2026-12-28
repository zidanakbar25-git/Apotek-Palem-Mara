<?php

namespace Tests\Feature\Harga;

use App\Models\ActivityLog;
use App\Models\Barang;
use App\Models\RiwayatHarga;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KalkulatorDanPerubahanHargaTest extends TestCase
{
    use RefreshDatabase;

    private User $apoteker;

    private User $staff;

    private User $owner;

    private User $kasir;

    private Barang $obatBiasa;

    private Barang $obatKonsinyasi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->apoteker = User::where('username', 'apoteker')->firstOrFail();
        $this->staff = User::where('username', 'staff')->firstOrFail();
        $this->owner = User::where('username', 'owner')->firstOrFail();
        $this->kasir = User::where('username', 'kasir')->firstOrFail();

        $this->obatBiasa = Barang::where('kode_barang', 'OBT-001')->firstOrFail();
        $this->obatKonsinyasi = Barang::where('kode_barang', 'OBT-004')->firstOrFail();
    }

    public function test_apoteker_and_staff_can_view_standard_and_consignment_price_calculators(): void
    {
        $this->actingAs($this->apoteker)
            ->get(route('barang.harga.show', $this->obatBiasa))
            ->assertOk()
            ->assertSee('Paracetamol 500mg')
            ->assertSee('1. Hitung Harga Beli per Strip (Kalkulator)')
            ->assertSee('2. Pilih Margin &amp; Terapkan Harga Jual', false)
            ->assertSee('Catatan Perubahan Harga')
            ->assertSee('Terapkan');

        $this->actingAs($this->staff)
            ->get(route('barang.harga.show', $this->obatKonsinyasi))
            ->assertOk()
            ->assertSee('Madu Hitam Pahit Propolis')
            ->assertSee('Barang Konsinyasi (Input Harga Sendiri)')
            ->assertSee('Simpan Harga Konsinyasi');
    }

    public function test_owner_and_kasir_cannot_access_price_calculator_or_update_prices(): void
    {
        $this->actingAs($this->owner)
            ->get(route('barang.harga.show', $this->obatBiasa))
            ->assertForbidden();

        $this->actingAs($this->kasir)
            ->get(route('barang.harga.show', $this->obatBiasa))
            ->assertForbidden();

        $this->actingAs($this->owner)
            ->putJson(route('barang.harga.update', $this->obatBiasa), [
                'unit_price' => 60000,
                'qty' => 1,
                'pack_size' => 10,
                'margin' => 20,
            ])
            ->assertForbidden();

        $this->actingAs($this->kasir)
            ->postJson(route('barang.harga.calculate', $this->obatBiasa), [
                'unit_price' => 60000,
                'qty' => 1,
                'pack_size' => 10,
            ])
            ->assertForbidden();
    }

    public function test_calculate_endpoint_returns_purchase_breakdown_margin_options_and_out_of_range_warning(): void
    {
        $response = $this->actingAs($this->staff)
            ->postJson(route('barang.harga.calculate', $this->obatBiasa), [
                'unit_price' => 60000,
                'qty' => 2,
                'pack_size' => 10,
                'disc1' => 10,
                'disc2' => 5,
                'ppn' => 11,
                'custom_margin' => 45,
            ]);

        $response->assertOk()
            ->assertJsonPath('data.purchase.total_units', 20)
            ->assertJsonPath('data.purchase.buy_per_unit', 5694)
            ->assertJsonPath('data.custom_margin.is_out_of_range', true)
            ->assertJsonPath('data.custom_margin.range_status', 'above_max')
            ->assertJsonCount(4, 'data.margin_options');
    }

    public function test_calculate_endpoint_validates_invalid_payload(): void
    {
        $this->actingAs($this->apoteker)
            ->postJson(route('barang.harga.calculate', $this->obatBiasa), [
                'unit_price' => -500,
                'qty' => 0,
                'pack_size' => 0,
                'disc1' => 150,
                'ppn' => -10,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['unit_price', 'qty', 'pack_size', 'disc1', 'ppn']);
    }

    public function test_updating_non_consignment_price_saves_barang_and_logs_riwayat_and_activity(): void
    {
        $response = $this->actingAs($this->apoteker)
            ->put(route('barang.harga.update', $this->obatBiasa), [
                'unit_price' => 65000,
                'qty' => 1,
                'pack_size' => 10,
                'disc1' => 5,
                'disc2' => 0,
                'ppn' => 11,
                'margin' => 25,
                'margin_mode' => 'preset',
                'referensi' => 'UPDATE-CARD',
            ]);

        // 65000 * 0.95 = 61750; * 1.11 = 68542.5; / 10 = 6854
        // Jual 25% = round(6854 * 1.25) = 8568
        $response->assertRedirect()
            ->assertSessionHas('success');

        $this->obatBiasa->refresh();
        $this->assertSame('6854.00', (string) $this->obatBiasa->harga_beli);
        $this->assertSame('8568.00', (string) $this->obatBiasa->harga_jual);

        $this->assertDatabaseHas('riwayat_harga', [
            'id_barang' => $this->obatBiasa->id_barang,
            'id_user' => $this->apoteker->id_user,
            'jenis_harga' => 'Harga Beli',
            'referensi' => 'UPDATE-CARD',
            'harga_lama' => 6200.00,
            'harga_baru' => 6854.00,
        ]);

        $this->assertDatabaseHas('riwayat_harga', [
            'id_barang' => $this->obatBiasa->id_barang,
            'id_user' => $this->apoteker->id_user,
            'jenis_harga' => 'Harga Jual',
            'referensi' => 'UPDATE-CARD',
            'harga_lama' => 8000.00,
            'harga_baru' => 8568.00,
        ]);

        $this->assertDatabaseHas('activity_log', [
            'id_user' => $this->apoteker->id_user,
            'aktivitas' => 'Harga Jual',
            'referensi' => 'OBT-001',
            'keterangan' => 'Paracetamol 500mg: Rp 8.000 -> Rp 8.568 (Kalkulator Margin 25%)',
        ]);
    }

    public function test_custom_margin_out_of_range_still_saves_and_returns_warning_message(): void
    {
        $response = $this->actingAs($this->staff)
            ->putJson(route('barang.harga.update', $this->obatBiasa), [
                'unit_price' => 62000,
                'qty' => 1,
                'pack_size' => 10,
                'disc1' => 0,
                'disc2' => 0,
                'ppn' => 0,
                'margin' => 5,
                'margin_mode' => 'custom',
                'referensi' => 'UPDATE-CARD',
            ]);

        $response->assertOk()
            ->assertJsonPath('changed', true)
            ->assertJsonPath('barang.harga_beli', 6200)
            ->assertJsonPath('barang.harga_jual', 6510);

        $this->assertStringContainsString(
            'Margin 5% di luar rentang kategori (15%–30%)',
            (string) $response->json('warning_message')
        );

        $this->assertDatabaseHas('activity_log', [
            'id_user' => $this->staff->id_user,
            'role_snapshot' => 'Staff',
            'aktivitas' => 'Harga Jual',
            'referensi' => 'OBT-001',
            'keterangan' => 'Paracetamol 500mg: Rp 8.000 -> Rp 6.510 (Kalkulator Margin Kustom 5%)',
        ]);
    }

    public function test_updating_consignment_price_manually_saves_and_logs_changes(): void
    {
        $response = $this->actingAs($this->staff)
            ->put(route('barang.harga.update', $this->obatKonsinyasi), [
                'harga_beli' => 58000,
                'harga_jual' => 80000,
                'referensi' => 'KB-HS-2612',
            ]);

        $response->assertRedirect()
            ->assertSessionHas('success');

        $this->obatKonsinyasi->refresh();
        $this->assertSame('58000.00', (string) $this->obatKonsinyasi->harga_beli);
        $this->assertSame('80000.00', (string) $this->obatKonsinyasi->harga_jual);

        $this->assertDatabaseHas('riwayat_harga', [
            'id_barang' => $this->obatKonsinyasi->id_barang,
            'jenis_harga' => 'Harga Beli',
            'referensi' => 'KB-HS-2612',
            'harga_lama' => 55000.00,
            'harga_baru' => 58000.00,
        ]);

        $this->assertDatabaseHas('riwayat_harga', [
            'id_barang' => $this->obatKonsinyasi->id_barang,
            'jenis_harga' => 'Harga Jual',
            'referensi' => 'KB-HS-2612',
            'harga_lama' => 75000.00,
            'harga_baru' => 80000.00,
        ]);
    }

    public function test_updating_with_unchanged_prices_does_not_create_duplicate_logs(): void
    {
        $beforeRiwayat = RiwayatHarga::count();
        $beforeAudit = ActivityLog::count();

        $response = $this->actingAs($this->apoteker)
            ->putJson(route('barang.harga.update', $this->obatKonsinyasi), [
                'harga_beli' => 55000,
                'harga_jual' => 75000,
            ]);

        $response->assertOk()
            ->assertJsonPath('changed', false);

        $this->assertSame($beforeRiwayat, RiwayatHarga::count());
        $this->assertSame($beforeAudit, ActivityLog::count());
    }

    public function test_prefill_query_parameters_populate_calculator_component(): void
    {
        $this->actingAs($this->apoteker)
            ->get(route('barang.harga.show', [
                'barang' => $this->obatBiasa,
                'unit_price' => 72000,
                'qty' => 2,
                'disc1' => 10,
                'ppn' => 11,
                'referensi' => 'FKT-PREFILL-01',
            ]))
            ->assertOk()
            ->assertSee('value="72000"', false)
            ->assertSee('value="FKT-PREFILL-01"', false);
    }

    public function test_detail_obat_update_harga_panel_renders_calculator_for_standard_and_manual_form_for_consignment(): void
    {
        // Barang biasa: tampilkan panel Update Harga dengan kalkulator diskon/PPN/margin
        $this->actingAs($this->staff)
            ->get(route('barang.show', ['barang' => $this->obatBiasa, 'tab' => 'harga']))
            ->assertOk()
            ->assertSee('id="panelUpdateHarga"', false)
            ->assertSee('Update Harga')
            ->assertSee('1. Hitung Harga Beli per Strip (Kalkulator)')
            ->assertSee('Diskon I (%)')
            ->assertSee('PPN (%)')
            ->assertDontSee('Simpan Harga Konsinyasi');

        // Barang KONSINYASI: tampilkan form input manual tanpa kalkulator diskon/PPN/margin
        $this->actingAs($this->staff)
            ->get(route('barang.show', ['barang' => $this->obatKonsinyasi, 'tab' => 'harga']))
            ->assertOk()
            ->assertSee('id="panelUpdateHarga"', false)
            ->assertSee('Mode Input Manual Konsinyasi')
            ->assertSee('Barang Konsinyasi (Input Harga Sendiri)')
            ->assertSee('Simpan Harga Konsinyasi')
            ->assertDontSee('Diskon I (%)')
            ->assertDontSee('Margin Kustom (%)');
    }

    public function test_consignment_calculate_endpoint_disables_discount_ppn_and_margin_formulas(): void
    {
        $response = $this->actingAs($this->apoteker)
            ->postJson(route('barang.harga.calculate', $this->obatKonsinyasi), [
                'harga_beli' => 60000,
                'harga_jual' => 82000,
            ]);

        $response->assertOk()
            ->assertJsonPath('data.is_consignment', true)
            ->assertJsonPath('data.formula_disabled', true)
            ->assertJsonPath('data.purchase', null)
            ->assertJsonPath('data.custom_margin', null)
            ->assertJsonCount(0, 'data.margin_options')
            ->assertJsonPath('data.consignment.buy_price', 60000)
            ->assertJsonPath('data.consignment.sell_price', 82000)
            ->assertJsonPath('data.consignment.commission', 22000);
    }

    public function test_consignment_update_ignores_formula_fields_and_records_activity_log_atomically(): void
    {
        $this->actingAs($this->apoteker)
            ->from(route('barang.show', ['barang' => $this->obatKonsinyasi, 'tab' => 'harga']))
            ->put(route('barang.harga.update', $this->obatKonsinyasi), [
                'harga_beli' => 61000,
                'harga_jual' => 85000,
                // Field rumus berikut harus diabaikan sepenuhnya untuk barang Konsinyasi
                'disc1' => 50,
                'ppn' => 11,
                'margin' => 200,
                'referensi' => 'KNS-MANUAL-01',
            ])
            ->assertRedirect(route('barang.show', ['barang' => $this->obatKonsinyasi, 'tab' => 'harga']))
            ->assertSessionHas('success');

        $this->obatKonsinyasi->refresh();
        $this->assertSame('61000.00', (string) $this->obatKonsinyasi->harga_beli);
        $this->assertSame('85000.00', (string) $this->obatKonsinyasi->harga_jual);

        $this->assertDatabaseHas('riwayat_harga', [
            'id_barang' => $this->obatKonsinyasi->id_barang,
            'jenis_harga' => 'Harga Beli',
            'referensi' => 'KNS-MANUAL-01',
            'harga_baru' => 61000.00,
        ]);

        $this->assertDatabaseHas('activity_log', [
            'aktivitas' => 'Harga Jual',
            'referensi' => $this->obatKonsinyasi->kode_barang,
            'keterangan' => 'Madu Hitam Pahit Propolis: Rp 75.000 -> Rp 85.000 (Input Manual Konsinyasi)',
        ]);
    }
}
