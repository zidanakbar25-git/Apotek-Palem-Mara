<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class Barang extends Model
{
    use SoftDeletes;

    protected $table = 'barang';

    protected $primaryKey = 'id_barang';

    /** @var list<string> */
    protected $fillable = [
        'kode_barang',
        'nama_barang',
        'kandungan',
        'bentuk_sediaan',
        'jenis_barang',
        'golongan_obat',
        'id_kategori',
        'id_supplier',
        'id_satuan_beli',
        'id_satuan_jual',
        'isi_per_kemasan',
        'harga_beli',
        'harga_jual',
        'stok_minimum',
        'foto_url',
        'status',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'isi_per_kemasan' => 'integer',
            'harga_beli' => 'decimal:2',
            'harga_jual' => 'decimal:2',
            'stok_minimum' => 'integer',
        ];
    }

    /**
     * Filter barang aktif yang total stok batch aktifnya menipis (<= stok_minimum).
     *
     * @param  Builder<Barang>  $query
     * @return Builder<Barang>
     */
    public function scopeLowStock(Builder $query): Builder
    {
        $startOfCurrentMonth = Carbon::now('Asia/Jakarta')->startOfMonth()->toDateString();

        return $query
            ->where('status', 'Aktif')
            ->whereRaw(
                'COALESCE((SELECT SUM(stok) FROM batch_barang WHERE batch_barang.id_barang = barang.id_barang AND stok > 0 AND status_karantina = 0 AND tanggal_kadaluarsa >= ?), 0) <= barang.stok_minimum',
                [$startOfCurrentMonth]
            );
    }

    /**
     * Hitung total stok aktif (hanya batch belum kedaluwarsa & tidak karantina).
     */
    public function activeStock(): int
    {
        if ($this->relationLoaded('batchBarang')) {
            return (int) $this->batchBarang
                ->filter(fn (BatchBarang $batch): bool => $batch->stok > 0 && ! $batch->status_karantina && ! $batch->isExpired())
                ->sum('stok');
        }

        return (int) $this->batchBarang()->active()->sum('stok');
    }

    /**
     * Status ketersediaan stok barang: Habis, Menipis, atau Tersedia.
     */
    public function stockStatus(): string
    {
        $total = $this->activeStock();

        if ($total <= 0) {
            return 'Habis';
        }

        if ($total <= $this->stok_minimum) {
            return 'Menipis';
        }

        return 'Tersedia';
    }

    /**
     * Total stok pada batch kedaluwarsa atau dikarantina.
     */
    public function expiredStock(): int
    {
        if ($this->relationLoaded('batchBarang')) {
            return (int) $this->batchBarang
                ->filter(fn (BatchBarang $batch): bool => $batch->stok > 0 && ($batch->status_karantina || $batch->isExpired()))
                ->sum('stok');
        }

        return (int) $this->batchBarang()->expiredWithStock()->sum('stok');
    }

    /**
     * Total stok pada batch yang mendekati kedaluwarsa (<= 90 hari) dan belum ED/karantina.
     */
    public function nearEdStock(): int
    {
        $nearEdLimit = Carbon::now('Asia/Jakarta')->addDays(90)->endOfDay();

        if ($this->relationLoaded('batchBarang')) {
            return (int) $this->batchBarang
                ->filter(function (BatchBarang $batch) use ($nearEdLimit): bool {
                    if ($batch->stok <= 0 || $batch->status_karantina || $batch->isExpired()) {
                        return false;
                    }

                    return $batch->tanggal_kadaluarsa !== null
                        && $batch->tanggal_kadaluarsa->copy()->endOfMonth()->lte($nearEdLimit);
                })
                ->sum('stok');
        }

        return (int) $this->batchBarang()
            ->active()
            ->whereDate('tanggal_kadaluarsa', '<=', $nearEdLimit->toDateString())
            ->sum('stok');
    }

    /**
     * Label & varian badge ketersediaan sesuai tampilan v3 (Tersedia, Terbatas, Habis).
     *
     * @return array{label: string, variant: string}
     */
    public function availabilityMeta(): array
    {
        $valid = $this->activeStock();

        if ($valid <= 0) {
            return ['label' => 'Habis', 'variant' => 'danger'];
        }

        if ($valid <= $this->stok_minimum) {
            return ['label' => 'Terbatas', 'variant' => 'warning'];
        }

        return ['label' => 'Tersedia', 'variant' => 'success'];
    }

    /**
     * Nama ikon SVG placeholder berdasarkan bentuk sediaan & jenis barang (v3).
     */
    public function placeholderIconName(): string
    {
        $form = mb_strtolower((string) $this->bentuk_sediaan);

        if (
            str_contains($form, 'sirup')
            || str_contains($form, 'cair')
            || str_contains($form, 'salep')
            || str_contains($form, 'krim')
            || str_contains($form, 'gel')
        ) {
            return 'bottle';
        }

        if (str_contains($form, 'alat') || $this->jenis_barang === 'Alat Kesehatan') {
            return 'device';
        }

        return 'pill';
    }

    /**
     * URL publik foto obat yang siap dipakai pada atribut src gambar.
     */
    public function resolvedFotoUrl(): ?string
    {
        $raw = trim((string) ($this->foto_url ?? ''));
        if ($raw === '') {
            return null;
        }

        if (
            str_starts_with($raw, 'http://')
            || str_starts_with($raw, 'https://')
            || str_starts_with($raw, 'data:')
            || str_starts_with($raw, '/')
        ) {
            return $raw;
        }

        $filename = basename($raw);
        if ($filename === '' || $filename === '.' || $filename === '..') {
            return null;
        }

        return route('barang.foto.serve', ['filename' => $filename]);
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'id_kategori', 'id_kategori');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'id_supplier', 'id_supplier');
    }

    public function satuanBeli(): BelongsTo
    {
        return $this->belongsTo(Satuan::class, 'id_satuan_beli', 'id_satuan');
    }

    public function satuanJual(): BelongsTo
    {
        return $this->belongsTo(Satuan::class, 'id_satuan_jual', 'id_satuan');
    }

    public function riwayatHarga(): HasMany
    {
        return $this->hasMany(RiwayatHarga::class, 'id_barang', 'id_barang');
    }

    public function batchBarang(): HasMany
    {
        return $this->hasMany(BatchBarang::class, 'id_barang', 'id_barang');
    }

    public function daftarBelanja(): HasMany
    {
        return $this->hasMany(DaftarBelanja::class, 'id_barang', 'id_barang');
    }

    public function detailPenerimaan(): HasMany
    {
        return $this->hasMany(DetailPenerimaan::class, 'id_barang', 'id_barang');
    }

    public function kartuStok(): HasMany
    {
        return $this->hasMany(KartuStok::class, 'id_barang', 'id_barang');
    }

    public function detailPenjualan(): HasMany
    {
        return $this->hasMany(DetailPenjualan::class, 'id_barang', 'id_barang');
    }
}
