<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DaftarBelanja extends Model
{
    protected $fillable = [
        'kode',
        'produk_id',
        'supplier_id',
        'user_id',
        'pemicu',
        'qty_rencana_pack',
        'status',
        'catatan',
        'tanggal_ditambahkan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_ditambahkan' => 'date',
        ];
    }

    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
