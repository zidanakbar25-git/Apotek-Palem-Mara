<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailStockOpname extends Model
{
    protected $table = 'detail_stock_opname';

    protected $primaryKey = 'id_detail_opname';

    /** @var list<string> */
    protected $fillable = [
        'id_stock_opname',
        'id_batch_barang',
        'stok_sistem',
        'stok_fisik',
        'selisih',
        'harga_beli_snapshot',
        'alasan',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'stok_sistem' => 'integer',
            'stok_fisik' => 'integer',
            'selisih' => 'integer',
            'harga_beli_snapshot' => 'decimal:2',
        ];
    }

    public function stockOpname(): BelongsTo
    {
        return $this->belongsTo(StockOpname::class, 'id_stock_opname', 'id_stock_opname');
    }

    public function batchBarang(): BelongsTo
    {
        return $this->belongsTo(BatchBarang::class, 'id_batch_barang', 'id_batch_barang');
    }
}
