<?php

namespace Tests\Unit\Harga;

use App\Models\ActivityLog;
use App\Models\Barang;
use App\Models\RiwayatHarga;
use App\Models\User;
use App\Services\Harga\PriceChangeLoggerService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class PriceChangeLoggerServiceTest extends TestCase
{
    use RefreshDatabase;

    private PriceChangeLoggerService $logger;

    private Barang $barang;

    private User $apoteker;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->logger = new PriceChangeLoggerService;
        $this->barang = Barang::where('kode_barang', 'OBT-001')->firstOrFail();
        $this->apoteker = User::where('username', 'apoteker')->firstOrFail();
    }

    public function test_records_buy_and_sell_price_changes_to_riwayat_harga_and_activity_log(): void
    {
        $initialRiwayatCount = RiwayatHarga::count();
        $initialAuditCount = ActivityLog::count();

        $logs = $this->logger->recordPriceChanges(
            barang: $this->barang,
            user: $this->apoteker,
            oldBuyPrice: 6200,
            newBuyPrice: 6500,
            oldSellPrice: 8000,
            newSellPrice: 8500,
            referensi: 'UPDATE-CARD',
            sumberKeterangan: 'Kalkulator Margin 30%',
        );

        $this->assertNotNull($logs['harga_beli']);
        $this->assertNotNull($logs['harga_jual']);
        $this->assertSame($initialRiwayatCount + 2, RiwayatHarga::count());
        $this->assertSame($initialAuditCount + 2, ActivityLog::count());

        $this->assertDatabaseHas('riwayat_harga', [
            'id_barang' => $this->barang->id_barang,
            'id_user' => $this->apoteker->id_user,
            'jenis_harga' => 'Harga Beli',
            'referensi' => 'UPDATE-CARD',
            'harga_lama' => 6200.00,
            'harga_baru' => 6500.00,
        ]);

        $this->assertDatabaseHas('riwayat_harga', [
            'id_barang' => $this->barang->id_barang,
            'id_user' => $this->apoteker->id_user,
            'jenis_harga' => 'Harga Jual',
            'referensi' => 'UPDATE-CARD',
            'harga_lama' => 8000.00,
            'harga_baru' => 8500.00,
        ]);

        $this->assertDatabaseHas('activity_log', [
            'id_user' => $this->apoteker->id_user,
            'role_snapshot' => 'Apoteker',
            'aktivitas' => 'Harga Jual',
            'referensi' => 'OBT-001',
            'keterangan' => 'Paracetamol 500mg: Rp 8.000 -> Rp 8.500 (Kalkulator Margin 30%)',
        ]);
    }

    public function test_skips_logging_when_old_and_new_prices_are_identical(): void
    {
        $initialRiwayatCount = RiwayatHarga::count();
        $initialAuditCount = ActivityLog::count();

        $logs = $this->logger->recordPriceChanges(
            barang: $this->barang,
            user: $this->apoteker,
            oldBuyPrice: 6200,
            newBuyPrice: 6200,
            oldSellPrice: 8000,
            newSellPrice: 8000,
            referensi: 'UPDATE-CARD',
        );

        $this->assertNull($logs['harga_beli']);
        $this->assertNull($logs['harga_jual']);
        $this->assertSame($initialRiwayatCount, RiwayatHarga::count());
        $this->assertSame($initialAuditCount, ActivityLog::count());
    }

    public function test_validates_price_change_logger_inputs(): void
    {
        $invalidCalls = [
            fn () => $this->logger->record($this->barang, $this->apoteker, 'Harga Promo', 1000, 2000, 'REF-1'),
            fn () => $this->logger->record($this->barang, $this->apoteker, 'Harga Beli', -100, 2000, 'REF-1'),
            fn () => $this->logger->record($this->barang, $this->apoteker, 'Harga Jual', 1000, -50, 'REF-1'),
            fn () => $this->logger->record($this->barang, $this->apoteker, 'Harga Jual', 1000, 2000, '   '),
            fn () => $this->logger->record($this->barang, $this->apoteker, 'Harga Jual', 1000, 2000, str_repeat('A', 61)),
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
}
