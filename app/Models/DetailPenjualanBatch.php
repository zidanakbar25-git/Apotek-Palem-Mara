<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailPenjualanBatch extends Model
{
    protected $table = 'detail_penjualan_batch';

    protected $primaryKey = 'id_detail_penj_batch';

    /** @var list<string> */
    protected $fillable = [
        'id_detail_penjualan',
        'id_batch_barang',
        'jumlah_diambil',
        'jumlah_diretur',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'jumlah_diambil' => 'integer',
            'jumlah_diretur' => 'integer',
        ];
    }

    public function detailPenjualan(): BelongsTo
    {
        return $this->belongsTo(DetailPenjualan::class, 'id_detail_penjualan', 'id_detail_penjualan');
    }

    public function batchBarang(): BelongsTo
    {
        return $this->belongsTo(BatchBarang::class, 'id_batch_barang', 'id_batch_barang');
    }
}
