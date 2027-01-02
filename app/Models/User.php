<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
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
        ];
    }

    public function pegawai(): HasOne
    {
        return $this->hasOne(Pegawai::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isPengawas(): bool
    {
        return $this->role === 'pengawas';
    }

    public function isKaryawan(): bool
    {
        return $this->role === 'karyawan';
    }

    /**
     * Memeriksa apakah akun diperbolehkan mengakses sistem.
     */
    public function canAccessSystem(): bool
    {
        // Admin dan Super Admin memiliki akses administratif.
        if ($this->isSuperAdmin() || $this->isAdmin()) {
            return true;
        }

        // Hanya Pengawas dan Karyawan yang boleh
        // menggunakan akses berdasarkan data pegawai.
        if (!$this->isPengawas() && !$this->isKaryawan()) {
            return false;
        }

        $pegawai = $this->pegawai()
            ->with('jabatan')
            ->first();

        // Akun wajib terhubung dengan data pegawai.
        if (!$pegawai) {
            return false;
        }

        // Pegawai nonaktif tidak diperbolehkan login.
        if ($pegawai->status !== 'aktif') {
            return false;
        }

        // Jabatan harus mengizinkan login.
        return $pegawai->jabatan?->allowsLogin() ?? false;
    }

    public function laporanProgress(): HasMany
    {
        return $this->hasMany(
            LaporanProgressProyek::class,
            'pengawas_id'
        );
    }
}
