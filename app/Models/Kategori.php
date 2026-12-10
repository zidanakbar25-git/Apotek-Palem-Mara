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

    /**
     * Format kode tampilan kategori sesuai UI (contoh: CAT-1).
     */
    public function kodeKategori(): string
    {
        return 'CAT-'.$this->id_kategori;
    }

    /**
     * Format persentase margin minimum tanpa desimal berlebih (contoh: 15%).
     */
    public function formattedMarginMin(): string
    {
        return self::formatPercentage((float) $this->margin_min);
    }

    /**
     * Format persentase margin maksimum tanpa desimal berlebih (contoh: 30%).
     */
    public function formattedMarginMax(): string
    {
        return self::formatPercentage((float) $this->margin_max);
    }

    /**
     * Format nilai persentase sesuai konvensi lokal Indonesia.
     */
    public static function formatPercentage(float $value): string
    {
        if (floor($value) === $value) {
            return (int) $value.'%';
        }

        return rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',').'%';
    }
}
