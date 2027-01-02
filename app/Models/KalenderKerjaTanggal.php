<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KalenderKerjaTanggal extends Model
{
    protected $table = 'kalender_kerja_tanggal';

    protected $fillable = [
        'kalender_kerja_id',
        'tanggal',
        'jenis_hari',
        'jenis_libur',
        'keterangan',
        'sumber_data',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relasi Kalender Bulanan
    |--------------------------------------------------------------------------
    */

    public function kalenderBulanan(): BelongsTo
    {
        return $this->belongsTo(
            KalenderKerjaBulanan::class,
            'kalender_kerja_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Relasi Riwayat Perubahan
    |--------------------------------------------------------------------------
    */

    public function riwayatPerubahan(): HasMany
    {
        return $this->hasMany(
            RiwayatPerubahanKalender::class,
            'kalender_kerja_tanggal_id'
        )->latest();
    }

    /*
    |--------------------------------------------------------------------------
    | Pemeriksaan Jenis Hari
    |--------------------------------------------------------------------------
    */

    public function isHariKerja(): bool
    {
        return $this->jenis_hari === 'kerja';
    }

    public function isHariLibur(): bool
    {
        return $this->jenis_hari === 'libur';
    }

    public function isBelumDitentukan(): bool
    {
        return $this->jenis_hari === 'belum_ditentukan';
    }

    public function isCutiBersama(): bool
    {
        return $this->jenis_libur === 'cuti_bersama';
    }

    public function isLiburNasional(): bool
    {
        return $this->jenis_libur === 'libur_nasional';
    }
}
