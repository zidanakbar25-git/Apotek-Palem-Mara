<?php

namespace Tests\Unit\Harga;

use App\Services\Harga\PriceCalculatorService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class PriceCalculatorServiceTest extends TestCase
{
    private PriceCalculatorService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new PriceCalculatorService;
    }

    public function test_calculates_purchase_price_matching_rancangan_v3_case(): void
    {
        $result = $this->service->calculatePurchasePrice(
            unitPrice: 36000,
            qty: 1,
            packSize: 3,
            disc1: 5,
            disc2: 0,
            ppn: 11,
        );

        $this->assertSame(36000.0, $result['bruto']);
        $this->assertSame(1800.0, $result['disc1_val']);
        $this->assertSame(34200.0, $result['after_disc1']);
        $this->assertSame(0.0, $result['disc2_val']);
        $this->assertSame(34200.0, $result['after_disc']);
        $this->assertSame(3762.0, $result['ppn_val']);
        $this->assertSame(37962.0, $result['after_ppn']);
        $this->assertSame(3, $result['total_units']);
        $this->assertSame(12654, $result['buy_per_unit']);
    }

    public function test_calculates_tiered_discount_one_and_two_with_ppn_and_multiple_packs(): void
    {
        $result = $this->service->calculatePurchasePrice(
            unitPrice: 100000,
            qty: 2,
            packSize: 10,
            disc1: 10,
            disc2: 5,
            ppn: 11,
        );

        // Bruto = 200.000
        // Disc1 (10%) = 20.000 -> afterDisc1 = 180.000
        // Disc2 (5% dari 180.000) = 9.000 -> afterDisc = 171.000
        // PPN (11% dari 171.000) = 18.810 -> afterPpn = 189.810
        // Total units = 2 * 10 = 20 -> buy_per_unit = round(189810 / 20) = 9491
        $this->assertSame(200000.0, $result['bruto']);
        $this->assertSame(20000.0, $result['disc1_val']);
        $this->assertSame(9000.0, $result['disc2_val']);
        $this->assertSame(29000.0, $result['total_disc_val']);
        $this->assertSame(171000.0, $result['after_disc']);
        $this->assertSame(18810.0, $result['ppn_val']);
        $this->assertSame(189810.0, $result['after_ppn']);
        $this->assertSame(20, $result['total_units']);
        $this->assertSame(9491, $result['buy_per_unit']);
    }

    public function test_rejects_invalid_purchase_price_inputs(): void
    {
        $invalidCases = [
            ['unitPrice' => -1, 'qty' => 1, 'packSize' => 10, 'disc1' => 0, 'disc2' => 0, 'ppn' => 0],
            ['unitPrice' => 10000, 'qty' => 0, 'packSize' => 10, 'disc1' => 0, 'disc2' => 0, 'ppn' => 0],
            ['unitPrice' => 10000, 'qty' => 1, 'packSize' => 0, 'disc1' => 0, 'disc2' => 0, 'ppn' => 0],
            ['unitPrice' => 10000, 'qty' => 1, 'packSize' => 10, 'disc1' => 105, 'disc2' => 0, 'ppn' => 0],
            ['unitPrice' => 10000, 'qty' => 1, 'packSize' => 10, 'disc1' => 0, 'disc2' => -5, 'ppn' => 0],
            ['unitPrice' => 10000, 'qty' => 1, 'packSize' => 10, 'disc1' => 0, 'disc2' => 0, 'ppn' => 120],
        ];

        foreach ($invalidCases as $case) {
            try {
                $this->service->calculatePurchasePrice(
                    unitPrice: $case['unitPrice'],
                    qty: $case['qty'],
                    packSize: $case['packSize'],
                    disc1: $case['disc1'],
                    disc2: $case['disc2'],
                    ppn: $case['ppn'],
                );
                $this->fail('Seharusnya melempar InvalidArgumentException untuk input tidak valid.');
            } catch (InvalidArgumentException $exception) {
                $this->assertNotEmpty($exception->getMessage());
            }
        }
    }

    public function test_generates_margin_options_in_five_percent_steps_and_includes_max_margin(): void
    {
        $options = $this->service->generateMarginOptions(
            buyPerUnit: 10000,
            minMargin: 15,
            maxMargin: 30,
        );

        $this->assertCount(4, $options);
        $this->assertSame([15.0, 20.0, 25.0, 30.0], array_column($options, 'margin_percent'));
        $this->assertSame(11500, $options[0]['sell_price']);
        $this->assertSame(1500, $options[0]['profit_per_unit']);
        $this->assertSame(13000, $options[3]['sell_price']);
        $this->assertSame(3000, $options[3]['profit_per_unit']);

        $nonMultipleOptions = $this->service->generateMarginOptions(
            buyPerUnit: 10000,
            minMargin: 10,
            maxMargin: 23,
        );

        $this->assertSame([10.0, 15.0, 20.0, 23.0], array_column($nonMultipleOptions, 'margin_percent'));
        $this->assertSame(12300, $nonMultipleOptions[3]['sell_price']);
        $this->assertSame(2300, $nonMultipleOptions[3]['profit_per_unit']);
    }

    public function test_evaluates_custom_margin_within_and_outside_category_range(): void
    {
        $within = $this->service->calculateCustomMargin(10000, 20, 15, 30);
        $this->assertFalse($within['is_out_of_range']);
        $this->assertSame('within_range', $within['range_status']);
        $this->assertNull($within['warning_message']);
        $this->assertSame(12000, $within['sell_price']);
        $this->assertSame(2000, $within['profit_per_unit']);

        $below = $this->service->calculateCustomMargin(10000, 10, 15, 30);
        $this->assertTrue($below['is_out_of_range']);
        $this->assertSame('below_min', $below['range_status']);
        $this->assertStringContainsString('Margin 10% di luar rentang kategori (15%–30%)', (string) $below['warning_message']);

        $above = $this->service->calculateCustomMargin(10000, 40, 15, 30);
        $this->assertTrue($above['is_out_of_range']);
        $this->assertSame('above_max', $above['range_status']);
        $this->assertSame(14000, $above['sell_price']);
        $this->assertSame(4000, $above['profit_per_unit']);
        $this->assertStringContainsString('Margin 40% di luar rentang kategori (15%–30%)', (string) $above['warning_message']);
    }

    public function test_calculates_consignment_commission_and_loss_flag(): void
    {
        $profit = $this->service->calculateConsignmentCommission(55000, 75000);
        $this->assertSame(20000, $profit['commission']);
        $this->assertSame(36.4, $profit['commission_percent']);
        $this->assertFalse($profit['is_loss']);

        $loss = $this->service->calculateConsignmentCommission(60000, 50000);
        $this->assertSame(-10000, $loss['commission']);
        $this->assertTrue($loss['is_loss']);
    }

    public function test_rejects_invalid_margin_and_consignment_inputs(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->generateMarginOptions(10000, 30, 15);
    }
}
