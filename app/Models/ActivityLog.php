<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class ActivityLog extends Model
{
    public const AKTIVITAS_HARGA_JUAL = 'Harga Jual';

    public const AKTIVITAS_HARGA_BELI = 'Harga Beli';

    public const AKTIVITAS_PENYESUAIAN_STOK = 'Penyesuaian Stok';

    public const AKTIVITAS_PEMBATALAN_RETUR = 'Pembatalan/Retur';

    public const AKTIVITAS_KOREKSI_BARANG_MASUK = 'Koreksi Barang Masuk';

    public const AKTIVITAS_PELUNASAN_FAKTUR = 'Pelunasan Faktur';

    public const AKTIVITAS_PELUNASAN_KONSINYASI = 'Pelunasan Konsinyasi';

    public const AKTIVITAS_RETUR_SUPPLIER = 'Retur Supplier';

    public const AKTIVITAS_PENGELUARAN = 'Pengeluaran';

    public const AKTIVITAS_LAINNYA = 'Lainnya';

    /** @var list<string> */
    public const ALLOWED_AKTIVITAS = [
        self::AKTIVITAS_HARGA_JUAL,
        self::AKTIVITAS_HARGA_BELI,
        self::AKTIVITAS_PENYESUAIAN_STOK,
        self::AKTIVITAS_PEMBATALAN_RETUR,
        self::AKTIVITAS_KOREKSI_BARANG_MASUK,
        self::AKTIVITAS_PELUNASAN_FAKTUR,
        self::AKTIVITAS_PELUNASAN_KONSINYASI,
        self::AKTIVITAS_RETUR_SUPPLIER,
        self::AKTIVITAS_PENGELUARAN,
        self::AKTIVITAS_LAINNYA,
    ];

    protected $table = 'activity_log';

    protected $primaryKey = 'id_activity';

    /** @var list<string> */
    protected $fillable = [
        'id_user',
        'tanggal',
        'role_snapshot',
        'aktivitas',
        'referensi',
        'keterangan',
    ];

    /**
     * Pastikan catatan perubahan bersifat permanen / append-only (NFR-05).
     */
    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('Catatan riwayat perubahan bersifat permanen dan tidak dapat diubah.');
        });

        static::deleting(function (): never {
            throw new LogicException('Catatan riwayat perubahan bersifat permanen dan tidak dapat dihapus.');
        });
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tanggal' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    /**
     * Saring catatan berdasarkan satu tanggal spesifik (YYYY-MM-DD).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeFilterTanggal(Builder $query, ?string $tanggal): Builder
    {
        $clean = trim((string) $tanggal);
        if ($clean === '') {
            return $query;
        }

        return $query->whereDate('tanggal', $clean);
    }

    /**
     * Saring catatan berdasarkan rentang tanggal awal dan/atau akhir (FR-117).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeFilterRentangTanggal(Builder $query, ?string $tanggalDari, ?string $tanggalSampai): Builder
    {
        $dari = trim((string) $tanggalDari);
        $sampai = trim((string) $tanggalSampai);

        if ($dari !== '') {
            $query->whereDate('tanggal', '>=', $dari);
        }

        if ($sampai !== '') {
            $query->whereDate('tanggal', '<=', $sampai);
        }

        return $query;
    }

    /**
     * Saring catatan berdasarkan jenis perubahan / aktivitas (FR-117).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeFilterJenis(Builder $query, ?string $jenis): Builder
    {
        $clean = trim((string) $jenis);
        if ($clean === '') {
            return $query;
        }

        return $query->where('aktivitas', $clean);
    }

    /**
     * Saring catatan berdasarkan nama lengkap, username, atau snapshot peran pelaku (FR-117).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeFilterPelaku(Builder $query, ?string $pelaku): Builder
    {
        $clean = trim((string) $pelaku);
        if ($clean === '') {
            return $query;
        }

        $escaped = addcslashes($clean, '%_\\');
        $like = "%{$escaped}%";

        return $query->where(function (Builder $subQuery) use ($like): void {
            $subQuery->where('role_snapshot', 'like', $like)
                ->orWhereHas('user', function (Builder $userQuery) use ($like): void {
                    $userQuery->withTrashed()
                        ->where(function (Builder $inner) use ($like): void {
                            $inner->where('nama_lengkap', 'like', $like)
                                ->orWhere('username', 'like', $like);
                        });
                });
        });
    }

    /**
     * Varian warna badge semantik berdasarkan jenis aktivitas perubahan.
     */
    public function badgeVariant(): string
    {
        return match ($this->aktivitas) {
            self::AKTIVITAS_HARGA_BELI, self::AKTIVITAS_HARGA_JUAL => 'info',
            self::AKTIVITAS_PEMBATALAN_RETUR, self::AKTIVITAS_RETUR_SUPPLIER => 'danger',
            self::AKTIVITAS_PELUNASAN_FAKTUR, self::AKTIVITAS_PELUNASAN_KONSINYASI => 'success',
            self::AKTIVITAS_PENYESUAIAN_STOK, self::AKTIVITAS_KOREKSI_BARANG_MASUK, self::AKTIVITAS_PENGELUARAN => 'warning',
            default => 'secondary',
        };
    }

    /**
     * Format stempel waktu WIB sesuai tampilan tabel audit log (YYYY-MM-DD HH:mm).
     */
    public function formattedWaktu(): string
    {
        return $this->tanggal?->timezone('Asia/Jakarta')->format('Y-m-d H:i') ?? '-';
    }

    /**
     * Nama tampilan pelaku perubahan dengan fallback aman bila akun telah dihapus.
     */
    public function namaPelaku(): string
    {
        return $this->user?->nama_lengkap ?? 'Petugas Sistem';
    }

    /**
     * Format teks keterangan perubahan dengan tanda panah Unicode yang rapi.
     */
    public function formattedKeterangan(): string
    {
        return str_replace(' -> ', ' → ', (string) $this->keterangan);
    }
}
