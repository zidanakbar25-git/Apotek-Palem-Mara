<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Barang extends Model
{
    use SoftDeletes;

    protected $table = 'barang';

    protected $primaryKey = 'id_barang';

    /** @var list<string> */
    protected $fillable = [
        'kode_barang',
        'nama_barang',
        'kandungan',
        'bentuk_sediaan',
        'jenis_barang',
        'golongan_obat',
        'id_kategori',
        'id_supplier',
        'id_satuan_beli',
        'id_satuan_jual',
        'isi_per_kemasan',
        'harga_beli',
        'harga_jual',
        'stok_minimum',
        'foto_url',
        'status',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'isi_per_kemasan' => 'integer',
            'harga_beli' => 'decimal:2',
            'harga_jual' => 'decimal:2',
            'stok_minimum' => 'integer',
        ];
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'id_kategori', 'id_kategori');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'id_supplier', 'id_supplier');
    }

    public function satuanBeli(): BelongsTo
    {
        return $this->belongsTo(Satuan::class, 'id_satuan_beli', 'id_satuan');
    }

    public function satuanJual(): BelongsTo
    {
        return $this->belongsTo(Satuan::class, 'id_satuan_jual', 'id_satuan');
    }

    public function riwayatHarga(): HasMany
    {
        return $this->hasMany(RiwayatHarga::class, 'id_barang', 'id_barang');
    }

    public function batchBarang(): HasMany
    {
        return $this->hasMany(BatchBarang::class, 'id_barang', 'id_barang');
    }

    public function daftarBelanja(): HasMany
    {
        return $this->hasMany(DaftarBelanja::class, 'id_barang', 'id_barang');
    }

    public function detailPenerimaan(): HasMany
    {
        return $this->hasMany(DetailPenerimaan::class, 'id_barang', 'id_barang');
    }

    public function kartuStok(): HasMany
    {
        return $this->hasMany(KartuStok::class, 'id_barang', 'id_barang');
    }

    public function detailPenjualan(): HasMany
    {
        return $this->hasMany(DetailPenjualan::class, 'id_barang', 'id_barang');
    }
}
