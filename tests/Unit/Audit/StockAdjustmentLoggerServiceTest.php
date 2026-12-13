<?php

namespace Tests\Unit\Audit;

use App\Models\ActivityLog;
use App\Models\Barang;
use App\Models\BatchBarang;
use App\Models\Satuan;
use App\Models\User;
use App\Services\Audit\StockAdjustmentLoggerService;
use Carbon\Carbon;
use InvalidArgumentException;
use LogicException;
use Tests\TestCase;

class StockAdjustmentLoggerServiceTest extends TestCase
{
    private StockAdjustmentLoggerService $service;

    private Barang $barang;

    private BatchBarang $batch;

    private User $apoteker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new StockAdjustmentLoggerService;

        $satuan = new Satuan(['nama_satuan' => 'Strip']);
        $satuan->id_satuan = 1;

        $this->barang = new Barang([
            'kode_barang' => 'OBT-001',
            'nama_barang' => 'Paracetamol 500mg',
        ]);
        $this->barang->id_barang = 1;
        $this->barang->setRelation('satuanJual', $satuan);

        $this->batch = new BatchBarang([
            'id_barang' => 1,
            'nomor_batch' => 'PCM-2601',
            'stok' => 10,
            'status_karantina' => false,
        ]);
        $this->batch->id_batch_barang = 1;

        $this->apoteker = new User([
            'nama_lengkap' => 'Apt. Rina Sari, S.Farm',
            'username' => 'apoteker',
            'role' => 'Apoteker',
            'status' => 'Aktif',
        ]);
        $this->apoteker->id_user = 2;
    }

    public function test_builds_consistent_stock_adjustment_descriptions_for_opname_and_koreksi(): void
    {
        $opnameText = $this->service->buildKeterangan(
            barang: $this->barang,
            selisihQty: -1,
            alasan: '1 strip rusak kemasan',
            sumberPenyesuaian: 'Validasi Final Opname Q3',
            batch: $this->batch,
            satuanLabel: 'Strip',
        );

        $this->assertSame(
            'Validasi Final Opname Q3: Paracetamol 500mg Batch PCM-2601 selisih -1 strip (1 strip rusak kemasan)',
            $opnameText
        );

        $koreksiText = $this->service->buildKeterangan(
            barang: $this->barang,
            selisihQty: 5,
            alasan: 'Koreksi salah hitung kemasan masuk',
            sumberPenyesuaian: StockAdjustmentLoggerService::SUMBER_KOREKSI,
            batch: null,
            satuanLabel: 'Strip',
        );

        $this->assertSame(
            'Koreksi: Paracetamol 500mg selisih +5 strip (Koreksi salah hitung kemasan masuk)',
            $koreksiText
        );
    }

    public function test_returns_null_when_stock_delta_is_zero(): void
    {
        $result = $this->service->record(
            barang: $this->barang,
            user: $this->apoteker,
            selisihQty: 0,
            alasan: 'Stok fisik sesuai sistem',
            referensi: 'OPN-2026-Q4',
        );

        $this->assertNull($result);
    }

    public function test_validates_mandatory_reason_reference_and_batch_constraints(): void
    {
        $invalidCalls = [
            fn () => $this->service->record($this->barang, $this->apoteker, -1, '   ', 'OPN-2026-Q3'),
            fn () => $this->service->record($this->barang, $this->apoteker, -1, 'Kemasan rusak', '   '),
            fn () => $this->service->record($this->barang, $this->apoteker, -1, 'Kemasan rusak', str_repeat('X', 61)),
            fn () => $this->service->record($this->barang, $this->apoteker, -1, 'Kemasan rusak', 'OPN-1', '   '),
            fn () => $this->service->adjustBatchAndLog(
                barang: $this->barang,
                batch: $this->batch,
                user: $this->apoteker,
                selisihQty: -25, // 10 - 25 = -15 (stok negatif ditolak BR-07)
                alasan: 'Rusak',
                referensi: 'OPN-1',
            ),
            fn () => $this->service->adjustBatchAndLog(
                barang: $this->barang,
                batch: new BatchBarang(['id_barang' => 999, 'nomor_batch' => 'OTHER', 'stok' => 10]),
                user: $this->apoteker,
                selisihQty: -1,
                alasan: 'Rusak',
                referensi: 'OPN-1',
            ),
            fn () => $this->service->adjustBatchAndLog(
                barang: $this->barang,
                batch: $this->batch,
                user: $this->apoteker,
                selisihQty: -1,
                alasan: 'Rusak',
                referensi: 'OPN-1',
                jenisMutasi: 'MutasiIlegal',
            ),
        ];

        foreach ($invalidCalls as $call) {
            try {
                $call();
                $this->fail('Seharusnya melempar InvalidArgumentException.');
            } catch (InvalidArgumentException $exception) {
                $this->assertNotEmpty($exception->getMessage());
            }
        }
    }

    public function test_activity_log_is_immutable_and_formats_badges_and_timestamps(): void
    {
        $log = new ActivityLog([
            'id_user' => 2,
            'tanggal' => Carbon::create(2026, 9, 30, 18, 10, 0, 'Asia/Jakarta'),
            'role_snapshot' => 'Apoteker',
            'aktivitas' => ActivityLog::AKTIVITAS_PENYESUAIAN_STOK,
            'referensi' => 'OPN-2026-Q3',
            'keterangan' => 'Actifed: Rp 12.200 -> Rp 12.654',
        ]);
        $log->id_activity = 1;
        $log->exists = true;
        $log->setRelation('user', $this->apoteker);

        $this->assertSame('warning', $log->badgeVariant());
        $this->assertSame('2026-09-30 18:10', $log->formattedWaktu());
        $this->assertSame('Apt. Rina Sari, S.Farm', $log->namaPelaku());
        $this->assertSame('Actifed: Rp 12.200 → Rp 12.654', $log->formattedKeterangan());

        $priceLog = new ActivityLog(['aktivitas' => ActivityLog::AKTIVITAS_HARGA_BELI]);
        $cancelLog = new ActivityLog(['aktivitas' => ActivityLog::AKTIVITAS_PEMBATALAN_RETUR]);
        $this->assertSame('info', $priceLog->badgeVariant());
        $this->assertSame('danger', $cancelLog->badgeVariant());

        try {
            $log->keterangan = 'Diubah paksa';
            $log->save();
            $this->fail('Seharusnya menolak pengubahan ActivityLog.');
        } catch (LogicException $e) {
            $this->assertStringContainsString('permanen', $e->getMessage());
        }

        try {
            $log->delete();
            $this->fail('Seharusnya menolak penghapusan ActivityLog.');
        } catch (LogicException $e) {
            $this->assertStringContainsString('permanen', $e->getMessage());
        }
    }
}
