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
