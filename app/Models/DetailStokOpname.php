<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailStokOpname extends Model
{
    protected $fillable = [
        'stok_opname_id',
        'produk_id',
        'stok_awal',
        'stok_sistem',
        'stok_fisik',
        'selisih',
        'harga_beli',
        'alasan',
    ];

    protected function casts(): array
    {
        return [
            'harga_beli' => 'decimal:2',
        ];
    }

    public function stokOpname(): BelongsTo
    {
        return $this->belongsTo(StokOpname::class);
    }

    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class);
    }
}
