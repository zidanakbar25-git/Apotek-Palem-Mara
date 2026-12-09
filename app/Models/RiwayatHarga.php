<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatHarga extends Model
{
    protected $table = 'riwayat_harga';

    protected $primaryKey = 'id_riwayat_harga';

    /** @var list<string> */
    protected $fillable = [
        'id_barang',
        'id_user',
        'jenis_harga',
        'referensi',
        'harga_lama',
        'harga_baru',
        'tanggal_perubahan',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'harga_lama' => 'decimal:2',
            'harga_baru' => 'decimal:2',
            'tanggal_perubahan' => 'datetime',
        ];
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'id_barang', 'id_barang');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }
}
