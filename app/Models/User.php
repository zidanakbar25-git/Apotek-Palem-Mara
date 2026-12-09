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
