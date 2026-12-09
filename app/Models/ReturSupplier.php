<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReturSupplier extends Model
{
    protected $fillable = [
        'no_retur',
        'penerimaan_id',
        'supplier_id',
        'user_id',
        'tanggal_retur',
        'alasan',
        'total_retur',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_retur' => 'date',
            'total_retur' => 'decimal:2',
        ];
    }

    public function penerimaan(): BelongsTo
    {
        return $this->belongsTo(Penerimaan::class);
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
