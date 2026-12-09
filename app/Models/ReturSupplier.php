<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReturSupplier extends Model
{
    protected $table = 'retur_supplier';

    protected $primaryKey = 'id_retur_supplier';

    /** @var list<string> */
    protected $fillable = [
        'id_penerimaan',
        'id_batch_barang',
        'id_user',
        'tanggal',
        'jumlah',
        'nilai_retur',
        'alasan',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'jumlah' => 'integer',
            'nilai_retur' => 'decimal:2',
        ];
    }

    public function penerimaan(): BelongsTo
    {
        return $this->belongsTo(Penerimaan::class, 'id_penerimaan', 'id_penerimaan');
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
