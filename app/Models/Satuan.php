<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Satuan extends Model
{
    protected $table = 'satuan';

    protected $primaryKey = 'id_satuan';

    /** @var list<string> */
    protected $fillable = [
        'nama_satuan',
    ];

    public function barangSatuanBeli(): HasMany
    {
        return $this->hasMany(Barang::class, 'id_satuan_beli', 'id_satuan');
    }

    public function barangSatuanJual(): HasMany
    {
        return $this->hasMany(Barang::class, 'id_satuan_jual', 'id_satuan');
    }
}
