<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Penjualan extends Model
{
    use SoftDeletes;

    protected $table = 'penjualan';

    protected $primaryKey = 'id_penjualan';

    /** @var list<string> */
    protected $fillable = [
        'id_user',
        'no_transaksi',
        'tanggal',
        'waktu',
        'shift',
        'total',
        'uang_diterima',
        'kembalian',
        'status',
        'alasan_batal',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'total' => 'decimal:2',
            'uang_diterima' => 'decimal:2',
            'kembalian' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function detailPenjualan(): HasMany
    {
        return $this->hasMany(DetailPenjualan::class, 'id_penjualan', 'id_penjualan');
    }

    public function returPenjualan(): HasMany
    {
        return $this->hasMany(ReturPenjualan::class, 'id_penjualan', 'id_penjualan');
    }
}
