<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Barang;
use App\Models\BatchBarang;
use App\Models\DaftarBelanja;
use App\Models\KartuStok;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DaftarBelanjaTest extends TestCase
{
    use RefreshDatabase;

    private User $apoteker;

    private User $staff;

    private User $owner;

    private User $kasir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->apoteker = User::where('username', 'apoteker')->firstOrFail();
        $this->staff = User::where('username', 'staff')->firstOrFail();
        $this->owner = User::where('username', 'owner')->firstOrFail();
        $this->kasir = User::where('username', 'kasir')->firstOrFail();
    }

    public function test_apoteker_dan_staff_dapat_melihat_daftar_belanja_dikelompokkan_per_supplier_dengan_pemicu(): void
    {
        // Dari DatabaseSeeder:
        // - OBT-006 Amlodipine 5mg (Supplier 2): stok 0 -> Stok Habis
        // - OBT-003 Actifed Plus (Supplier 1): stok 6 <= min 8 -> Stok Menipis
        // - OBT-002 Amoxicillin 500mg (Supplier 1): stok aktif 24 > min 10, tapi punya batch ED AMX-2509 (stok 5) -> Kedaluwarsa
        foreach ([$this->apoteker, $this->staff] as $user) {
            $response = $this->actingAs($user)
                ->get(route('belanja.index'))
                ->assertOk()
                ->assertSee('Daftar Belanja Otomatis per Supplier')
                ->assertSee('Amlodipine 5mg')
                ->assertSee('Actifed Plus Expectorant 60ml')
                ->assertSee('Amoxicillin 500mg')
                ->assertSee('Stok Habis')
                ->assertSee('Stok Menipis')
                ->assertSee('Kedaluwarsa')
                ->assertSee('Cetak Browser')
                ->assertSee('Ekspor PDF')
                ->assertSee('Ekspor Excel');

            if ($user->role === 'Apoteker') {
                $response->assertSee('Keluarkan Batch ED');
            } else {
                $response->assertSee('ED: Khusus Apoteker');
            }
        }
    }

    public function test_owner_dan_kasir_ditolak_mengakses_daftar_belanja_dan_ekspor(): void
    {
        $barang = Barang::where('kode_barang', 'OBT-006')->firstOrFail();

        foreach ([$this->owner, $this->kasir] as $deniedUser) {
            $this->actingAs($deniedUser)->get(route('belanja.index'))->assertForbidden();
            $this->actingAs($deniedUser)->get(route('belanja.export.pdf'))->assertForbidden();
            $this->actingAs($deniedUser)->get(route('belanja.export.excel'))->assertForbidden();
            $this->actingAs($deniedUser)->put(route('belanja.qty.update', $barang), [
                'rencana_qty' => 15,
            ])->assertForbidden();
            $this->actingAs($deniedUser)->put(route('belanja.qty.bulk'), [
                'quantities' => [$barang->id_barang => 15],
            ])->assertForbidden();
        }
    }

    public function test_staff_dan_apoteker_dapat_mengedit_jumlah_beli_satuan_dan_massal(): void
    {
        $amlodipine = Barang::where('kode_barang', 'OBT-006')->firstOrFail();
        $actifed = Barang::where('kode_barang', 'OBT-003')->firstOrFail();

        // Update satuan (JSON)
        $this->actingAs($this->staff)
            ->putJson(route('belanja.qty.update', $amlodipine), [
                'rencana_qty' => 25,
                'catatan' => 'Tambah stok untuk awal bulan',
            ])
            ->assertOk()
            ->assertJsonPath('rencana_qty', 25);

        $this->assertDatabaseHas('daftar_belanja', [
            'id_barang' => $amlodipine->id_barang,
            'rencana_qty' => 25,
            'status' => 'Perlu Dipesan',
        ]);

        // Update massal (form redirect)
        $this->actingAs($this->apoteker)
            ->from(route('belanja.index'))
            ->put(route('belanja.qty.bulk'), [
                'quantities' => [
                    $amlodipine->id_barang => 30,
                    $actifed->id_barang => 18,
                ],
            ])
            ->assertRedirect(route('belanja.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('daftar_belanja', [
            'id_barang' => $amlodipine->id_barang,
            'rencana_qty' => 30,
        ]);
        $this->assertDatabaseHas('daftar_belanja', [
            'id_barang' => $actifed->id_barang,
            'rencana_qty' => 18,
        ]);
    }

    public function test_ekspor_excel_dan_pdf_daftar_belanja_berfungsi_dan_mendukung_filter_supplier(): void
    {
        $supplier1 = Supplier::findOrFail(1);

        // Ekspor Excel (semua)
        $excelAll = $this->actingAs($this->staff)
            ->get(route('belanja.export.excel'))
            ->assertOk();

        $this->assertStringContainsString('application/vnd.ms-excel', (string) $excelAll->headers->get('Content-Type'));
        $this->assertStringContainsString('.xls', (string) $excelAll->headers->get('Content-Disposition'));
        $excelAll->assertSee('Amlodipine 5mg')
            ->assertSee('Amoxicillin 500mg');

        // Ekspor Excel (filter supplier 1 saja)
        $excelSup1 = $this->actingAs($this->staff)
            ->get(route('belanja.export.excel', ['supplier' => $supplier1->id_supplier]))
            ->assertOk();

        $excelSup1->assertSee('Amoxicillin 500mg')
            ->assertDontSee('Amlodipine 5mg');

        // Ekspor PDF (valid binary PDF 1.4)
        $pdfResp = $this->actingAs($this->apoteker)
            ->get(route('belanja.export.pdf'))
            ->assertOk();

        $this->assertSame('application/pdf', $pdfResp->headers->get('Content-Type'));
        $this->assertStringContainsString('.pdf', (string) $pdfResp->headers->get('Content-Disposition'));

        $binary = (string) $pdfResp->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $binary);
        $this->assertStringContainsString('%%EOF', $binary);
        $this->assertStringContainsString('APOTEK PALEM MARA - DAFTAR BELANJA', $binary);
    }

    public function test_keluarkan_batch_ed_dari_daftar_belanja_atomik_dan_otomatis_menghilangkan_item(): void
    {
        $amox = Barang::where('kode_barang', 'OBT-002')->firstOrFail();
        $expiredBatch = BatchBarang::where('nomor_batch', 'AMX-2509')->firstOrFail();

        // Sebelum dikeluarkan, Amoxicillin muncul di Daftar Belanja karena batch ED AMX-2509
        $this->actingAs($this->apoteker)
            ->get(route('belanja.index'))
            ->assertOk()
            ->assertSee('Amoxicillin 500mg')
            ->assertSee('AMX-2509');

        // Validasi alasan wajib (tindakan kosong / tidak valid ditolak)
        $this->actingAs($this->apoteker)
            ->from(route('belanja.index'))
            ->post(route('stok.quarantine', $expiredBatch), [
                'tindakan' => 'Alasan Tidak Valid',
                'redirect_to' => 'belanja',
            ])
            ->assertRedirect(route('belanja.index'))
            ->assertSessionHasErrors('tindakan');

        // Staff tidak boleh mengeluarkan batch ED
        $this->actingAs($this->staff)
            ->post(route('stok.quarantine', $expiredBatch), [
                'tindakan' => 'Dimusnahkan',
                'redirect_to' => 'belanja',
            ])
            ->assertForbidden();

        // Apoteker mengeluarkan batch ED dengan alasan wajib 'Diretur ke Supplier'
        $this->actingAs($this->apoteker)
            ->post(route('stok.quarantine', $expiredBatch), [
                'tindakan' => 'Diretur ke Supplier',
                'catatan' => 'Retur batch kedaluwarsa ke distributor',
                'redirect_to' => 'belanja',
            ])
            ->assertRedirect(route('belanja.index'))
            ->assertSessionHas('success');

        // 1. batch_barang stok 0 & status_karantina = true
        $expiredBatch->refresh();
        $this->assertSame(0, $expiredBatch->stok);
        $this->assertTrue($expiredBatch->status_karantina);

        // 2. kartu_stok tercatat
        $this->assertDatabaseHas('kartu_stok', [
            'id_barang' => $amox->id_barang,
            'id_batch_barang' => $expiredBatch->id_batch_barang,
            'jenis_mutasi' => 'Karantina ED',
            'qty_keluar' => 5,
            'stok_sesudah' => 0,
        ]);

        // 3. activity_log tercatat
        $log = ActivityLog::query()
            ->where('aktivitas', ActivityLog::AKTIVITAS_PENYESUAIAN_STOK)
            ->latest('id_activity')
            ->first();
        $this->assertNotNull($log);
        $this->assertStringContainsString('Karantina ED', $log->keterangan);
        $this->assertStringContainsString('Diretur ke Supplier', $log->keterangan);

        // 4. Amoxicillin OTOMATIS hilang dari Daftar Belanja (karena stok aktifnya 24 > stok_minimum 10)
        $this->actingAs($this->apoteker)
            ->get(route('belanja.index'))
            ->assertOk()
            ->assertSee('Batch AMX-2509 berhasil dikeluarkan')
            ->assertDontSee('Amoxicillin 500mg')
            ->assertDontSee('OBT-002');

        // Setelah flash message selesai, nomor batch AMX-2509 juga tidak muncul lagi di halaman
        $this->actingAs($this->apoteker)
            ->get(route('belanja.index'))
            ->assertOk()
            ->assertDontSee('AMX-2509');
    }
}
