<?php

namespace App\Services\Harga;

use App\Models\Barang;
use App\Models\RiwayatHarga;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class UpdateHargaBarangService
{
    public function __construct(
        public PriceCalculatorService $calculator,
        public PriceChangeLoggerService $logger,
    ) {}

    /**
     * Simpan perubahan harga beli dan harga jual terpilih ke data barang sekaligus mencatat riwayatnya.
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
     *     margin?: float|int|string,
     *     margin_mode?: string,
     *     referensi?: ?string
     * }  $payload
     * @return array{
     *     barang: Barang,
     *     changed: bool,
     *     harga_beli_changed: bool,
     *     harga_jual_changed: bool,
     *     old_harga_beli: float,
     *     new_harga_beli: float,
     *     old_harga_jual: float,
     *     new_harga_jual: float,
     *     warning_message: ?string,
     *     logs: array{harga_beli: ?RiwayatHarga, harga_jual: ?RiwayatHarga}
     * }
     */
    public function execute(Barang $barang, User $user, array $payload): array
    {
        $barang->loadMissing('kategori');

        $isConsignment = $barang->jenis_barang === 'Konsinyasi';
        $referensi = trim((string) ($payload['referensi'] ?? ''));
        if ($referensi === '') {
            $referensi = 'UPDATE-CARD';
        }

        $warningMessage = null;

        if ($isConsignment) {
            if (! array_key_exists('harga_beli', $payload) || ! array_key_exists('harga_jual', $payload)) {
                throw new InvalidArgumentException('Harga beli dan harga jual wajib diisi untuk barang konsinyasi.');
            }

            $newBuyPrice = (float) round((float) $payload['harga_beli']);
            $newSellPrice = (float) round((float) $payload['harga_jual']);

            if ($newBuyPrice < 0) {
                throw new InvalidArgumentException('Harga beli tidak boleh negatif.');
            }

            if ($newSellPrice <= 0) {
                throw new InvalidArgumentException('Harga jual harus lebih besar dari 0.');
            }

            $sourceNote = 'Input Manual Konsinyasi';
        } else {
            if (! array_key_exists('unit_price', $payload) || ! array_key_exists('margin', $payload)) {
                throw new InvalidArgumentException('Harga per kemasan dan margin wajib diisi untuk perhitungan harga.');
            }

            $purchase = $this->calculator->calculatePurchasePrice(
                unitPrice: (float) $payload['unit_price'],
                qty: (int) ($payload['qty'] ?? 1),
                packSize: (int) ($payload['pack_size'] ?? max(1, (int) $barang->isi_per_kemasan)),
                disc1: (float) ($payload['disc1'] ?? 0.0),
                disc2: (float) ($payload['disc2'] ?? 0.0),
                ppn: (float) ($payload['ppn'] ?? 0.0),
            );

            $minMargin = (float) ($barang->kategori?->margin_min ?? 10.0);
            $maxMargin = (float) ($barang->kategori?->margin_max ?? 30.0);
            $marginValue = (float) $payload['margin'];

            $marginCalc = $this->calculator->calculateCustomMargin(
                buyPerUnit: $purchase['buy_per_unit'],
                customMargin: $marginValue,
                minMargin: $minMargin,
                maxMargin: $maxMargin,
            );

            $newBuyPrice = (float) $purchase['buy_per_unit'];
            $newSellPrice = (float) $marginCalc['sell_price'];
            $warningMessage = $marginCalc['warning_message'];

            if ($newSellPrice <= 0) {
                throw new InvalidArgumentException('Harga jual hasil perhitungan harus lebih besar dari 0.');
            }

            $marginMode = ($payload['margin_mode'] ?? 'preset') === 'custom'
                ? 'Kalkulator Margin Kustom'
                : 'Kalkulator Margin';
            $marginLabel = rtrim(rtrim(number_format($marginValue, 2, '.', ''), '0'), '.');
            $sourceNote = "{$marginMode} {$marginLabel}%";
        }

        return DB::transaction(function () use (
            $barang,
            $user,
            $newBuyPrice,
            $newSellPrice,
            $referensi,
            $sourceNote,
            $warningMessage
        ): array {
            $oldBuyPrice = round((float) $barang->harga_beli, 2);
            $oldSellPrice = round((float) $barang->harga_jual, 2);

            $buyChanged = $oldBuyPrice !== round($newBuyPrice, 2);
            $sellChanged = $oldSellPrice !== round($newSellPrice, 2);
            $changed = $buyChanged || $sellChanged;

            if ($changed) {
                $barang->harga_beli = $newBuyPrice;
                $barang->harga_jual = $newSellPrice;
                $barang->save();
            }

            $logs = $this->logger->recordPriceChanges(
                barang: $barang,
                user: $user,
                oldBuyPrice: $oldBuyPrice,
                newBuyPrice: $newBuyPrice,
                oldSellPrice: $oldSellPrice,
                newSellPrice: $newSellPrice,
                referensi: $referensi,
                sumberKeterangan: $sourceNote,
            );

            return [
                'barang' => $barang->fresh(['kategori', 'satuanBeli', 'satuanJual']),
                'changed' => $changed,
                'harga_beli_changed' => $buyChanged,
                'harga_jual_changed' => $sellChanged,
                'old_harga_beli' => $oldBuyPrice,
                'new_harga_beli' => $newBuyPrice,
                'old_harga_jual' => $oldSellPrice,
                'new_harga_jual' => $newSellPrice,
                'warning_message' => $warningMessage,
                'logs' => $logs,
            ];
        });
    }
}
