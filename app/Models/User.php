<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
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

    public function canAccessSystem(): bool
    {
        // Admin dan Super Admin tetap memiliki akses.
        if ($this->isSuperAdmin() || $this->isAdmin()) {
            return true;
        }

        // Role selain yang dikenal tidak diperbolehkan.
        if (!$this->isPengawas()) {
            return false;
        }

        $pegawai = $this->pegawai()
            ->with('jabatan')
            ->first();

        // Akun Pengawas wajib terhubung dengan data pegawai.
        if (!$pegawai) {
            return false;
        }

        // Pegawai nonaktif tidak boleh login.
        if ($pegawai->status !== 'aktif') {
            return false;
        }

        // Jabatan terbaru harus mengizinkan login.
        return $pegawai->jabatan?->allowsLogin() ?? false;
    }
}
