<?php

namespace App\Services\Barang;

use App\Models\Barang;
use App\Models\BatchBarang;
use App\Models\RiwayatHarga;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class BarangDetailService
{
    /** @var list<string> */
    public const ALLOWED_TABS = [
        'ringkasan',
        'harga',
        'edit',
    ];

    /** @var list<string> */
    private const BULAN_SINGKAT = [
        'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
    ];

    /**
     * Muat seluruh relasi detail obat, stok per batch (FEFO), dan riwayat harga (APM-318).
     */
    public function loadDetailRelations(Barang $barang): Barang
    {
        return $barang->load([
            'kategori',
            'supplier',
            'satuanBeli',
            'satuanJual',
            'batchBarang' => fn ($query) => $query
                ->orderBy('tanggal_kadaluarsa')
                ->orderBy('id_batch_barang'),
            'riwayatHarga' => fn ($query) => $query
                ->with('user')
                ->latest('tanggal_perubahan')
                ->latest('id_riwayat_harga'),
            'detailPenerimaan' => fn ($query) => $query
                ->latest('id_detail_penerimaan')
                ->limit(1),
        ]);
    }

    /**
     * Tentukan tab aktif halaman detail obat dengan pemeriksaan izin peran.
     */
    public function resolveActiveTab(string $requestedTab, ?User $viewer = null): string
    {
        $tab = in_array($requestedTab, self::ALLOWED_TABS, true) ? $requestedTab : 'ringkasan';

        if ($tab === 'harga' && ! ($viewer?->hasPermission('barang:price') ?? false)) {
            return 'ringkasan';
        }

        if ($tab === 'edit' && ! ($viewer?->hasPermission('barang:crud') ?? false)) {
            return 'ringkasan';
        }

        return $tab;
    }

    /**
     * Saring parameter prefill kalkulator harga dari query string.
     *
     * @param  array<string, mixed>  $queryParams
     * @return array<string, mixed>
     */
    public function extractCalculatorPrefill(array $queryParams): array
    {
        $keys = [
            'unit_price',
            'qty',
            'pack_size',
            'disc1',
            'disc2',
            'ppn',
            'custom_margin',
            'referensi',
        ];

        $prefill = [];
        foreach ($keys as $key) {
            $val = $queryParams[$key] ?? null;
            if ($val !== null && $val !== '') {
                $prefill[$key] = $val;
            }
        }

        return $prefill;
    }

    /**
     * Susun paket data lengkap untuk halaman detail obat (data obat, stok batch, riwayat harga).
     *
     * @param  array<string, mixed>  $queryParams
     * @return array{
     *     barang: Barang,
     *     activeDetailTab: string,
     *     prefill: array<string, mixed>,
     *     nearEdThreshold: Carbon,
     *     canCrudBarang: bool,
     *     canEditPrice: bool,
     *     drugSummary: array{
     *         valid_stock: int,
     *         expired_stock: int,
     *         near_ed_stock: int,
     *         total_batches: int,
     *         sellable_batches: int,
     *         availability: array{label: string, variant: string},
     *         satuan_jual: string,
     *         satuan_beli: string,
     *         kemasan_label: string,
     *         supplier_nama: string,
     *         kategori_label: string,
     *         is_konsinyasi: bool,
     *         foto_url: ?string,
     *         placeholder_icon: string,
     *         jenis_variant: string,
     *         golongan_variant: string,
     *         harga_beli_rp: string,
     *         harga_jual_rp: string
     *     },
     *     batchRows: Collection<int, array{
     *         id_batch_barang: ?int,
     *         nomor_batch: string,
     *         ed_label: string,
     *         ed_full_date: string,
     *         stok: int,
     *         stok_label: string,
     *         status_label: string,
     *         status_variant: string,
     *         is_fefo_next: bool
     *     }>,
     *     priceHistorySummary: array{
     *         total_records: int,
     *         latest_buy_record: ?RiwayatHarga,
     *         latest_sell_record: ?RiwayatHarga
     *     }
     * }
     */
    public function buildDetailPayload(
        Barang $barang,
        ?User $viewer = null,
        string $requestedTab = 'ringkasan',
        array $queryParams = [],
        ?Carbon $referenceDate = null,
        bool $loadFromDatabase = true,
    ): array {
        if ($loadFromDatabase) {
            $this->loadDetailRelations($barang);
        }

        $now = ($referenceDate ?? Carbon::now('Asia/Jakarta'))->copy();
        $nearEdThreshold = $now->copy()->addDays(90)->endOfDay();

        $canCrudBarang = $viewer?->hasPermission('barang:crud') ?? false;
        $canEditPrice = $viewer?->hasPermission('barang:price') ?? false;
        $activeDetailTab = $this->resolveActiveTab($requestedTab, $viewer);

        $satuanJual = (string) ($barang->satuanJual?->nama_satuan ?? 'Satuan');
        $satuanBeli = (string) ($barang->satuanBeli?->nama_satuan ?? 'Kemasan');
        $isKonsinyasi = $barang->jenis_barang === 'Konsinyasi';

        $batches = $barang->relationLoaded('batchBarang')
            ? $barang->batchBarang
            : collect();

        $batchRows = $this->formatBatchRows($batches, $satuanJual, $nearEdThreshold, $now);

        $riwayatRecords = $barang->relationLoaded('riwayatHarga')
            ? $barang->riwayatHarga
            : collect();

        $kategoriLabel = (string) ($barang->kategori?->nama_kategori ?? '-');
        if ($isKonsinyasi && $kategoriLabel !== '-') {
            $kategoriLabel .= ' (Input Manual)';
        } elseif ($barang->kategori !== null) {
            $kategoriLabel .= ' ('.$barang->kategori->formattedMarginMin().'–'.$barang->kategori->formattedMarginMax().')';
        }

        $jenisVariant = match ($barang->jenis_barang) {
            'Konsinyasi' => 'info',
            'Prekursor' => 'warning',
            default => 'secondary',
        };

        $golonganVariant = match ($barang->golongan_obat) {
            'Keras' => 'danger',
            'Bebas Terbatas' => 'info',
            default => 'muted',
        };

        return [
            'barang' => $barang,
            'activeDetailTab' => $activeDetailTab,
            'prefill' => $this->extractCalculatorPrefill($queryParams),
            'nearEdThreshold' => $nearEdThreshold,
            'canCrudBarang' => $canCrudBarang,
            'canEditPrice' => $canEditPrice,
            'drugSummary' => [
                'valid_stock' => $barang->activeStock(),
                'expired_stock' => $barang->expiredStock(),
                'near_ed_stock' => $barang->nearEdStock(),
                'total_batches' => $batchRows->count(),
                'sellable_batches' => $batchRows->whereIn('status_label', ['Layak Jual', 'Near-ED'])->count(),
                'availability' => $barang->availabilityMeta(),
                'satuan_jual' => $satuanJual,
                'satuan_beli' => $satuanBeli,
                'kemasan_label' => "{$barang->bentuk_sediaan} (1 {$satuanBeli} = {$barang->isi_per_kemasan} {$satuanJual})",
                'supplier_nama' => (string) ($barang->supplier?->nama_supplier ?? '-'),
                'kategori_label' => $kategoriLabel,
                'is_konsinyasi' => $isKonsinyasi,
                'foto_url' => $barang->resolvedFotoUrl(),
                'placeholder_icon' => $barang->placeholderIconName(),
                'jenis_variant' => $jenisVariant,
                'golongan_variant' => $golonganVariant,
                'harga_beli_rp' => $this->formatRupiah((float) $barang->harga_beli),
                'harga_jual_rp' => $this->formatRupiah((float) $barang->harga_jual),
            ],
            'batchRows' => $batchRows,
            'priceHistorySummary' => [
                'total_records' => $riwayatRecords->count(),
                'latest_buy_record' => $riwayatRecords->firstWhere('jenis_harga', 'Harga Beli'),
                'latest_sell_record' => $riwayatRecords->firstWhere('jenis_harga', 'Harga Jual'),
            ],
        ];
    }

    /**
     * Format daftar batch obat beserta klasifikasi status kedaluwarsa & penanda prioritas FEFO.
     *
     * @param  Collection<int, BatchBarang>  $batches
     * @return Collection<int, array{
     *     id_batch_barang: ?int,
     *     nomor_batch: string,
     *     ed_label: string,
     *     ed_full_date: string,
     *     stok: int,
     *     stok_label: string,
     *     status_label: string,
     *     status_variant: string,
     *     is_fefo_next: bool
     * }>
     */
    public function formatBatchRows(
        Collection $batches,
        string $satuanJual,
        Carbon $nearEdThreshold,
        ?Carbon $referenceDate = null,
    ): Collection {
        $now = ($referenceDate ?? Carbon::now('Asia/Jakarta'))->copy();
        $sorted = $batches->sortBy([
            fn (BatchBarang $a, BatchBarang $b): int => ($a->tanggal_kadaluarsa?->timestamp ?? PHP_INT_MAX)
                <=> ($b->tanggal_kadaluarsa?->timestamp ?? PHP_INT_MAX),
            fn (BatchBarang $a, BatchBarang $b): int => ((int) $a->id_batch_barang) <=> ((int) $b->id_batch_barang),
        ])->values();

        $fefoAssigned = false;

        return $sorted->map(function (BatchBarang $batch) use ($satuanJual, $nearEdThreshold, $now, &$fefoAssigned): array {
            $edDate = $batch->tanggal_kadaluarsa;
            $edLabel = $edDate !== null
                ? self::BULAN_SINGKAT[$edDate->month - 1].' '.$edDate->year
                : '-';
            $edFullDate = $edDate !== null ? $edDate->format('Y-m-d') : '-';

            $isExpiredByDate = $edDate !== null
                && $edDate->copy()->endOfMonth()->lt($now->copy()->startOfDay());
            $isQuarantined = (bool) $batch->status_karantina;
            $isNearEd = ! $isExpiredByDate
                && ! $isQuarantined
                && $batch->stok > 0
                && $edDate !== null
                && $edDate->copy()->endOfMonth()->lte($nearEdThreshold);

            if ($isQuarantined) {
                $statusLabel = 'Karantina';
                $statusVariant = 'danger';
            } elseif ($isExpiredByDate) {
                $statusLabel = 'Kedaluwarsa';
                $statusVariant = 'danger';
            } elseif ($batch->stok <= 0) {
                $statusLabel = 'Habis';
                $statusVariant = 'muted';
            } elseif ($isNearEd) {
                $statusLabel = 'Near-ED';
                $statusVariant = 'warning';
            } else {
                $statusLabel = 'Layak Jual';
                $statusVariant = 'success';
            }

            $isSellable = ! $isQuarantined && ! $isExpiredByDate && $batch->stok > 0;
            $isFefoNext = false;
            if ($isSellable && ! $fefoAssigned) {
                $isFefoNext = true;
                $fefoAssigned = true;
            }

            return [
                'id_batch_barang' => $batch->id_batch_barang !== null ? (int) $batch->id_batch_barang : null,
                'nomor_batch' => (string) $batch->nomor_batch,
                'ed_label' => $edLabel,
                'ed_full_date' => $edFullDate,
                'stok' => (int) $batch->stok,
                'stok_label' => ((int) $batch->stok).' '.$satuanJual,
                'status_label' => $statusLabel,
                'status_variant' => $statusVariant,
                'is_fefo_next' => $isFefoNext,
            ];
        });
    }

    /**
     * Format nominal angka menjadi Rupiah tanpa desimal (NFR-07).
     */
    public function formatRupiah(float|int $amount): string
    {
        $rounded = (int) round($amount);

        return ($rounded < 0 ? '-Rp ' : 'Rp ').number_format(abs($rounded), 0, ',', '.');
    }
}
