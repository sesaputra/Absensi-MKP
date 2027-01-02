<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatPerubahanKalender extends Model
{
    protected $table = 'riwayat_perubahan_kalender';

    protected $fillable = [
        'kalender_kerja_tanggal_id',
        'jenis_hari_sebelumnya',
        'jenis_hari_baru',
        'jenis_libur_sebelumnya',
        'jenis_libur_baru',
        'keterangan_sebelumnya',
        'keterangan_baru',
        'alasan_perubahan',
        'diubah_oleh',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relasi Tanggal Kalender
    |--------------------------------------------------------------------------
    */

    public function tanggalKalender(): BelongsTo
    {
        return $this->belongsTo(
            KalenderKerjaTanggal::class,
            'kalender_kerja_tanggal_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Relasi User yang Mengubah
    |--------------------------------------------------------------------------
    */

    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diubah_oleh');
    }
}
