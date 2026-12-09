<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailPenerimaan extends Model
{
    protected $table = 'detail_penerimaan';

    protected $primaryKey = 'id_detail_penerimaan';

    /** @var list<string> */
    protected $fillable = [
        'id_penerimaan',
        'id_barang',
        'id_batch_barang',
        'jumlah_kemasan',
        'harga_kemasan',
        'diskon_1',
        'diskon_2',
        'ppn',
        'harga_beli_satuan',
        'subtotal',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'jumlah_kemasan' => 'integer',
            'harga_kemasan' => 'decimal:2',
            'diskon_1' => 'decimal:2',
            'diskon_2' => 'decimal:2',
            'ppn' => 'decimal:2',
            'harga_beli_satuan' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    public function penerimaan(): BelongsTo
    {
        return $this->belongsTo(Penerimaan::class, 'id_penerimaan', 'id_penerimaan');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'id_barang', 'id_barang');
    }

    public function batchBarang(): BelongsTo
    {
        return $this->belongsTo(BatchBarang::class, 'id_batch_barang', 'id_batch_barang');
    }
}
