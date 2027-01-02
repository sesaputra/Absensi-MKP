<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AbsensiKaryawanSesi extends Model
{
    protected $table = 'absensi_karyawan_sesi';

    protected $fillable = [
        'absensi_karyawan_id',
        'sesi',
        'waktu_absen',
        'foto',
        'foto_watermark',
        'latitude',
        'longitude',
        'akurasi_gps',
        'status_gps',
        'alasan_gps_gagal',
        'lokasi',
        'keterangan_tugas',
        'proyek_id',
        'keterangan_lembur',
        'terlambat_menit',
        'durasi_lembur_menit',
        'status_validasi',
        'divalidasi_oleh',
        'divalidasi_pada',
        'catatan_validasi',
    ];

    protected $casts = [
        'waktu_absen' => 'datetime',
        'divalidasi_pada' => 'datetime',

        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'akurasi_gps' => 'decimal:2',

        'terlambat_menit' => 'integer',
        'durasi_lembur_menit' => 'integer',
    ];

    /**
     * Catatan absensi harian induk.
     */
    public function absensiKaryawan(): BelongsTo
    {
        return $this->belongsTo(
            AbsensiKaryawan::class,
            'absensi_karyawan_id'
        );
    }

    /**
     * Proyek yang dipilih Pengawas.
     */
    public function proyek(): BelongsTo
    {
        return $this->belongsTo(Proyek::class, 'proyek_id');
    }

    /**
     * Admin atau Super Admin yang melakukan validasi terakhir.
     */
    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'divalidasi_oleh');
    }

    /**
     * Riwayat seluruh proses validasi.
     */
    public function riwayatValidasi(): HasMany
    {
        return $this->hasMany(
            RiwayatValidasiAbsensi::class,
            'absensi_karyawan_sesi_id'
        );
    }

    /**
     * Riwayat seluruh koreksi oleh Super Admin.
     */
    public function riwayatKoreksi(): HasMany
    {
        return $this->hasMany(
            RiwayatKoreksiAbsensi::class,
            'absensi_karyawan_sesi_id'
        );
    }
}
