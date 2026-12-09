<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KartuStok extends Model
{
    protected $table = 'kartu_stok';

    protected $primaryKey = 'id_kartu_stok';

    /** @var list<string> */
    protected $fillable = [
        'id_barang',
        'id_batch_barang',
        'id_user',
        'tanggal',
        'jenis_mutasi',
        'no_referensi',
        'keterangan',
        'qty_masuk',
        'qty_keluar',
        'stok_sebelum',
        'stok_sesudah',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tanggal' => 'datetime',
            'qty_masuk' => 'integer',
            'qty_keluar' => 'integer',
            'stok_sebelum' => 'integer',
            'stok_sesudah' => 'integer',
        ];
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'id_barang', 'id_barang');
    }

    public function batchBarang(): BelongsTo
    {
        return $this->belongsTo(BatchBarang::class, 'id_batch_barang', 'id_batch_barang');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }
}
