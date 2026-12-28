<?php

namespace App\Services\Harga;

use App\Models\Barang;
use InvalidArgumentException;

class PriceCalculatorService
{
    public const DEFAULT_MARGIN_STEP = 5;

    /**
     * Hitung harga beli per satuan jual secara berjenjang (bruto -> diskon I -> diskon II -> PPN -> dibagi total satuan).
     *
     * @return array{
     *     unit_price: float,
     *     qty: int,
     *     pack_size: int,
     *     disc1: float,
     *     disc2: float,
     *     ppn: float,
     *     bruto: float,
     *     disc1_val: float,
     *     after_disc1: float,
     *     disc2_val: float,
     *     total_disc_val: float,
     *     after_disc: float,
     *     ppn_val: float,
     *     after_ppn: float,
     *     total_units: int,
     *     buy_per_unit: int
     * }
     */
    public function calculatePurchasePrice(
        float $unitPrice,
        int $qty,
        int $packSize,
        float $disc1 = 0.0,
        float $disc2 = 0.0,
        float $ppn = 0.0,
    ): array {
        if ($unitPrice < 0) {
            throw new InvalidArgumentException('Harga beli per kemasan tidak boleh negatif.');
        }

        if ($qty < 1) {
            throw new InvalidArgumentException('Jumlah kemasan (qty) minimal 1.');
        }

        if ($packSize < 1) {
            throw new InvalidArgumentException('Isi per kemasan minimal 1.');
        }

        if ($disc1 < 0 || $disc1 > 100) {
            throw new InvalidArgumentException('Diskon I harus berada di antara 0% sampai 100%.');
        }

        if ($disc2 < 0 || $disc2 > 100) {
            throw new InvalidArgumentException('Diskon II harus berada di antara 0% sampai 100%.');
        }

        if ($ppn < 0 || $ppn > 100) {
            throw new InvalidArgumentException('PPN harus berada di antara 0% sampai 100%.');
        }

        $bruto = $unitPrice * $qty;
        $disc1Val = $bruto * ($disc1 / 100);
        $afterDisc1 = $bruto - $disc1Val;
        $disc2Val = $afterDisc1 * ($disc2 / 100);
        $afterDisc = $afterDisc1 - $disc2Val;
        $ppnVal = $afterDisc * ($ppn / 100);
        $afterPpn = $afterDisc + $ppnVal;
        $totalUnits = $qty * $packSize;
        $buyPerUnit = (int) round($afterPpn / $totalUnits);

        return [
            'unit_price' => $unitPrice,
            'qty' => $qty,
            'pack_size' => $packSize,
            'disc1' => $disc1,
            'disc2' => $disc2,
            'ppn' => $ppn,
            'bruto' => $bruto,
            'disc1_val' => $disc1Val,
            'after_disc1' => $afterDisc1,
            'disc2_val' => $disc2Val,
            'total_disc_val' => $disc1Val + $disc2Val,
            'after_disc' => $afterDisc,
            'ppn_val' => $ppnVal,
            'after_ppn' => $afterPpn,
            'total_units' => $totalUnits,
            'buy_per_unit' => $buyPerUnit,
        ];
    }

    /**
     * Hasilkan daftar pilihan harga jual per kelipatan margin berdasarkan rentang margin kategori.
     *
     * @return list<array{
     *     margin_percent: float,
     *     sell_price: int,
     *     profit_per_unit: int
     * }>
     */
    public function generateMarginOptions(
        float $buyPerUnit,
        float $minMargin,
        float $maxMargin,
        int $step = self::DEFAULT_MARGIN_STEP,
    ): array {
        if ($buyPerUnit < 0) {
            throw new InvalidArgumentException('Harga beli per satuan tidak boleh negatif.');
        }

        if ($minMargin < 0) {
            throw new InvalidArgumentException('Margin minimum tidak boleh negatif.');
        }

        if ($maxMargin < $minMargin) {
            throw new InvalidArgumentException('Margin maksimum tidak boleh lebih kecil dari margin minimum.');
        }

        if ($step <= 0) {
            throw new InvalidArgumentException('Kelipatan margin harus lebih besar dari 0.');
        }

        $margins = [];
        for ($margin = $minMargin; $margin <= $maxMargin; $margin += $step) {
            $margins[] = round($margin, 2);
        }

        $roundedMax = round($maxMargin, 2);
        if (! in_array($roundedMax, $margins, true)) {
            $margins[] = $roundedMax;
        }

        $roundedBuy = (int) round($buyPerUnit);
        $options = [];

        foreach ($margins as $margin) {
            $sellPrice = (int) round($buyPerUnit * (1 + ($margin / 100)));
            $options[] = [
                'margin_percent' => $margin,
                'sell_price' => $sellPrice,
                'profit_per_unit' => $sellPrice - $roundedBuy,
            ];
        }

        return $options;
    }

