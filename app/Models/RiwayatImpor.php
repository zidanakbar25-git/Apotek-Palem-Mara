<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatImpor extends Model
{
    protected $fillable = [
        'waktu',
        'nama_file',
        'jumlah_sukses',
        'jumlah_gagal',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'waktu' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
