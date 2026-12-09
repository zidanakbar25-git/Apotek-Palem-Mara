<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailReturPenjualan extends Model
{
    protected $table = 'detail_retur_penjualan';

    protected $primaryKey = 'id_detail_retur_jual';

    /** @var list<string> */
    protected $fillable = [
        'id_retur_jual',
        'id_detail_penjualan',
        'id_batch_barang',
        'jumlah_retur',
        'subtotal_retur',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'jumlah_retur' => 'integer',
            'subtotal_retur' => 'decimal:2',
        ];
    }

    public function returPenjualan(): BelongsTo
    {
        return $this->belongsTo(ReturPenjualan::class, 'id_retur_jual', 'id_retur_jual');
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
