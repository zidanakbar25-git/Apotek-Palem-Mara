<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Konsinyasi extends Model
{
    protected $fillable = [
        'kode',
        'supplier_id',
        'no_kontra_bon',
        'tanggal_faktur',
        'tanggal_bayar',
        'nominal',
        'tanggal_lunas',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_faktur' => 'date',
            'tanggal_bayar' => 'date',
            'nominal' => 'decimal:2',
            'tanggal_lunas' => 'date',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }
}
