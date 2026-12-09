<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Produk extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'kode',
        'nama',
        'kandungan_aktif',
        'bentuk_sediaan',
        'jenis',
        'golongan',
        'kategori_id',
        'supplier_id',
        'satuan_beli_id',
        'satuan_jual_id',
        'isi_kemasan',
        'harga_beli',
        'harga_jual',
        'stok_minimal',
        'stok_awal_bulan',
        'foto',
        'last_calc',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'harga_beli' => 'decimal:2',
            'harga_jual' => 'decimal:2',
            'last_calc' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function satuanBeli(): BelongsTo
    {
        return $this->belongsTo(Satuan::class, 'satuan_beli_id');
    }

    public function satuanJual(): BelongsTo
    {
        return $this->belongsTo(Satuan::class, 'satuan_jual_id');
    }

    public function riwayatHargaBelis(): HasMany
    {
        return $this->hasMany(RiwayatHargaBeli::class);
    }

    public function batchObats(): HasMany
    {
        return $this->hasMany(BatchObat::class);
    }

    public function daftarBelanjas(): HasMany
    {
        return $this->hasMany(DaftarBelanja::class);
    }

    public function detailPenerimaans(): HasMany
    {
        return $this->hasMany(DetailPenerimaan::class);
    }

    public function kartuStoks(): HasMany
    {
        return $this->hasMany(KartuStok::class);
    }

    public function detailStokOpnames(): HasMany
    {
        return $this->hasMany(DetailStokOpname::class);
    }

    public function detailPenjualans(): HasMany
    {
        return $this->hasMany(DetailPenjualan::class);
    }
}
