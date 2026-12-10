<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    protected $table = 'user';

    protected $primaryKey = 'id_user';

    /** @var list<string> */
    protected $fillable = [
        'nama_lengkap',
        'username',
        'email',
        'password',
        'role',
        'status',
    ];

    /** @var list<string> */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Periksa apakah status akun pengguna sedang aktif.
     */
    public function isActive(): bool
    {
        if (array_key_exists('status', $this->attributes)) {
            return $this->attributes['status'] === 'Aktif';
        }

        if (array_key_exists('is_active', $this->attributes)) {
            return (bool) $this->attributes['is_active'];
        }

        return true;
    }

    /**
     * Accessor kompatibilitas nama tampilan petugas.
     */
    public function getNameAttribute(): string
    {
        return (string) ($this->attributes['nama_lengkap'] ?? $this->attributes['name'] ?? '');
    }

    /**
     * Accessor kompatibilitas status aktif boolean.
     */
    public function getIsActiveAttribute(): bool
    {
        return $this->isActive();
    }

    /**
     * Periksa apakah peran pengguna memiliki hak akses tertentu.
     */
    public function hasPermission(string $permission): bool
    {
        $permissions = config("navigation.role_permissions.{$this->role}", []);

        return in_array($permission, $permissions, true);
    }

    /**
     * Periksa apakah peran pengguna sesuai dengan peran yang diberikan.
     */
    public function isRole(string $role): bool
    {
        return $this->role === $role;
    }

    /**
     * Dapatkan nama rute bawaan sesuai peran pengguna setelah masuk.
     */
    public function defaultRouteName(): string
    {
        return (string) config("navigation.default_routes.{$this->role}", 'kasir.index');
    }

    /**
     * Dapatkan inisial 2 huruf nama petugas untuk avatar sidebar.
     */
    public function initials(): string
    {
        $fullName = $this->name;
        $clean = preg_replace('/^(H\.|Apt\.)\s*/i', '', trim($fullName)) ?? $fullName;
        $parts = preg_split('/\s+/', trim($clean)) ?: [];
        $letters = '';

        foreach ($parts as $part) {
            if ($part !== '') {
                $letters .= mb_strtoupper(mb_substr($part, 0, 1));
            }
            if (mb_strlen($letters) >= 2) {
                break;
            }
        }

        return $letters !== '' ? $letters : 'PM';
    }

    public function riwayatHarga(): HasMany
    {
        return $this->hasMany(RiwayatHarga::class, 'id_user', 'id_user');
    }

    public function daftarBelanja(): HasMany
    {
        return $this->hasMany(DaftarBelanja::class, 'id_user', 'id_user');
    }

    public function penerimaan(): HasMany
    {
        return $this->hasMany(Penerimaan::class, 'id_user', 'id_user');
    }

    public function returSupplier(): HasMany
    {
        return $this->hasMany(ReturSupplier::class, 'id_user', 'id_user');
    }

    public function kartuStok(): HasMany
    {
        return $this->hasMany(KartuStok::class, 'id_user', 'id_user');
    }

    public function stockOpnameDraf(): HasMany
    {
        return $this->hasMany(StockOpname::class, 'id_user_draf', 'id_user');
    }

    public function stockOpnameValidasi(): HasMany
    {
        return $this->hasMany(StockOpname::class, 'id_user_validasi', 'id_user');
    }

    public function penjualan(): HasMany
    {
        return $this->hasMany(Penjualan::class, 'id_user', 'id_user');
    }

    public function returPenjualan(): HasMany
    {
        return $this->hasMany(ReturPenjualan::class, 'id_user', 'id_user');
    }

    public function konsinyasi(): HasMany
    {
        return $this->hasMany(Konsinyasi::class, 'id_user', 'id_user');
    }

    public function pengeluaran(): HasMany
    {
        return $this->hasMany(Pengeluaran::class, 'id_user', 'id_user');
    }

    public function riwayatImpor(): HasMany
    {
        return $this->hasMany(RiwayatImpor::class, 'id_user', 'id_user');
    }

    public function activityLog(): HasMany
    {
        return $this->hasMany(ActivityLog::class, 'id_user', 'id_user');
    }
}
