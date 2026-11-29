<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'users';

    protected $fillable = [
        'nama_lengkap',
        'email',
        'password_hash',
        'no_hp',
        'role',
        'status_akun',
        'last_activity_at',
    ];

    protected function casts(): array
    {
        return [
            'last_activity_at' => 'datetime',
        ];
    }

    protected $hidden = [
        'password_hash',
        'remember_token',
    ];

    /**
     * Override password column for Laravel Authentication.
     */
    public function getAuthPassword()
    {
        return $this->password_hash;
    }

    public function getAuthPasswordName()
    {
        return 'password_hash';
    }

    /**
     * Accessor for name alias.
     */
    public function getNameAttribute()
    {
        return $this->nama_lengkap;
    }

    // ===== Relationships =====

    public function nasabah()
    {
        return $this->hasOne(Nasabah::class, 'user_id');
    }

    public function setoransSebagaiPetugas()
    {
        return $this->hasMany(SetoranSampah::class, 'petugas_id');
    }

    public function pendaftaransDiverifikasi()
    {
        return $this->hasMany(PendaftaranNasabah::class, 'diverifikasi_oleh');
    }

    public function pencairansDiproses()
    {
        return $this->hasMany(PengajuanPencairan::class, 'diproses_oleh');
    }

    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class, 'user_id');
    }

    // ===== Helpers =====

    public function isAktif(): bool
    {
        return $this->status_akun === 'Aktif';
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles);
    }
}
