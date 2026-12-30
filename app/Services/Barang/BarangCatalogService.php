<?php

namespace App\Services\Barang;

use App\Models\Barang;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class BarangCatalogService
{
    /** @var list<string> */
    public const JENIS_OPTIONS = [
        'Obat Biasa',
        'Konsinyasi',
        'Prekursor',
        'Alat Kesehatan',
    ];

    /** @var list<string> */
    public const GOLONGAN_OPTIONS = [
        'Bebas',
        'Bebas Terbatas',
        'Keras',
    ];

    /** @var list<string> */
    public const KONDISI_STOK_OPTIONS = [
        'tersedia',
        'menipis',
        'habis',
        'ed',
    ];

    /** @var list<string> */
    public const STATUS_OPTIONS = [
        'Aktif',
        'Nonaktif',
    ];

    /**
     * Normalisasi parameter query pencarian & filter katalog obat (APM-317).
     *
     * @param  array<string, mixed>  $rawFilters
     * @return array{
     *     search: string,
     *     jenis_barang: string,
     *     golongan_obat: string,
     *     kondisi_stok: string,
     *     status: string,
     *     id_kategori: string,
     *     id_supplier: string
     * }
     */
    public function normalizeFilters(array $rawFilters): array
    {
        $jenis = trim((string) ($rawFilters['jenis_barang'] ?? ''));
        $golongan = trim((string) ($rawFilters['golongan_obat'] ?? ''));
        $kondisi = trim((string) ($rawFilters['kondisi_stok'] ?? ''));
        $status = trim((string) ($rawFilters['status'] ?? ''));

        return [
            'search' => trim((string) ($rawFilters['search'] ?? '')),
            'jenis_barang' => in_array($jenis, self::JENIS_OPTIONS, true) ? $jenis : '',
            'golongan_obat' => in_array($golongan, self::GOLONGAN_OPTIONS, true) ? $golongan : '',
            'kondisi_stok' => in_array($kondisi, self::KONDISI_STOK_OPTIONS, true) ? $kondisi : '',
            'status' => in_array($status, self::STATUS_OPTIONS, true) ? $status : '',
            'id_kategori' => trim((string) ($rawFilters['id_kategori'] ?? '')),
            'id_supplier' => trim((string) ($rawFilters['id_supplier'] ?? '')),
        ];
    }

    /**
     * Periksa apakah minimal satu filter katalog sedang aktif.
     *
     * @param  array<string, mixed>  $rawFilters
     */
    public function hasActiveFilters(array $rawFilters): bool
    {
        foreach ($this->normalizeFilters($rawFilters) as $value) {
            if ($value !== '') {
                return true;
            }
        }

        return false;
    }

    /**
     * Terapkan query pencarian (nama, kode, kandungan) dan filter katalog obat (FR-018, FR-019).
     *
     * @param  Builder<Barang>  $query
     * @param  array<string, mixed>  $rawFilters
     * @return Builder<Barang>
     */
    public function applyFilters(Builder $query, array $rawFilters, ?Carbon $referenceDate = null): Builder
    {
        $filters = $this->normalizeFilters($rawFilters);
        $now = ($referenceDate ?? Carbon::now('Asia/Jakarta'))->copy();
        $startOfCurrentMonth = $now->copy()->startOfMonth()->toDateString();
        $nearEdLimit = $now->copy()->addDays(90)->endOfDay()->toDateString();
        $validStockSql = $this->validStockSubquerySql();

        if ($filters['search'] !== '') {
            $keyword = $filters['search'];
            $query->where(function (Builder $subQuery) use ($keyword): void {
                $subQuery->where('kode_barang', 'like', "%{$keyword}%")
                    ->orWhere('nama_barang', 'like', "%{$keyword}%")
                    ->orWhere('kandungan', 'like', "%{$keyword}%");
            });
        }

        if ($filters['jenis_barang'] !== '') {
            $query->where('jenis_barang', $filters['jenis_barang']);
        }

        if ($filters['golongan_obat'] !== '') {
            $query->where('golongan_obat', $filters['golongan_obat']);
        }

        if ($filters['status'] !== '') {
            $query->where('status', $filters['status']);
        }

        if ($filters['id_kategori'] !== '') {
            $query->where('id_kategori', (int) $filters['id_kategori']);
        }

        if ($filters['id_supplier'] !== '') {
            $query->where('id_supplier', (int) $filters['id_supplier']);
        }

        if ($filters['kondisi_stok'] === 'tersedia') {
            $query->whereRaw("{$validStockSql} > barang.stok_minimum", [$startOfCurrentMonth]);
        } elseif ($filters['kondisi_stok'] === 'menipis') {
            $query->whereRaw(
                "{$validStockSql} > 0 AND {$validStockSql} <= barang.stok_minimum",
                [$startOfCurrentMonth, $startOfCurrentMonth]
            );
        } elseif ($filters['kondisi_stok'] === 'habis') {
            $query->whereRaw("{$validStockSql} <= 0", [$startOfCurrentMonth]);
        } elseif ($filters['kondisi_stok'] === 'ed') {
            $query->whereHas('batchBarang', function (Builder $batchQuery) use ($startOfCurrentMonth, $nearEdLimit): void {
                $batchQuery->where('stok', '>', 0)
                    ->where(function (Builder $edQuery) use ($startOfCurrentMonth, $nearEdLimit): void {
                        $edQuery->where('status_karantina', true)
                            ->orWhereDate('tanggal_kadaluarsa', '<', $startOfCurrentMonth)
                            ->orWhereDate('tanggal_kadaluarsa', '<=', $nearEdLimit);
                    });
            });
        }

        return $query;
    }

    /**
     * Ambil daftar obat terpaginasi untuk tampilan Card maupun Tabel.
     *
     * @param  array<string, mixed>  $rawFilters
     * @return LengthAwarePaginator<int, Barang>
     */
    public function paginateCatalog(
        array $rawFilters = [],
        int $perPage = 12,
        ?Carbon $referenceDate = null,
    ): LengthAwarePaginator {
        $safePerPage = min(48, max(6, $perPage));

        $query = Barang::query()
            ->with(['kategori', 'supplier', 'satuanJual', 'satuanBeli', 'batchBarang']);

        $this->applyFilters($query, $rawFilters, $referenceDate);

        return $query
            ->orderBy('kode_barang')
            ->paginate($safePerPage)
            ->withQueryString();
    }

    /**
     * Hitung ringkasan cepat kondisi katalog obat untuk indikator header katalog.
     *
     * @return array{
     *     total: int,
     *     aktif: int,
     *     menipis: int,
     *     habis: int,
     *     ed_atau_near_ed: int
     * }
     */
    public function summarizeCatalog(?Carbon $referenceDate = null): array
    {
        $default = [
            'total' => 0,
            'aktif' => 0,
            'menipis' => 0,
            'habis' => 0,
            'ed_atau_near_ed' => 0,
        ];

        if (! Schema::hasTable('barang')) {
            return $default;
        }

        $now = ($referenceDate ?? Carbon::now('Asia/Jakarta'))->copy();
        $startOfCurrentMonth = $now->copy()->startOfMonth()->toDateString();
        $nearEdLimit = $now->copy()->addDays(90)->endOfDay()->toDateString();
        $validStockSql = $this->validStockSubquerySql();

        $total = Barang::query()->count();
        $aktif = Barang::query()->where('status', 'Aktif')->count();

        if (! Schema::hasTable('batch_barang')) {
            return array_merge($default, [
                'total' => $total,
                'aktif' => $aktif,
            ]);
        }

        $menipis = Barang::query()
            ->where('status', 'Aktif')
            ->whereRaw(
                "{$validStockSql} > 0 AND {$validStockSql} <= barang.stok_minimum",
                [$startOfCurrentMonth, $startOfCurrentMonth]
            )
            ->count();

        $habis = Barang::query()
            ->where('status', 'Aktif')
            ->whereRaw("{$validStockSql} <= 0", [$startOfCurrentMonth])
            ->count();

        $edAtauNearEd = Barang::query()
            ->whereHas('batchBarang', function (Builder $batchQuery) use ($startOfCurrentMonth, $nearEdLimit): void {
                $batchQuery->where('stok', '>', 0)
                    ->where(function (Builder $edQuery) use ($startOfCurrentMonth, $nearEdLimit): void {
                        $edQuery->where('status_karantina', true)
                            ->orWhereDate('tanggal_kadaluarsa', '<', $startOfCurrentMonth)
                            ->orWhereDate('tanggal_kadaluarsa', '<=', $nearEdLimit);
                    });
            })
            ->count();

        return [
            'total' => $total,
            'aktif' => $aktif,
            'menipis' => $menipis,
            'habis' => $habis,
            'ed_atau_near_ed' => $edAtauNearEd,
        ];
    }

    /**
     * Susun metadata tampilan Card untuk satu item obat (AMP-319).
     *
     * @return array{
     *     valid_stock: int,
     *     expired_stock: int,
     *     near_ed_stock: int,
     *     availability: array{label: string, variant: string},
     *     jenis_variant: string,
     *     golongan_variant: string,
     *     satuan_jual: string,
     *     kategori_nama: string,
     *     supplier_nama: string,
     *     foto_url: ?string,
     *     placeholder_icon: string,
     *     bentuk_label: string,
     *     is_consignment: bool,
     *     is_inactive: bool,
     *     stock_color: string,
     *     harga_beli_rp: string,
     *     harga_jual_rp: string,
     *     price_action_label: string,
     *     price_action_icon: string
     * }
     */
    public function buildCardViewModel(Barang $barang): array
    {
        $validStock = $barang->activeStock();
        $expiredStock = $barang->expiredStock();
        $nearEdStock = $barang->nearEdStock();
        $availability = $barang->availabilityMeta();
        $isConsignment = $barang->jenis_barang === 'Konsinyasi';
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
        $stockColor = $validStock <= 0
            ? 'var(--color-danger)'
            : ($validStock <= $barang->stok_minimum ? 'var(--color-warning)' : 'var(--color-text-primary)');

        return [
            'valid_stock' => $validStock,
            'expired_stock' => $expiredStock,
            'near_ed_stock' => $nearEdStock,
            'availability' => $availability,
            'jenis_variant' => $jenisVariant,
            'golongan_variant' => $golonganVariant,
            'satuan_jual' => (string) ($barang->satuanJual?->nama_satuan ?? 'Satuan'),
            'kategori_nama' => (string) ($barang->kategori?->nama_kategori ?? '-'),
            'supplier_nama' => (string) ($barang->supplier?->nama_supplier ?? '-'),
            'foto_url' => $barang->resolvedFotoUrl(),
            'placeholder_icon' => $barang->placeholderIconName(),
            'bentuk_label' => (string) ($barang->bentuk_sediaan ?: 'Obat'),
            'is_consignment' => $isConsignment,
            'is_inactive' => $barang->status !== 'Aktif',
            'stock_color' => $stockColor,
            'harga_beli_rp' => 'Rp '.number_format((int) round((float) $barang->harga_beli), 0, ',', '.'),
            'harga_jual_rp' => 'Rp '.number_format((int) round((float) $barang->harga_jual), 0, ',', '.'),
            'price_action_label' => $isConsignment ? 'Harga Manual' : 'Update Harga',
            'price_action_icon' => $isConsignment ? 'edit' : 'calc',
        ];
    }

    /**
     * Subquery SQL penghitung stok aktif layak jual per barang.
     */
    private function validStockSubquerySql(): string
    {
        return 'COALESCE((SELECT SUM(stok) FROM batch_barang WHERE batch_barang.id_barang = barang.id_barang AND stok > 0 AND status_karantina = 0 AND tanggal_kadaluarsa >= ?), 0)';
    }
}
