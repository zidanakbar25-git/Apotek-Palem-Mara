<?php

namespace Tests\Feature\Integration;

use App\Models\ActivityLog;
use App\Models\Barang;
use App\Models\BatchBarang;
use App\Models\DetailStockOpname;
use App\Models\KartuStok;
use App\Models\StockOpname;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class Sprint2CrossModuleIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private User $apoteker;

    private User $staff;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->apoteker = User::where('username', 'apoteker')->firstOrFail();
        $this->staff = User::where('username', 'staff')->firstOrFail();
        $this->owner = User::where('username', 'owner')->firstOrFail();
    }

    public function test_penerimaan_rejects_expired_batch_via_http_validation(): void
    {
        $barang = Barang::where('kode_barang', 'OBT-001')->firstOrFail();
        $supplier = Supplier::firstOrFail();
        $expiredDate = Carbon::now('Asia/Jakarta')->subMonths(2)->startOfMonth()->toDateString();

        $this->actingAs($this->staff)
            ->post(route('penerimaan.store'), [
                'no_penerimaan' => 'PB-INT-ED-01',
                'no_faktur' => 'FKT-INT-ED-01',
                'id_supplier' => $supplier->id_supplier,
                'jenis_sumber' => 'COD',
                'tanggal' => Carbon::now('Asia/Jakarta')->toDateString(),
                'detail' => [
                    [
                        'id_barang' => $barang->id_barang,
                        'nomor_batch' => 'PCM-ED-999',
                        'tanggal_kadaluarsa' => $expiredDate,
                        'jumlah_kemasan' => 1,
                        'harga_kemasan' => 60000,
                        'diskon_1' => 0,
                        'diskon_2' => 0,
                        'ppn' => 0,
                    ],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasErrors(['detail.0.tanggal_kadaluarsa']);

        $this->assertDatabaseMissing('batch_barang', [
            'nomor_batch' => 'PCM-ED-999',
        ]);
    }

    public function test_full_sprint2_end_to_end_flow_penerimaan_stok_karantina_opname_and_audit_log(): void
    {
        // 1. PENERIMAAN BARANG (Krisna): Staff terima batch baru untuk Prekursor OBT-003 dengan perubahan harga beli
        $prekursor = Barang::where('kode_barang', 'OBT-003')->firstOrFail();
        $supplier = Supplier::firstOrFail();
        $futureEd = Carbon::now('Asia/Jakarta')->addYear()->endOfMonth()->toDateString();

        $this->actingAs($this->staff)
            ->post(route('penerimaan.store'), [
                'no_penerimaan' => 'PB-INT-2027-01',
                'no_faktur' => 'FKT-INT-2027-01',
                'id_supplier' => $supplier->id_supplier,
                'jenis_sumber' => 'COD',
                'tanggal' => Carbon::now('Asia/Jakarta')->toDateString(),
                'detail' => [
                    [
                        'id_barang' => $prekursor->id_barang,
                        'nomor_batch' => 'ACT-INT-01',
                        'tanggal_kadaluarsa' => $futureEd,
                        'jumlah_kemasan' => 2, // isi_per_kemasan = 3 -> +6 botol
                        'harga_kemasan' => 45000, // 90000 / 6 = 15000 per botol (lama: 12654)
                        'diskon_1' => 0,
                        'diskon_2' => 0,
                        'ppn' => 0,
                    ],
                ],
            ])
            ->assertRedirect();

        $newBatch = BatchBarang::where('nomor_batch', 'ACT-INT-01')->firstOrFail();
        $this->assertSame(6, $newBatch->stok);

        // Pastikan harga beli di barang & ActivityLog (Harga Beli) tercatat
        $this->assertDatabaseHas('activity_log', [
            'aktivitas' => ActivityLog::AKTIVITAS_HARGA_BELI,
            'referensi' => 'FKT-INT-2027-01',
            'role_snapshot' => 'Staff',
        ]);

        // 2. STOK & KARANTINA ED (Zidan): Batch baru tampil di Kartu Stok, dan Karantina ED mencatat Audit Log
        $this->actingAs($this->apoteker)
            ->get(route('stok.kartu', $prekursor))
            ->assertOk()
            ->assertSee('FKT-INT-2027-01')
            ->assertSee('Barang Masuk');

        $expiredBatch = BatchBarang::where('nomor_batch', 'AMX-2509')->firstOrFail();
        $this->actingAs($this->apoteker)
            ->post(route('stok.quarantine', $expiredBatch), [
                'tindakan' => 'Dimusnahkan',
                'catatan' => 'Integrasi Sprint 2',
            ])
            ->assertRedirect(route('stok.expired'));

        $expiredBatch->refresh();
        $this->assertSame(0, $expiredBatch->stok);
        $this->assertTrue($expiredBatch->status_karantina);

        $karantinaLog = ActivityLog::query()
            ->where('aktivitas', ActivityLog::AKTIVITAS_PENYESUAIAN_STOK)
            ->where('keterangan', 'like', '%AMX-2509%')
            ->first();
        $this->assertNotNull($karantinaLog);

        // 3. STOCK OPNAME (Rizki): Buat sesi rentang tanggal untuk Prekursor, catat selisih pada batch baru, lalu validasi Final
        $this->actingAs($this->staff)
            ->post(route('opname.store'), [
                'tanggal_mulai' => '2027-01-01',
                'tanggal_selesai' => '2027-01-31',
                'cakupan' => 'Prekursor',
            ])
            ->assertRedirect();

        $opname = StockOpname::where('periode', '20270101-20270131')
            ->where('cakupan', 'Prekursor')
            ->firstOrFail();

        $detailNewBatch = DetailStockOpname::query()
            ->where('id_stock_opname', $opname->id_stock_opname)
            ->where('id_batch_barang', $newBatch->id_batch_barang)
            ->firstOrFail();

        $this->assertSame(6, $detailNewBatch->stok_sistem);

        // Staff simpan draf dengan selisih -1
        $this->actingAs($this->staff)
            ->put(route('opname.draft.save', $opname), [
                'items' => [
                    $detailNewBatch->id_detail_opname => [
                        'stok_fisik' => 5,
                        'alasan' => '1 botol bocor saat penyimpanan',
                    ],
                ],
            ])
            ->assertRedirect();

        // Apoteker konfirmasi Final
        $this->actingAs($this->apoteker)
            ->post(route('opname.confirm', $opname))
            ->assertRedirect();

        $newBatch->refresh();
        $this->assertSame(5, $newBatch->stok);

        $this->assertDatabaseHas('kartu_stok', [
            'id_batch_barang' => $newBatch->id_batch_barang,
            'jenis_mutasi' => 'Opname',
            'no_referensi' => '20270101-20270131',
            'qty_keluar' => 1,
            'stok_sebelum' => 6,
            'stok_sesudah' => 5,
        ]);

        // 4. RIWAYAT PERUBAHAN / AUDIT LOG (Taryadi): Owner melihat seluruh jejak perubahan dari 3 modul sekaligus
        $this->actingAs($this->owner)
            ->get(route('audit.index'))
            ->assertOk()
            ->assertSee('FKT-INT-2027-01')
            ->assertSee('AMX-2509')
            ->assertSee('20270101-20270131')
            ->assertSee('1 botol bocor saat penyimpanan');

        // Cek juga kartu stok OBT-003 menampilkan mutasi Barang Masuk + Opname secara berurutan
        $this->assertSame(
            2,
            KartuStok::where('id_batch_barang', $newBatch->id_batch_barang)->count()
        );
    }
}
