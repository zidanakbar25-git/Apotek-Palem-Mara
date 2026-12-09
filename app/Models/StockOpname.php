<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockOpname extends Model
{
    protected $table = 'stock_opname';

    protected $primaryKey = 'id_stock_opname';

    /** @var list<string> */
    protected $fillable = [
        'periode',
        'label',
        'cakupan',
        'status',
        'tanggal_dibuat',
        'tanggal_konfirmasi',
        'id_user_draf',
        'id_user_validasi',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tanggal_dibuat' => 'datetime',
            'tanggal_konfirmasi' => 'datetime',
        ];
    }

    public function userDraf(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user_draf', 'id_user');
    }

    public function userValidasi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user_validasi', 'id_user');
    }

    public function detailStockOpname(): HasMany
    {
        return $this->hasMany(DetailStockOpname::class, 'id_stock_opname', 'id_stock_opname');
    }
}
