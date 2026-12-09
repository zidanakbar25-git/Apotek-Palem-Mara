<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReturPenjualan extends Model
{
    protected $table = 'retur_penjualan';

    protected $primaryKey = 'id_retur_jual';

    /** @var list<string> */
    protected $fillable = [
        'id_penjualan',
        'id_user',
        'tanggal',
        'kembalikan_stok',
        'alasan',
        'total_retur',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tanggal' => 'datetime',
            'kembalikan_stok' => 'boolean',
            'total_retur' => 'decimal:2',
        ];
    }

    public function penjualan(): BelongsTo
    {
        return $this->belongsTo(Penjualan::class, 'id_penjualan', 'id_penjualan');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function detailReturPenjualan(): HasMany
    {
        return $this->hasMany(DetailReturPenjualan::class, 'id_retur_jual', 'id_retur_jual');
    }
}
