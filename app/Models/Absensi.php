<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Absensi extends Model
{
    protected $fillable = [
        'pegawai_id',
        'tanggal',

        // Waktu absensi
        'waktu_masuk',
        'waktu_pulang',

        // Foto absensi (dipertahankan jika kolom masih tersedia)
        'foto_masuk',
        'foto_pulang',

        // GPS masuk
        'latitude_masuk',
        'longitude_masuk',

        // GPS pulang
        'latitude_pulang',
        'longitude_pulang',

        // Status dan keterangan
        'status',
        'durasi',
        'keterangan',

        // Keterlambatan
        'terlambat_menit',

        // Lembur
        'durasi_lembur_menit',
        'status_lembur',
        'divalidasi_oleh',
        'divalidasi_pada',
        'catatan_validasi',

        // Kompatibilitas dengan sistem lama
        'status_validasi',
        'status_pembayaran',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'divalidasi_pada' => 'datetime',

        'terlambat_menit' => 'integer',
        'durasi_lembur_menit' => 'integer',

        'latitude_masuk' => 'decimal:7',
        'longitude_masuk' => 'decimal:7',
        'latitude_pulang' => 'decimal:7',
        'longitude_pulang' => 'decimal:7',
    ];

    /**
     * Absensi milik pegawai siapa?
     */
    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }

    /**
     * Admin yang memvalidasi lembur.
     */
    public function validator(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'divalidasi_oleh'
        );
    }
}
