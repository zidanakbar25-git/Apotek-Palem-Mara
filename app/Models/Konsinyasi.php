<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Konsinyasi extends Model
{
    protected $table = 'konsinyasi';

    protected $primaryKey = 'id_konsinyasi';

    /** @var list<string> */
    protected $fillable = [
        'id_supplier',
        'id_user',
        'no_kontra_bon',
        'tanggal_faktur',
        'tanggal_dibayar',
        'tanggal_lunas',
        'jumlah_tagihan',
        'status',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tanggal_faktur' => 'date',
            'tanggal_dibayar' => 'date',
            'tanggal_lunas' => 'date',
            'jumlah_tagihan' => 'decimal:2',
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
}
