<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailPenerimaan extends Model
{
    protected $fillable = [
        'penerimaan_id',
        'produk_id',
        'qty',
        'harga_satuan_beli',
        'diskon_1',
        'diskon_2',
        'ppn',
        'no_batch',
        'expired_date',
        'harga_beli_unit',
        'subtotal',
    ];

    protected function casts(): array
    {
        return [
            'harga_satuan_beli' => 'decimal:2',
            'diskon_1' => 'decimal:2',
            'diskon_2' => 'decimal:2',
            'ppn' => 'decimal:2',
            'expired_date' => 'date',
            'harga_beli_unit' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    public function penerimaan(): BelongsTo
    {
        return $this->belongsTo(Penerimaan::class);
    }

    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class);
    }
}
