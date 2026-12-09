<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Satuan extends Model
{
    protected $fillable = ['nama'];

    public function produkBelis(): HasMany
    {
        return $this->hasMany(Produk::class, 'satuan_beli_id');
    }

    public function produkJuals(): HasMany
    {
        return $this->hasMany(Produk::class, 'satuan_jual_id');
    }
}
