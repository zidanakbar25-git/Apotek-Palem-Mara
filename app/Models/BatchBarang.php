<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
