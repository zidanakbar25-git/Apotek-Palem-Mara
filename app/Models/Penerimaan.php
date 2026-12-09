<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Penerimaan extends Model
{
    use SoftDeletes;

    protected $table = 'penerimaan';

    protected $primaryKey = 'id_penerimaan';

    /** @var list<string> */
    protected $fillable = [
        'no_penerimaan',
        'no_faktur',
        'id_supplier',
        'id_user',
        'jenis_sumber',
        'tanggal',
        'tenor',
        'tanggal_jatuh_tempo',
        'tanggal_lunas',
        'total_penerimaan',
        'total_retur',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'tenor' => 'integer',
            'tanggal_jatuh_tempo' => 'date',
            'tanggal_lunas' => 'date',
            'total_penerimaan' => 'decimal:2',
            'total_retur' => 'decimal:2',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'id_supplier', 'id_supplier');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function detailPenerimaan(): HasMany
    {
        return $this->hasMany(DetailPenerimaan::class, 'id_penerimaan', 'id_penerimaan');
    }

    public function returSupplier(): HasMany
    {
        return $this->hasMany(ReturSupplier::class, 'id_penerimaan', 'id_penerimaan');
    }

    public function pengeluaran(): HasOne
    {
        return $this->hasOne(Pengeluaran::class, 'id_penerimaan', 'id_penerimaan');
    }
}
