<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class AbsensiKaryawan extends Model
{
    protected $table = 'absensi_karyawan';

    protected $fillable = [
        'pegawai_id',
        'tanggal',
        'status_harian',
    ];

    protected $casts = [
        'tanggal' => 'date',
    ];

    /**
     * Pegawai pemilik catatan absensi.
     */
    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    /**
     * Sesi pagi dan sore.
     */
    public function sesiAbsensi(): HasMany
    {
        return $this->hasMany(
            AbsensiKaryawanSesi::class,
            'absensi_karyawan_id'
        );
    }

    /**
     * Riwayat validasi seluruh sesi.
     */
    public function riwayatValidasi(): HasManyThrough
    {
        return $this->hasManyThrough(
            RiwayatValidasiAbsensi::class,
            AbsensiKaryawanSesi::class,
            'absensi_karyawan_id',
            'absensi_karyawan_sesi_id',
            'id',
            'id'
        );
    }

    /**
     * Riwayat koreksi seluruh sesi.
     */
    public function riwayatKoreksi(): HasManyThrough
    {
        return $this->hasManyThrough(
            RiwayatKoreksiAbsensi::class,
            AbsensiKaryawanSesi::class,
            'absensi_karyawan_id',
            'absensi_karyawan_sesi_id',
            'id',
            'id'
        );
    }

    /**
     * Catatan Sakit dan Izin.
     */
    public function statusIzin(): HasMany
    {
        return $this->hasMany(
            StatusIzinAbsensi::class,
            'absensi_karyawan_id'
        );
    }
}
