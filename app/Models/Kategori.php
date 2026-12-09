<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Kategori extends Model
{
    use SoftDeletes;

    protected $table = 'kategori';

    protected $primaryKey = 'id_kategori';

    /** @var list<string> */
    protected $fillable = [
        'nama_kategori',
        'margin_min',
        'margin_max',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'margin_min' => 'decimal:2',
            'margin_max' => 'decimal:2',
        ];
    }

    public function barang(): HasMany
    {
        return $this->hasMany(Barang::class, 'id_kategori', 'id_kategori');
    }
}
