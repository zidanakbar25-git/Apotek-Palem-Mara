<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatHargaBeli extends Model
{
    protected $fillable = ['produk_id', 'tanggal', 'no_referensi', 'harga_beli'];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'harga_beli' => 'decimal:2',
        ];
    }

    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class);
    }
}
