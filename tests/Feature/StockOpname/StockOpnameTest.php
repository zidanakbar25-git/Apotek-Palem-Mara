<?php

namespace Tests\Feature\StockOpname;

use App\Models\ActivityLog;
use App\Models\Barang;
use App\Models\BatchBarang;
use App\Models\DetailStockOpname;
use App\Models\KartuStok;
use App\Models\StockOpname;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockOpnameTest extends TestCase
{
    use RefreshDatabase;

    private User $apoteker;

    private User $staff;

    private User $owner;

    private User $kasir;

    private StockOpname $finalQ3;

    private StockOpname $draftQ4;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->apoteker = User::where('username', 'apoteker')->firstOrFail();
        $this->staff = User::where('username', 'staff')->firstOrFail();
        $this->owner = User::where('username', 'owner')->firstOrFail();
        $this->kasir = User::where('username', 'kasir')->firstOrFail();

        $this->finalQ3 = StockOpname::where('periode', '2026-Q3')->firstOrFail();
        $this->draftQ4 = StockOpname::where('periode', '2026-Q4')->firstOrFail();
    }

    public function test_role_access_control_for_stock_opname_routes(): void
    {
        // Owner & Kasir tidak boleh mengakses modul Stock Opname
        $this->actingAs($this->owner)
            ->get(route('opname.index'))
            ->assertForbidden();

        $this->actingAs($this->kasir)
            ->get(route('opname.index'))
            ->assertForbidden();

        $this->actingAs($this->owner)
            ->post(route('opname.store'), [
                'tanggal_mulai' => '2027-01-01',
                'tanggal_selesai' => '2027-01-31',
                'cakupan' => 'Prekursor',
            ])
            ->assertForbidden();

        // Staff boleh melihat halaman & simpan draf, tetapi tidak boleh konfirmasi final
        $this->actingAs($this->staff)
            ->get(route('opname.index'))
            ->assertOk()
            ->assertSee('Triwulan IV 2026 (Okt–Des 2026)')
            ->assertSee('Menunggu Validasi Apoteker')
            ->assertDontSee('id="openConfirmOpnameBtn"', false);

        $this->actingAs($this->staff)
            ->post(route('opname.confirm', $this->draftQ4))
            ->assertForbidden();

        // Apoteker boleh melihat tombol Validasi Final
        $this->actingAs($this->apoteker)
            ->get(route('opname.index'))
            ->assertOk()
            ->assertSee('Validasi Final')
            ->assertSee('id="openConfirmOpnameBtn"', false);
    }

    public function test_creating_custom_date_range_session_copies_system_stock_and_validates_dates(): void
    {
        // Validasi: tanggal_selesai sebelum tanggal_mulai harus ditolak
        $this->actingAs($this->staff)
            ->postJson(route('opname.store'), [
                'tanggal_mulai' => '2027-02-15',
                'tanggal_selesai' => '2027-02-01',
                'cakupan' => 'Prekursor',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['tanggal_selesai']);

        // Buat sesi parsial Prekursor dengan rentang kustom (mis. 1 bulan: 1 Jan 2027 - 31 Jan 2027)
        $response = $this->actingAs($this->staff)
            ->post(route('opname.store'), [
                'tanggal_mulai' => '2027-01-01',
                'tanggal_selesai' => '2027-01-31',
                'cakupan' => 'Prekursor',
            ]);

        $created = StockOpname::where('periode', '20270101-20270131')
            ->where('cakupan', 'Prekursor')
            ->first();

        $this->assertNotNull($created);
        $this->assertSame('Opname 1 Jan 2027 – 31 Jan 2027', $created->label);
        $this->assertSame('Draf', $created->status);
        $this->assertSame($this->staff->id_user, $created->id_user_draf);
        $this->assertNull($created->id_user_validasi);

        $response->assertRedirect(route('opname.index', ['opname' => $created->id_stock_opname]))
            ->assertSessionHas('success');

        // Hanya batch dari barang berjenis Prekursor (Actifed / ACT-2601) yang tersalin
        $details = DetailStockOpname::where('id_stock_opname', $created->id_stock_opname)->get();
        $this->assertCount(1, $details);

        $actedBatch = BatchBarang::where('nomor_batch', 'ACT-2601')->firstOrFail();
        $detail = $details->firstOrFail();
        $this->assertSame($actedBatch->id_batch_barang, $detail->id_batch_barang);
        $this->assertSame((int) $actedBatch->stok, $detail->stok_sistem);
        $this->assertSame((int) $actedBatch->stok, $detail->stok_fisik);
        $this->assertSame(0, $detail->selisih);
        $this->assertSame('12654.00', (string) $detail->harga_beli_snapshot);

        // Pembanding dinamis pada sesi rentang tanggal baru tetap mendeteksi 2026-Q3 (Final) sebagai sesi sebelumnya
        $this->actingAs($this->staff)
            ->getJson(route('opname.index', ['opname' => $created->id_stock_opname]))
            ->assertOk()
            ->assertJsonPath('summary.previous_session.periode', '2026-Q3')
            ->assertJsonPath('summary.rows.0.prev_stok_fisik', 9);

        // Duplikat rentang tanggal & cakupan ditolak
        $this->actingAs($this->staff)
            ->postJson(route('opname.store'), [
                'tanggal_mulai' => '2027-01-01',
                'tanggal_selesai' => '2027-01-31',
                'cakupan' => 'Prekursor',
            ])
            ->assertUnprocessable();

        // Draf kedua pada cakupan yang sama (meski rentang berbeda) juga ditolak
        $this->actingAs($this->staff)
            ->postJson(route('opname.store'), [
                'tanggal_mulai' => '2027-02-01',
                'tanggal_selesai' => '2027-02-28',
                'cakupan' => 'Prekursor',
            ])
            ->assertUnprocessable();
    }

    public function test_staff_can_save_and_resume_draft_and_cannot_edit_final_session(): void
    {
        $detailPcm = DetailStockOpname::query()
            ->where('id_stock_opname', $this->draftQ4->id_stock_opname)
            ->whereHas('batchBarang', fn ($q) => $q->where('nomor_batch', 'PCM-2601'))
            ->firstOrFail();

        $detailOmr = DetailStockOpname::query()
            ->where('id_stock_opname', $this->draftQ4->id_stock_opname)
            ->whereHas('batchBarang', fn ($q) => $q->where('nomor_batch', 'OMR-2602'))
            ->firstOrFail();

        $response = $this->actingAs($this->staff)
            ->put(route('opname.draft.save', $this->draftQ4), [
                'items' => [
                    $detailPcm->id_detail_opname => [
                        'stok_fisik' => 20,
                        'alasan' => '2 strip rusak kemasan saat penataan',
                    ],
                    $detailOmr->id_detail_opname => [
                        'stok_fisik' => 10,
                        'alasan' => '2 unit bonus promo supplier',
                    ],
                ],
            ]);

        $response->assertRedirect(route('opname.index', ['opname' => $this->draftQ4->id_stock_opname]))
            ->assertSessionHas('success');

        $detailPcm->refresh();
        $detailOmr->refresh();

        $this->assertSame(20, $detailPcm->stok_fisik);
        $this->assertSame(-2, $detailPcm->selisih);
        $this->assertSame('2 strip rusak kemasan saat penataan', $detailPcm->alasan);

        $this->assertSame(10, $detailOmr->stok_fisik);
        $this->assertSame(2, $detailOmr->selisih);
        $this->assertSame('2 unit bonus promo supplier', $detailOmr->alasan);

        // Melanjutkan draf menampilkan kembali data yang sudah disimpan
        $this->actingAs($this->staff)
            ->get(route('opname.index', ['opname' => $this->draftQ4->id_stock_opname]))
            ->assertOk()
            ->assertSee('2 strip rusak kemasan saat penataan')
            ->assertSee('2 unit bonus promo supplier');

        // Sesi Final tidak boleh diubah drafnya
        $finalDetail = DetailStockOpname::where('id_stock_opname', $this->finalQ3->id_stock_opname)->firstOrFail();
        $this->actingAs($this->apoteker)
            ->putJson(route('opname.draft.save', $this->finalQ3), [
                'items' => [
                    $finalDetail->id_detail_opname => [
                        'stok_fisik' => 99,
                        'alasan' => 'Ubah paksa',
                    ],
                ],
            ])
            ->assertUnprocessable();
    }

    public function test_summary_computes_discrepancies_rupiah_values_and_previous_quarter_comparison(): void
    {
        // Tambah batch baru pada OBT-001 yang belum ada di sesi 2026-Q3 Final untuk uji "Batch baru"
        $pcm = Barang::where('kode_barang', 'OBT-001')->firstOrFail();
        $newBatch = BatchBarang::create([
            'id_barang' => $pcm->id_barang,
            'nomor_batch' => 'PCM-2612',
            'tanggal_kadaluarsa' => '2028-12-31',
            'stok' => 10,
            'status_karantina' => false,
        ]);

        DetailStockOpname::create([
            'id_stock_opname' => $this->draftQ4->id_stock_opname,
            'id_batch_barang' => $newBatch->id_batch_barang,
            'stok_sistem' => 10,
            'stok_fisik' => 10,
            'selisih' => 0,
            'harga_beli_snapshot' => 6200.00,
            'alasan' => null,
        ]);

        $response = $this->actingAs($this->apoteker)
            ->getJson(route('opname.index', ['opname' => $this->draftQ4->id_stock_opname]));

        $response->assertOk()
            // #85 Pembanding triwulan lalu menunjuk ke 2026-Q3 Final
            ->assertJsonPath('summary.previous_session.periode', '2026-Q3')
            // #82 Ringkasan selisih kurang (PCM-2601: -1 * 6200 = 6200) & lebih (OMR-2602: +1 * 48000 = 48000)
            ->assertJsonPath('summary.kurang.batch_count', 1)
            ->assertJsonPath('summary.kurang.barang_count', 1)
            ->assertJsonPath('summary.kurang.total_unit', 1)
            ->assertJsonPath('summary.kurang.total_nilai', 6200)
            ->assertJsonPath('summary.lebih.batch_count', 1)
            ->assertJsonPath('summary.lebih.barang_count', 1)
            ->assertJsonPath('summary.lebih.total_unit', 1)
            ->assertJsonPath('summary.lebih.total_nilai', 48000)
            ->assertJsonPath('summary.net_unit', 0)
            ->assertJsonPath('summary.net_nilai', 41800);

        $rows = collect($response->json('summary.rows'));
        $pcmOldBatchRow = $rows->firstWhere('nomor_batch', 'PCM-2601');
        $pcmNewBatchRow = $rows->firstWhere('nomor_batch', 'PCM-2612');

        $this->assertSame(20, $pcmOldBatchRow['prev_stok_fisik']);
        $this->assertSame(-6200, $pcmOldBatchRow['nilai_selisih']);
        $this->assertNull($pcmNewBatchRow['prev_stok_fisik']);

        // #81 Agregasi per barang untuk Paracetamol 500mg (3 batch: 22+30+10=62 sistem, 21+30+10=61 fisik, selisih -1, nilai -6200)
        $barangSummaries = collect($response->json('summary.barang_summaries'));
        $pcmSummary = $barangSummaries->firstWhere('kode_barang', 'OBT-001');
        $this->assertSame(3, $pcmSummary['batch_count']);
        $this->assertSame(62, $pcmSummary['stok_sistem']);
        $this->assertSame(61, $pcmSummary['stok_fisik']);
        $this->assertSame(-1, $pcmSummary['selisih']);
        $this->assertSame(-6200, $pcmSummary['nilai_selisih']);
        $this->assertSame(50, $pcmSummary['prev_stok_fisik']);
    }

    public function test_confirmation_requires_reason_for_all_discrepancies(): void
    {
        $detailPcm = DetailStockOpname::query()
            ->where('id_stock_opname', $this->draftQ4->id_stock_opname)
            ->whereHas('batchBarang', fn ($q) => $q->where('nomor_batch', 'PCM-2601'))
            ->firstOrFail();

        $response = $this->actingAs($this->apoteker)
            ->post(route('opname.confirm', $this->draftQ4), [
                'items' => [
                    $detailPcm->id_detail_opname => [
                        'stok_fisik' => 20,
                        'alasan' => '   ',
                    ],
                ],
            ]);

        $response->assertRedirect()
            ->assertSessionHasErrors(["items.{$detailPcm->id_detail_opname}.alasan", 'opname'])
            ->assertSessionHas('error');

        $this->draftQ4->refresh();
        $this->assertSame('Draf', $this->draftQ4->status);
        $this->assertNull($this->draftQ4->tanggal_konfirmasi);
    }

    public function test_apoteker_confirmation_applies_delta_stock_adjustment_kartu_stok_and_activity_log(): void
    {
        // Simulasikan ada penjualan berjalan sebelum konfirmasi final pada batch PCM-2601:
        // stok sistem saat snapshot = 22, stok fisik opname = 21 (selisih -1),
        // stok terkini turun menjadi 19 -> Opsi A (delta) harus menghasilkan 19 + (-1) = 18.
        $batchPcm = BatchBarang::where('nomor_batch', 'PCM-2601')->firstOrFail();
        $batchPcm->stok = 19;
        $batchPcm->save();

        $batchOmr = BatchBarang::where('nomor_batch', 'OMR-2602')->firstOrFail();
        $this->assertSame(8, $batchOmr->stok); // selisih +1 -> 9

        $kartuBefore = KartuStok::count();
        $auditBefore = ActivityLog::count();

        $response = $this->actingAs($this->apoteker)
            ->post(route('opname.confirm', $this->draftQ4));

        $response->assertRedirect(route('opname.index', ['opname' => $this->draftQ4->id_stock_opname]))
            ->assertSessionHas('success');

        $this->draftQ4->refresh();
        $this->assertSame('Final', $this->draftQ4->status);
        $this->assertSame($this->apoteker->id_user, $this->draftQ4->id_user_validasi);
        $this->assertNotNull($this->draftQ4->tanggal_konfirmasi);

        // Cek penyesuaian stok batch (Opsi A delta)
        $batchPcm->refresh();
        $batchOmr->refresh();
        $this->assertSame(18, $batchPcm->stok);
        $this->assertSame(9, $batchOmr->stok);

        // Cek Kartu Stok bertambah 2 mutasi (hanya batch yang selisih != 0)
        $this->assertSame($kartuBefore + 2, KartuStok::count());

        $this->assertDatabaseHas('kartu_stok', [
            'id_batch_barang' => $batchPcm->id_batch_barang,
            'id_user' => $this->apoteker->id_user,
            'jenis_mutasi' => 'Opname',
            'no_referensi' => '2026-Q4',
            'qty_masuk' => 0,
            'qty_keluar' => 1,
            'stok_sebelum' => 19,
            'stok_sesudah' => 18,
        ]);

        $this->assertDatabaseHas('kartu_stok', [
            'id_batch_barang' => $batchOmr->id_batch_barang,
            'id_user' => $this->apoteker->id_user,
            'jenis_mutasi' => 'Opname',
            'no_referensi' => '2026-Q4',
            'qty_masuk' => 1,
            'qty_keluar' => 0,
            'stok_sebelum' => 8,
            'stok_sesudah' => 9,
        ]);

        // Cek Activity Log tercatat untuk keduanya
        $this->assertSame($auditBefore + 2, ActivityLog::count());
        $this->assertDatabaseHas('activity_log', [
            'id_user' => $this->apoteker->id_user,
            'role_snapshot' => 'Apoteker',
            'aktivitas' => 'Penyesuaian Stok',
            'referensi' => '2026-Q4',
        ]);

        // Konfirmasi ulang pada sesi Final ditolak
        $this->actingAs($this->apoteker)
            ->postJson(route('opname.confirm', $this->draftQ4))
            ->assertUnprocessable();
    }

    public function test_export_excel_endpoint_downloads_formatted_spreadsheet(): void
    {
        $response = $this->actingAs($this->staff)
            ->get(route('opname.export', $this->draftQ4));

        $response->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="stock_opname_2026-Q4.xls"')
            ->assertSee('Triwulan IV 2026 (Okt–Des 2026)')
            ->assertSee('PCM-2601')
            ->assertSee('TOTAL SELISIH KURANG')
            ->assertSee('TOTAL SELISIH LEBIH');
    }
}
