<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatImpor extends Model
{
    protected $table = 'riwayat_impor';

    protected $primaryKey = 'id_impor';

    /** @var list<string> */
    protected $fillable = [
        'id_user',
        'tanggal',
        'nama_file',
        'jumlah_berhasil',
        'jumlah_gagal',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tanggal' => 'datetime',
            'jumlah_berhasil' => 'integer',
            'jumlah_gagal' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }
}
