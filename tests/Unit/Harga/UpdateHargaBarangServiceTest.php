<?php

namespace Tests\Unit\Harga;

use App\Models\Barang;
use App\Models\User;
use App\Services\Harga\PriceCalculatorService;
use App\Services\Harga\PriceChangeLoggerService;
use App\Services\Harga\UpdateHargaBarangService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class UpdateHargaBarangServiceTest extends TestCase
{
    use RefreshDatabase;

    private UpdateHargaBarangService $service;

    private User $apoteker;

    private Barang $obatBiasa;

    private Barang $obatKonsinyasi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->service = new UpdateHargaBarangService(
            calculator: new PriceCalculatorService,
            logger: new PriceChangeLoggerService,
        );

        $this->apoteker = User::where('username', 'apoteker')->firstOrFail();
        $this->obatBiasa = Barang::where('kode_barang', 'OBT-001')->firstOrFail();
        $this->obatKonsinyasi = Barang::where('kode_barang', 'OBT-004')->firstOrFail();
    }

    public function test_updates_non_consignment_barang_and_records_logs_atomically(): void
    {
        $result = $this->service->execute($this->obatBiasa, $this->apoteker, [
            'unit_price' => 70000,
            'qty' => 1,
            'pack_size' => 10,
            'disc1' => 10,
            'disc2' => 0,
            'ppn' => 11,
            'margin' => 20,
            'margin_mode' => 'preset',
        ]);

        // 70000 * 0.9 * 1.11 = 69930; / 10 = 6993; jual 20% = round(6993 * 1.2) = 8392
        $this->assertTrue($result['changed']);
        $this->assertTrue($result['harga_beli_changed']);
        $this->assertTrue($result['harga_jual_changed']);
        $this->assertSame(6993.0, $result['new_harga_beli']);
        $this->assertSame(8392.0, $result['new_harga_jual']);
        $this->assertNull($result['warning_message']);
        $this->assertNotNull($result['logs']['harga_beli']);
        $this->assertNotNull($result['logs']['harga_jual']);
    }

    public function test_rejects_invalid_consignment_sell_price(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->execute($this->obatKonsinyasi, $this->apoteker, [
            'harga_beli' => 50000,
            'harga_jual' => 0,
        ]);
    }

    public function test_rejects_missing_required_fields_for_non_consignment(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->execute($this->obatBiasa, $this->apoteker, [
            'qty' => 1,
        ]);
    }

    public function test_consignment_update_rolls_back_barang_if_logging_fails(): void
    {
        $failingLogger = $this->createMock(PriceChangeLoggerService::class);
        $failingLogger->method('recordPriceChanges')
            ->willThrowException(new \RuntimeException('Simulasi gagal tulis log'));

        $service = new UpdateHargaBarangService(
            calculator: new PriceCalculatorService,
            logger: $failingLogger,
        );

        $originalBuy = (string) $this->obatKonsinyasi->harga_beli;
        $originalSell = (string) $this->obatKonsinyasi->harga_jual;

        try {
            $service->execute($this->obatKonsinyasi, $this->apoteker, [
                'harga_beli' => 99000,
                'harga_jual' => 125000,
            ]);
            $this->fail('Seharusnya melempar RuntimeException saat logger gagal.');
        } catch (\RuntimeException) {
            // Expected rollback
        }

        $this->obatKonsinyasi->refresh();
        $this->assertSame($originalBuy, (string) $this->obatKonsinyasi->harga_beli);
        $this->assertSame($originalSell, (string) $this->obatKonsinyasi->harga_jual);
    }
}
