<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DetailPenjualan extends Model
{
    protected $table = 'detail_penjualan';

    protected $primaryKey = 'id_detail_penjualan';

    /** @var list<string> */
    protected $fillable = [
        'id_penjualan',
        'id_barang',
        'jumlah',
        'jumlah_retur',
        'harga_jual',
        'harga_beli',
        'subtotal',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'jumlah_retur' => 'integer',
            'harga_jual' => 'decimal:2',
            'harga_beli' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    public function penjualan(): BelongsTo
    {
        return $this->belongsTo(Penjualan::class, 'id_penjualan', 'id_penjualan');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'id_barang', 'id_barang');
    }

    public function detailPenjualanBatch(): HasMany
    {
        return $this->hasMany(DetailPenjualanBatch::class, 'id_detail_penjualan', 'id_detail_penjualan');
    }

    public function detailReturPenjualan(): HasMany
    {
        return $this->hasMany(DetailReturPenjualan::class, 'id_detail_penjualan', 'id_detail_penjualan');
    }
}