    /**
     * Hitung harga jual untuk margin kustom beserta evaluasi peringatan di luar rentang kategori.
     *
     * @return array{
     *     margin_percent: float,
     *     sell_price: int,
     *     profit_per_unit: int,
     *     min_margin: float,
     *     max_margin: float,
     *     is_out_of_range: bool,
     *     range_status: 'below_min'|'above_max'|'within_range',
     *     warning_message: ?string
     * }
     */
    public function calculateCustomMargin(
        float $buyPerUnit,
        float $customMargin,
        float $minMargin,
        float $maxMargin,
    ): array {
        if ($buyPerUnit < 0) {
            throw new InvalidArgumentException('Harga beli per satuan tidak boleh negatif.');
        }

        if ($customMargin < 0) {
            throw new InvalidArgumentException('Margin kustom tidak boleh negatif.');
        }

        if ($minMargin < 0) {
            throw new InvalidArgumentException('Margin minimum tidak boleh negatif.');
        }

        if ($maxMargin < $minMargin) {
            throw new InvalidArgumentException('Margin maksimum tidak boleh lebih kecil dari margin minimum.');
        }

        $roundedBuy = (int) round($buyPerUnit);
        $sellPrice = (int) round($buyPerUnit * (1 + ($customMargin / 100)));
        $profitPerUnit = $sellPrice - $roundedBuy;

        $rangeStatus = 'within_range';
        if ($customMargin < $minMargin) {
            $rangeStatus = 'below_min';
        } elseif ($customMargin > $maxMargin) {
            $rangeStatus = 'above_max';
        }

        $isOutOfRange = $rangeStatus !== 'within_range';
        $warningMessage = null;

        if ($isOutOfRange) {
            $marginText = $this->formatPercent($customMargin);
            $minText = $this->formatPercent($minMargin);
            $maxText = $this->formatPercent($maxMargin);
            $warningMessage = "Margin {$marginText}% di luar rentang kategori ({$minText}%–{$maxText}%). Anda tetap dapat menyimpan.";
        }

        return [
            'margin_percent' => round($customMargin, 2),
            'sell_price' => $sellPrice,
            'profit_per_unit' => $profitPerUnit,
            'min_margin' => round($minMargin, 2),
            'max_margin' => round($maxMargin, 2),
            'is_out_of_range' => $isOutOfRange,
            'range_status' => $rangeStatus,
            'warning_message' => $warningMessage,
        ];
    }

    /**
     * Hitung estimasi komisi dan persentase laba untuk barang konsinyasi (input harga manual).
     *
     * @return array{
     *     buy_price: int,
     *     sell_price: int,
     *     commission: int,
     *     commission_percent: float,
     *     is_loss: bool
     * }
     */
    public function calculateConsignmentCommission(float $buyPrice, float $sellPrice): array
    {
        if ($buyPrice < 0) {
            throw new InvalidArgumentException('Harga beli/setor konsinyasi tidak boleh negatif.');
        }

        if ($sellPrice < 0) {
            throw new InvalidArgumentException('Harga jual konsinyasi tidak boleh negatif.');
        }

        $roundedBuy = (int) round($buyPrice);
        $roundedSell = (int) round($sellPrice);
        $commission = $roundedSell - $roundedBuy;
        $commissionPercent = $roundedBuy > 0
            ? round(($commission / $roundedBuy) * 100, 1)
            : 0.0;

        return [
            'buy_price' => $roundedBuy,
            'sell_price' => $roundedSell,
            'commission' => $commission,
            'commission_percent' => $commissionPercent,
            'is_loss' => $roundedSell < $roundedBuy,
        ];
    }

