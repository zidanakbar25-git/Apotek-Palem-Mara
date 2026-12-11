<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Supplier extends Model
{
    use SoftDeletes;

    protected $table = 'supplier';

    protected $primaryKey = 'id_supplier';

    /** @var list<string> */
    protected $fillable = [
        'nama_supplier',
        'kontak',
        'jenis_supplier',
        'tenor_kredit',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tenor_kredit' => 'integer',
        ];
    }

    public function barang(): HasMany
    {
        return $this->hasMany(Barang::class, 'id_supplier', 'id_supplier');
    }

    public function daftarBelanja(): HasMany
    {
        return $this->hasMany(DaftarBelanja::class, 'id_supplier', 'id_supplier');
    }

    public function penerimaan(): HasMany
    {
        return $this->hasMany(Penerimaan::class, 'id_supplier', 'id_supplier');
    }

    public function konsinyasi(): HasMany
    {
        return $this->hasMany(Konsinyasi::class, 'id_supplier', 'id_supplier');
    }

    /**
     * Format kode tampilan supplier sesuai UI (contoh: SUP-01).
     */
    public function kodeSupplier(): string
    {
        return 'SUP-'.str_pad((string) $this->id_supplier, 2, '0', STR_PAD_LEFT);
    }

    /**
     * Varian warna badge semantik berdasarkan jenis supplier.
     */
    public function badgeVariant(): string
    {
        return match ($this->jenis_supplier) {
            'Kredit' => 'info',
            'COD' => 'success',
            'Konsinyasi' => 'warning',
            default => 'muted',
        };
    }
}
