<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\BatchBarang;
use App\Models\DaftarBelanja;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DaftarBelanjaService
{
    public const PEMICU_STOK_HABIS = 'Stok Habis';

    public const PEMICU_STOK_MENIPIS = 'Stok Menipis';

    public const PEMICU_KEDALUWARSA = 'Kedaluwarsa';

    /** @var list<string> */
    public const ALLOWED_PEMICU_FILTERS = [
        self::PEMICU_STOK_HABIS,
        self::PEMICU_STOK_MENIPIS,
        self::PEMICU_KEDALUWARSA,
    ];

    /**
     * Hitung usulan jumlah beli awal untuk sebuah barang (satuan jual).
     *
     * Rumus dibungkus di satu method + config('apotek.daftar_belanja') karena masih TBC.
     */
    public function calculateSuggestedQty(Barang $barang, int $activeStock, int $expiredStock = 0): int
    {
        $multiplier = max(1, (int) config('apotek.daftar_belanja.target_stok_multiplier', 2));
        $includeExpiredReplacement = (bool) config('apotek.daftar_belanja.include_expired_replacement', true);
        $minQty = max(1, (int) config('apotek.daftar_belanja.min_qty', 1));

        $stokMinimum = max(0, (int) $barang->stok_minimum);
        $safeActive = max(0, $activeStock);
        $safeExpired = max(0, $expiredStock);

        $targetStock = $stokMinimum > 0 ? $stokMinimum * $multiplier : $minQty;
        $deficit = max(0, $targetStock - $safeActive);
        $expiredReplacement = $includeExpiredReplacement ? $safeExpired : 0;

        return max($minQty, $deficit + $expiredReplacement);
    }

    /**
     * Evaluasi daftar alasan pemicu barang masuk Daftar Belanja otomatis.
     *
     * @return list<array{code: string, label: string, variant: string}>
     */
    public function evaluateTriggers(Barang $barang, int $activeStock, int $expiredBatchCount): array
    {
        $triggers = [];

        if ($activeStock <= 0) {
            $triggers[] = [
                'code' => self::PEMICU_STOK_HABIS,
                'label' => self::PEMICU_STOK_HABIS,
                'variant' => 'danger',
            ];
        } elseif ($activeStock <= (int) $barang->stok_minimum) {
            $triggers[] = [
                'code' => self::PEMICU_STOK_MENIPIS,
                'label' => self::PEMICU_STOK_MENIPIS,
                'variant' => 'warning',
            ];
        }

        if ($expiredBatchCount > 0) {
            $triggers[] = [
                'code' => self::PEMICU_KEDALUWARSA,
                'label' => self::PEMICU_KEDALUWARSA,
                'variant' => 'danger',
            ];
        }

        return $triggers;
    }

    /**
     * Ambil seluruh item Daftar Belanja otomatis untuk barang aktif yang habis (0),
     * menipis (<= stok_minimum), atau memiliki batch kedaluwarsa dengan sisa stok.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getAutoItems(
        ?int $supplierId = null,
        ?string $pemicu = null,
        ?string $search = null,
    ): Collection {
        $savedByBarang = DaftarBelanja::query()
            ->where('status', 'Perlu Dipesan')
            ->orderByDesc('id_defekta')
            ->get()
            ->unique('id_barang')
            ->keyBy('id_barang');

        $barangs = Barang::query()
            ->with(['supplier', 'kategori', 'satuanBeli', 'satuanJual', 'batchBarang'])
            ->where('status', 'Aktif')
            ->when($supplierId !== null && $supplierId > 0, fn ($q) => $q->where('id_supplier', $supplierId))
            ->orderBy('nama_barang')
            ->get();

        $searchNeedle = mb_strtolower(trim((string) $search));
        $cleanPemicu = trim((string) $pemicu);

        $items = collect();

        foreach ($barangs as $barang) {
            $activeStock = $barang->activeStock();

            /** @var Collection<int, BatchBarang> $expiredBatches */
            $expiredBatches = $barang->batchBarang
                ->filter(fn (BatchBarang $batch): bool => $batch->stok > 0 && ($batch->status_karantina || $batch->isExpired()))
                ->sortBy('tanggal_kadaluarsa')
                ->values();

            $expiredStock = (int) $expiredBatches->sum('stok');
            $triggers = $this->evaluateTriggers($barang, $activeStock, $expiredBatches->count());

            if ($triggers === []) {
                continue;
            }

            $triggerCodes = array_column($triggers, 'code');

            if ($cleanPemicu !== '' && ! in_array($cleanPemicu, $triggerCodes, true)) {
                continue;
            }

            if ($searchNeedle !== '') {
                $haystack = mb_strtolower(implode(' ', [
                    (string) $barang->kode_barang,
                    (string) $barang->nama_barang,
                    (string) $barang->kandungan,
                    (string) ($barang->supplier?->nama_supplier ?? ''),
                ]));

                if (! str_contains($haystack, $searchNeedle)) {
                    continue;
                }
            }

            $primaryPemicu = $this->resolvePrimaryPemicu($triggerCodes);
            $suggestedQty = $this->calculateSuggestedQty($barang, $activeStock, $expiredStock);

            /** @var DaftarBelanja|null $saved */
            $saved = $savedByBarang->get($barang->id_barang);
            $rencanaQty = $saved !== null ? max(1, (int) $saved->rencana_qty) : $suggestedQty;
            $hargaBeli = (float) $barang->harga_beli;

            $items->push([
                'id_barang' => (int) $barang->id_barang,
                'id_defekta' => $saved?->id_defekta,
                'kode_barang' => (string) $barang->kode_barang,
                'nama_barang' => (string) $barang->nama_barang,
                'kandungan' => (string) $barang->kandungan,
                'bentuk_sediaan' => (string) $barang->bentuk_sediaan,
                'jenis_barang' => (string) $barang->jenis_barang,
                'id_supplier' => (int) $barang->id_supplier,
                'supplier_nama' => (string) ($barang->supplier?->nama_supplier ?? 'Tanpa Supplier'),
                'supplier_kode' => $barang->supplier?->kodeSupplier() ?? '-',
                'supplier_kontak' => (string) ($barang->supplier?->kontak ?? '-'),
                'supplier_jenis' => (string) ($barang->supplier?->jenis_supplier ?? '-'),
                'satuan_beli' => (string) ($barang->satuanBeli?->nama_satuan ?? 'Kemasan'),
                'satuan_jual' => (string) ($barang->satuanJual?->nama_satuan ?? 'Satuan'),
                'isi_per_kemasan' => max(1, (int) $barang->isi_per_kemasan),
                'stok_aktif' => $activeStock,
                'stok_minimum' => (int) $barang->stok_minimum,
                'stok_kedaluwarsa' => $expiredStock,
                'expired_batches' => $expiredBatches,
                'has_expired' => $expiredBatches->isNotEmpty(),
                'pemicu_list' => $triggers,
                'pemicu_codes' => $triggerCodes,
                'pemicu_labels' => implode(', ', array_column($triggers, 'label')),
                'pemicu_utama' => $primaryPemicu,
                'priority' => $this->resolvePriority($triggerCodes),
                'usulan_qty' => $suggestedQty,
                'rencana_qty' => $rencanaQty,
                'is_qty_edited' => $saved !== null && $rencanaQty !== $suggestedQty,
                'catatan' => $saved?->catatan,
                'harga_beli' => $hargaBeli,
                'estimasi_subtotal' => round($rencanaQty * $hargaBeli, 2),
                'barang' => $barang,
                'supplier' => $barang->supplier,
            ]);
        }

        return $items
            ->sortBy([
                ['priority', 'asc'],
                ['nama_barang', 'asc'],
            ])
            ->values();
    }

    /**
     * Kelompokkan Daftar Belanja otomatis berdasarkan supplier utama barang beserta ringkasan global.
     *
     * @return array{
     *     groups: Collection<int, array<string, mixed>>,
     *     items: Collection<int, array<string, mixed>>,
     *     summary: array{
     *         total_items: int,
     *         total_suppliers: int,
     *         count_habis: int,
     *         count_menipis: int,
     *         count_kedaluwarsa: int,
     *         total_expired_batches: int,
     *         total_rencana_qty: int,
     *         estimasi_total: float
     *     }
     * }
     */
    public function getGroupedBySupplier(
        ?int $supplierId = null,
        ?string $pemicu = null,
        ?string $search = null,
    ): array {
        $items = $this->getAutoItems($supplierId, $pemicu, $search);

        $groups = $items
            ->groupBy('id_supplier')
            ->map(function (Collection $supplierItems, int|string $supId): array {
                /** @var array<string, mixed> $first */
                $first = $supplierItems->first();
                /** @var Supplier|null $supplierModel */
                $supplierModel = $first['supplier'] ?? null;

                $expiredBatchCount = (int) $supplierItems->sum(
                    fn (array $item): int => $item['expired_batches']->count()
                );

                return [
                    'id_supplier' => (int) $supId,
                    'kode_supplier' => $supplierModel?->kodeSupplier() ?? ($first['supplier_kode'] ?? '-'),
                    'nama_supplier' => $supplierModel?->nama_supplier ?? ($first['supplier_nama'] ?? 'Tanpa Supplier'),
                    'kontak' => $supplierModel?->kontak ?? ($first['supplier_kontak'] ?? '-'),
                    'jenis_supplier' => $supplierModel?->jenis_supplier ?? ($first['supplier_jenis'] ?? '-'),
                    'badge_variant' => $supplierModel?->badgeVariant() ?? 'muted',
                    'tenor_kredit' => (int) ($supplierModel?->tenor_kredit ?? 0),
                    'items' => $supplierItems->values(),
                    'total_items' => $supplierItems->count(),
                    'total_qty' => (int) $supplierItems->sum('rencana_qty'),
                    'estimasi_total' => round((float) $supplierItems->sum('estimasi_subtotal'), 2),
                    'has_expired' => $expiredBatchCount > 0,
                    'expired_batch_count' => $expiredBatchCount,
                ];
            })
            ->sortBy('nama_supplier', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        $summary = [
            'total_items' => $items->count(),
            'total_suppliers' => $groups->count(),
            'count_habis' => $items->filter(fn (array $i): bool => in_array(self::PEMICU_STOK_HABIS, $i['pemicu_codes'], true))->count(),
            'count_menipis' => $items->filter(fn (array $i): bool => in_array(self::PEMICU_STOK_MENIPIS, $i['pemicu_codes'], true))->count(),
            'count_kedaluwarsa' => $items->filter(fn (array $i): bool => in_array(self::PEMICU_KEDALUWARSA, $i['pemicu_codes'], true))->count(),
            'total_expired_batches' => (int) $items->sum(fn (array $i): int => $i['expired_batches']->count()),
            'total_rencana_qty' => (int) $items->sum('rencana_qty'),
            'estimasi_total' => round((float) $items->sum('estimasi_subtotal'), 2),
        ];

        return [
            'groups' => $groups,
            'items' => $items,
            'summary' => $summary,
        ];
    }

    /**
     * Simpan perubahan rencana jumlah beli (dan catatan opsional) untuk sebuah barang.
     */
    public function updatePlannedQty(
        Barang $barang,
        int $rencanaQty,
        User $user,
        ?string $catatan = null,
    ): DaftarBelanja {
        if ($rencanaQty < 1) {
            throw new InvalidArgumentException('Jumlah beli rencana minimal 1.');
        }

        if ($barang->status !== 'Aktif') {
            throw new InvalidArgumentException('Hanya barang berstatus Aktif yang dapat masuk Daftar Belanja.');
        }

        $barang->loadMissing('batchBarang');
        $activeStock = $barang->activeStock();
        $expiredCount = $barang->batchBarang
            ->filter(fn (BatchBarang $batch): bool => $batch->stok > 0 && ($batch->status_karantina || $batch->isExpired()))
            ->count();

        $triggers = $this->evaluateTriggers($barang, $activeStock, $expiredCount);
        $pemicu = $triggers !== []
            ? $this->resolvePrimaryPemicu(array_column($triggers, 'code'))
            : 'Manual';

        return DB::transaction(function () use ($barang, $rencanaQty, $user, $pemicu, $catatan): DaftarBelanja {
            $existing = DaftarBelanja::query()
                ->where('id_barang', $barang->id_barang)
                ->where('status', 'Perlu Dipesan')
                ->latest('id_defekta')
                ->first();

            $payload = [
                'id_supplier' => $barang->id_supplier,
                'id_user' => $user->id_user,
                'pemicu' => $pemicu,
                'rencana_qty' => $rencanaQty,
                'status' => 'Perlu Dipesan',
                'tanggal_dibuat' => Carbon::now('Asia/Jakarta')->toDateString(),
            ];

            if ($catatan !== null) {
                $cleanCatatan = trim($catatan);
                $payload['catatan'] = $cleanCatatan !== '' ? $cleanCatatan : null;
            }

            if ($existing !== null) {
                $existing->update($payload);

                return $existing->fresh();
            }

            return DaftarBelanja::create(array_merge($payload, [
                'id_barang' => $barang->id_barang,
            ]));
        });
    }

    /**
     * Simpan perubahan jumlah beli secara massal (map id_barang => rencana_qty).
     *
     * @param  array<int|string, int|string>  $quantities
     */
    public function bulkUpdatePlannedQty(array $quantities, User $user): int
    {
        $updated = 0;

        DB::transaction(function () use ($quantities, $user, &$updated): void {
            $barangIds = array_map('intval', array_keys($quantities));
            $barangs = Barang::query()
                ->with('batchBarang')
                ->where('status', 'Aktif')
                ->whereIn('id_barang', $barangIds)
                ->get()
                ->keyBy('id_barang');

            foreach ($quantities as $barangId => $qty) {
                $barang = $barangs->get((int) $barangId);
                if ($barang === null) {
                    continue;
                }

                $parsedQty = (int) $qty;
                if ($parsedQty < 1) {
                    throw new InvalidArgumentException("Jumlah beli untuk {$barang->nama_barang} minimal 1.");
                }

                $this->updatePlannedQty($barang, $parsedQty, $user);
                $updated++;
            }
        });

        return $updated;
    }

    /**
     * Hitung jumlah item otomatis yang sedang masuk Daftar Belanja (untuk badge sidebar).
     */
    public function countPendingItems(): int
    {
        return $this->getAutoItems()->count();
    }

    /**
     * Tentukan pemicu utama untuk pencatatan enum `daftar_belanja.pemicu`.
     *
     * @param  list<string>  $triggerCodes
     */
    protected function resolvePrimaryPemicu(array $triggerCodes): string
    {
        if (in_array(self::PEMICU_STOK_HABIS, $triggerCodes, true)) {
            return self::PEMICU_STOK_HABIS;
        }

        if (in_array(self::PEMICU_KEDALUWARSA, $triggerCodes, true)) {
            return self::PEMICU_KEDALUWARSA;
        }

        return self::PEMICU_STOK_MENIPIS;
    }

    /**
     * Urutan prioritas tampilan: Stok Habis (1) -> Kedaluwarsa (2) -> Stok Menipis (3).
     *
     * @param  list<string>  $triggerCodes
     */
    protected function resolvePriority(array $triggerCodes): int
    {
        if (in_array(self::PEMICU_STOK_HABIS, $triggerCodes, true)) {
            return 1;
        }

        if (in_array(self::PEMICU_KEDALUWARSA, $triggerCodes, true)) {
            return 2;
        }

        return 3;
    }
}
