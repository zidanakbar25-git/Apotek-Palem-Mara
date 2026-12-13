<?php

namespace Tests\Unit\Services;

use App\Services\PenerimaanCalculationService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class PenerimaanCalculationServiceTest extends TestCase
{
    private PenerimaanCalculationService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new PenerimaanCalculationService();
    }

    public function test_calculate_purchase_price_per_selling_unit(): void
    {
        $result = $this->service->calculateItem(
            hargaKemasan: 36000,
            jumlahKemasan: 1,
            diskon1: 5,
            diskon2: 0,
            ppn: 11,
            isiPerKemasan: 3
        );

        $this->assertEquals(34200, $result['total_setelah_diskon']);
        $this->assertEquals(3762, $result['nilai_ppn']);
        $this->assertEquals(37962, $result['subtotal']);
        $this->assertEquals(12654, $result['harga_beli_satuan']);
    }

    public function test_calculate_two_level_discount(): void
    {
        $result = $this->service->calculateItem(
            hargaKemasan: 100000,
            jumlahKemasan: 1,
            diskon1: 10,
            diskon2: 5,
            ppn: 0,
            isiPerKemasan: 10
        );

        $this->assertEquals(85500, $result['total_setelah_diskon']);
        $this->assertEquals(4500, $result['nilai_diskon_2']);
        $this->assertEquals(85500, $result['subtotal']);
        $this->assertEquals(8550, $result['harga_beli_satuan']);
    }

    public function test_calculate_multiple_packages(): void
    {
        $result = $this->service->calculateItem(
            hargaKemasan: 20000,
            jumlahKemasan: 5,
            diskon1: 0,
            diskon2: 0,
            ppn: 11,
            isiPerKemasan: 10
        );

        $this->assertEquals(50, $result['total_satuan_jual']);
        $this->assertEquals(111000, $result['subtotal']);
        $this->assertEquals(2220, $result['harga_beli_satuan']);
    }

    public function test_reject_negative_price(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->calculateItem(
            -10000, 1, 0, 0, 11, 10
        );
    }

    public function test_reject_invalid_discount(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->calculateItem(
            10000, 1, 101, 0, 11, 10
        );
    }

    public function test_reject_zero_package_quantity(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->calculateItem(
            10000, 0, 0, 0, 11, 10
        );
    }

    public function test_calculate_total_receipt(): void
    {
        $total = $this->service->calculateTotal([
            ['subtotal' => 100000],
            ['subtotal' => 250000],
            ['subtotal' => 50000],
        ]);

        $this->assertEquals(400000, $total);
    }
}
