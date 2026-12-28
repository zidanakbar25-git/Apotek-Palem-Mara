<?php

namespace App\View\Components\Harga;

use App\Models\Barang;
use App\Services\Harga\PriceCalculatorService;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Kalkulator extends Component
{
    public bool $isConsignment;

    public string $satuanBeli;

    public string $satuanJual;

    public string $kategoriNama;

    public float $minMargin;

    public float $maxMargin;

    public string $referensi;

    /** @var array<string, mixed> */
    public array $initialPurchase;

    /** @var list<array{margin_percent: float, sell_price: int, profit_per_unit: int}> */
    public array $marginOptions;

    /** @var array<string, mixed> */
    public array $initialCustomMargin;

    /** @var array{buy_price: int, sell_price: int, commission: int, commission_percent: float, is_loss: bool} */
    public array $initialConsignment;

    /**
     * @param  array<string, mixed>  $prefill
     */
    public function __construct(
        public Barang $barang,
        array $prefill = [],
        ?PriceCalculatorService $calculator = null,
    ) {
        $calculator ??= app(PriceCalculatorService::class);

        $this->barang->loadMissing(['kategori', 'satuanBeli', 'satuanJual']);

        $this->isConsignment = $this->barang->jenis_barang === 'Konsinyasi';
        $this->satuanBeli = (string) ($this->barang->satuanBeli?->nama_satuan ?? 'Kemasan');
        $this->satuanJual = (string) ($this->barang->satuanJual?->nama_satuan ?? 'Satuan');
        $this->kategoriNama = (string) ($this->barang->kategori?->nama_kategori ?? 'Umum');
        $this->minMargin = (float) ($this->barang->kategori?->margin_min ?? 10.0);
        $this->maxMargin = (float) ($this->barang->kategori?->margin_max ?? 30.0);

        $this->referensi = (string) old('referensi', $prefill['referensi'] ?? 'UPDATE-CARD');

        if ($this->isConsignment) {
            $manualBuy = max(0.0, (float) old('harga_beli', $prefill['harga_beli'] ?? (float) $this->barang->harga_beli));
            $manualSell = max(0.0, (float) old('harga_jual', $prefill['harga_jual'] ?? (float) $this->barang->harga_jual));

            $this->initialConsignment = $calculator->calculateConsignmentCommission($manualBuy, $manualSell);
            $this->initialPurchase = [];
            $this->marginOptions = [];
            $this->initialCustomMargin = [];
        } else {
            $lastReceipt = $this->barang->detailPenerimaan()
                ->latest('id_detail_penerimaan')
                ->first();

            $defaultPackSize = max(1, (int) $this->barang->isi_per_kemasan);
            $defaultUnitPrice = $lastReceipt !== null
                ? (float) $lastReceipt->harga_kemasan
                : (float) $this->barang->harga_beli * $defaultPackSize;
            $defaultQty = $lastReceipt !== null ? max(1, (int) $lastReceipt->jumlah_kemasan) : 1;
            $defaultDisc1 = $lastReceipt !== null ? (float) $lastReceipt->diskon_1 : 0.0;
            $defaultDisc2 = $lastReceipt !== null ? (float) $lastReceipt->diskon_2 : 0.0;
            $defaultPpn = $lastReceipt !== null ? (float) $lastReceipt->ppn : 0.0;

            $oldUnitPrice = old('unit_price', $prefill['unit_price'] ?? $defaultUnitPrice);
            $oldQty = old('qty', $prefill['qty'] ?? $defaultQty);
            $oldPackSize = old('pack_size', $prefill['pack_size'] ?? $defaultPackSize);
            $oldDisc1 = old('disc1', $prefill['disc1'] ?? $defaultDisc1);
            $oldDisc2 = old('disc2', $prefill['disc2'] ?? $defaultDisc2);
            $oldPpn = old('ppn', $prefill['ppn'] ?? $defaultPpn);

            $defaultCustomMargin = (float) $this->barang->harga_beli > 0
                ? max(0.0, round((((float) $this->barang->harga_jual - (float) $this->barang->harga_beli) / (float) $this->barang->harga_beli) * 100))
                : $this->minMargin;

            $oldCustomMargin = old('margin', $prefill['custom_margin'] ?? $defaultCustomMargin);

            $summary = $calculator->buildCalculationSummary($this->barang, [
                'unit_price' => max(0.0, (float) $oldUnitPrice),
                'qty' => max(1, (int) $oldQty),
                'pack_size' => max(1, (int) $oldPackSize),
                'disc1' => min(100.0, max(0.0, (float) $oldDisc1)),
                'disc2' => min(100.0, max(0.0, (float) $oldDisc2)),
                'ppn' => min(100.0, max(0.0, (float) $oldPpn)),
                'custom_margin' => max(0.0, (float) $oldCustomMargin),
            ]);

            $this->initialPurchase = $summary['purchase'] ?? [];
            $this->marginOptions = $summary['margin_options'];
            $this->initialCustomMargin = $summary['custom_margin'] ?? [];
            $this->initialConsignment = [
                'buy_price' => 0,
                'sell_price' => 0,
                'commission' => 0,
                'commission_percent' => 0.0,
                'is_loss' => false,
            ];
        }
    }

    public function render(): View
    {
        return view('components.harga.kalkulator');
    }
}
