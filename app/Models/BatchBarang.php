<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class BatchBarang extends Model
{
    protected $table = 'batch_barang';

    protected $primaryKey = 'id_batch_barang';

    /** @var list<string> */
    protected $fillable = [
        'id_barang',
        'nomor_batch',
        'tanggal_kadaluarsa',
        'stok',
        'status_karantina',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tanggal_kadaluarsa' => 'date',
            'stok' => 'integer',
            'status_karantina' => 'boolean',
        ];
    }

    /**
     * Batch aktif: stok > 0, tidak dikarantina, dan belum melewati akhir bulan kedaluwarsa.
     *
     * @param  Builder<BatchBarang>  $query
     * @return Builder<BatchBarang>
     */
    public function scopeActive(Builder $query): Builder
    {
        // TBC: 8 tanggal kedaluwarsa berlaku sampai akhir bulan tertera
        $startOfCurrentMonth = Carbon::now('Asia/Jakarta')->startOfMonth()->toDateString();

        return $query
            ->where('stok', '>', 0)
            ->where('status_karantina', false)
            ->whereDate('tanggal_kadaluarsa', '>=', $startOfCurrentMonth);
    }

    /**
     * Batch kedaluwarsa yang masih memiliki sisa stok untuk ditindaklanjuti.
     *
     * @param  Builder<BatchBarang>  $query
     * @return Builder<BatchBarang>
     */
    public function scopeExpiredWithStock(Builder $query): Builder
    {
        $startOfCurrentMonth = Carbon::now('Asia/Jakarta')->startOfMonth()->toDateString();

        return $query
            ->where('stok', '>', 0)
            ->where(function (Builder $sub) use ($startOfCurrentMonth): void {
                $sub->where('status_karantina', true)
                    ->orWhereDate('tanggal_kadaluarsa', '<', $startOfCurrentMonth);
            });
    }

    /**
     * Periksa apakah batch sudah melewati akhir bulan kedaluwarsanya.
     */
    public function isExpired(): bool
    {
        // TBC: 8 tanggal kedaluwarsa berlaku sampai akhir bulan tertera
        return $this->tanggal_kadaluarsa
            ->copy()
            ->endOfMonth()
            ->lt(Carbon::now('Asia/Jakarta')->startOfDay());
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'id_barang', 'id_barang');
    }

    public function detailPenerimaan(): HasMany
    {
        return $this->hasMany(DetailPenerimaan::class, 'id_batch_barang', 'id_batch_barang');
    }

    public function returSupplier(): HasMany
    {
        return $this->hasMany(ReturSupplier::class, 'id_batch_barang', 'id_batch_barang');
    }

    public function kartuStok(): HasMany
    {
        return $this->hasMany(KartuStok::class, 'id_batch_barang', 'id_batch_barang');
    }

    public function detailStockOpname(): HasMany
    {
        return $this->hasMany(DetailStockOpname::class, 'id_batch_barang', 'id_batch_barang');
    }

    public function detailPenjualanBatch(): HasMany
    {
        return $this->hasMany(DetailPenjualanBatch::class, 'id_batch_barang', 'id_batch_barang');
    }

    public function detailReturPenjualan(): HasMany
    {
        return $this->hasMany(DetailReturPenjualan::class, 'id_batch_barang', 'id_batch_barang');
    }
}
