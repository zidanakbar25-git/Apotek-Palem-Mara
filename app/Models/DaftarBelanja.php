<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DaftarBelanja extends Model
{
    protected $table = 'daftar_belanja';

    protected $primaryKey = 'id_defekta';

    /** @var list<string> */
    protected $fillable = [
        'id_barang',
        'id_supplier',
        'id_user',
        'pemicu',
        'rencana_qty',
        'status',
        'catatan',
        'tanggal_dibuat',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'rencana_qty' => 'integer',
            'tanggal_dibuat' => 'date',
        ];
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'id_barang', 'id_barang');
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