    /**
     * Susun ringkasan lengkap kalkulasi harga untuk sebuah barang berdasarkan input kalkulator.
     *
     * @param  array{
     *     harga_beli?: float|int|string,
     *     harga_jual?: float|int|string,
     *     unit_price?: float|int|string,
     *     qty?: int|string,
     *     pack_size?: int|string,
     *     disc1?: float|int|string,
     *     disc2?: float|int|string,
     *     ppn?: float|int|string,
     *     custom_margin?: float|int|string|null
     * }  $input
     * @return array{
     *     is_consignment: bool,
     *     formula_disabled: bool,
     *     consignment: ?array{
     *         buy_price: int,
     *         sell_price: int,
     *         commission: int,
     *         commission_percent: float,
     *         is_loss: bool
     *     },
     *     purchase: ?array{
     *         unit_price: float,
     *         qty: int,
     *         pack_size: int,
     *         disc1: float,
     *         disc2: float,
     *         ppn: float,
     *         bruto: float,
     *         disc1_val: float,
     *         after_disc1: float,
     *         disc2_val: float,
     *         total_disc_val: float,
     *         after_disc: float,
     *         ppn_val: float,
     *         after_ppn: float,
     *         total_units: int,
     *         buy_per_unit: int
     *     },
     *     margin_options: list<array{
     *         margin_percent: float,
     *         sell_price: int,
     *         profit_per_unit: int
     *     }>,
     *     custom_margin: ?array{
     *         margin_percent: float,
     *         sell_price: int,
     *         profit_per_unit: int,
     *         min_margin: float,
     *         max_margin: float,
     *         is_out_of_range: bool,
     *         range_status: 'below_min'|'above_max'|'within_range',
     *         warning_message: ?string
     *     }
     * }
     */
    public function buildCalculationSummary(Barang $barang, array $input): array
    {
        $barang->loadMissing('kategori');

        // Khusus barang jenis KONSINYASI: matikan rumus diskon/PPN/margin, gunakan input manual.
        if ($barang->jenis_barang === 'Konsinyasi') {
            $buyPrice = (float) ($input['harga_beli'] ?? $barang->harga_beli);
            $sellPrice = (float) ($input['harga_jual'] ?? $barang->harga_jual);

            return [
                'is_consignment' => true,
                'formula_disabled' => true,
                'consignment' => $this->calculateConsignmentCommission($buyPrice, $sellPrice),
                'purchase' => null,
                'margin_options' => [],
                'custom_margin' => null,
            ];
        }

        $minMargin = (float) ($barang->kategori?->margin_min ?? 10.0);
        $maxMargin = (float) ($barang->kategori?->margin_max ?? 30.0);

        $unitPrice = (float) ($input['unit_price'] ?? ((float) $barang->harga_beli * max(1, (int) $barang->isi_per_kemasan)));
        $qty = (int) ($input['qty'] ?? 1);
        $packSize = (int) ($input['pack_size'] ?? max(1, (int) $barang->isi_per_kemasan));
        $disc1 = (float) ($input['disc1'] ?? 0.0);
        $disc2 = (float) ($input['disc2'] ?? 0.0);
        $ppn = (float) ($input['ppn'] ?? 0.0);

        $purchase = $this->calculatePurchasePrice(
            unitPrice: $unitPrice,
            qty: $qty,
            packSize: $packSize,
            disc1: $disc1,
            disc2: $disc2,
            ppn: $ppn,
        );

        $defaultCustomMargin = (float) $barang->harga_beli > 0
            ? max(0.0, round((((float) $barang->harga_jual - (float) $barang->harga_beli) / (float) $barang->harga_beli) * 100))
            : $minMargin;

        $customMarginValue = isset($input['custom_margin']) && $input['custom_margin'] !== ''
            ? (float) $input['custom_margin']
            : $defaultCustomMargin;

        return [
            'is_consignment' => false,
            'formula_disabled' => false,
            'consignment' => null,
            'purchase' => $purchase,
            'margin_options' => $this->generateMarginOptions(
                buyPerUnit: $purchase['buy_per_unit'],
                minMargin: $minMargin,
                maxMargin: $maxMargin,
            ),
            'custom_margin' => $this->calculateCustomMargin(
                buyPerUnit: $purchase['buy_per_unit'],
                customMargin: $customMarginValue,
                minMargin: $minMargin,
                maxMargin: $maxMargin,
            ),
        ];
    }

    /**
     * Format angka persentase agar tampil ringkas tanpa nol desimal yang tidak perlu.
     */
    protected function formatPercent(float $value): string
    {
        $formatted = number_format($value, 2, '.', '');

        return rtrim(rtrim($formatted, '0'), '.');
    }
}
