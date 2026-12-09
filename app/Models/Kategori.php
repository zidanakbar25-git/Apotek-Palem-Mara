<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Kategori extends Model
{
    use SoftDeletes;

    protected $fillable = ['kode', 'nama', 'min_margin', 'max_margin'];

    public function produks(): HasMany
    {
        return $this->hasMany(Produk::class);
    }
}
