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

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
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
        $clean = preg_replace('/^(H\.|Apt\.)\s*/i', '', trim($this->name)) ?? $this->name;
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

    public function kartuStoks(): HasMany
    {
        return $this->hasMany(KartuStok::class);
    }

    public function opnamesSubmitted(): HasMany
    {
        return $this->hasMany(StokOpname::class, 'submitted_by');
    }

    public function opnamesConfirmed(): HasMany
    {
        return $this->hasMany(StokOpname::class, 'confirmed_by');
    }

    public function penjualans(): HasMany
    {
        return $this->hasMany(Penjualan::class);
    }

    public function pengeluarans(): HasMany
    {
        return $this->hasMany(Pengeluaran::class);
    }

    public function riwayatImpors(): HasMany
    {
        return $this->hasMany(RiwayatImpor::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }
}
