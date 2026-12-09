<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Penerimaan extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'kode',
        'tanggal',
        'supplier_id',
        'user_id',
        'jenis_sumber',
        'no_faktur',
        'tenor',
        'tanggal_jatuh_tempo',
        'tanggal_lunas',
        'total_nominal',
        'total_retur',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'tanggal_jatuh_tempo' => 'date',
            'tanggal_lunas' => 'date',
            'total_nominal' => 'decimal:2',
            'total_retur' => 'decimal:2',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function detailPenerimaans(): HasMany
    {
        return $this->hasMany(DetailPenerimaan::class);
    }

    public function returSuppliers(): HasMany
    {
        return $this->hasMany(ReturSupplier::class);
    }
}
