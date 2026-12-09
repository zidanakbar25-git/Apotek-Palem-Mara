<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Supplier extends Model
{
    use SoftDeletes;

    protected $fillable = ['kode', 'nama', 'kontak', 'jenis', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function produks(): HasMany
    {
        return $this->hasMany(Produk::class);
    }

    public function daftarBelanjas(): HasMany
    {
        return $this->hasMany(DaftarBelanja::class);
    }

    public function penerimaans(): HasMany
    {
        return $this->hasMany(Penerimaan::class);
    }

    public function returSuppliers(): HasMany
    {
        return $this->hasMany(ReturSupplier::class);
    }

    public function konsinyasis(): HasMany
    {
        return $this->hasMany(Konsinyasi::class);
    }
}
