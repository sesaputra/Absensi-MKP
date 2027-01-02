<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatKoreksiAbsensi extends Model
{
    protected $table = 'riwayat_koreksi_absensi';

    protected $fillable = [
        'absensi_karyawan_sesi_id',
        'dikoreksi_oleh',
        'alasan_koreksi',
        'data_sebelum',
        'data_sesudah',
        'dikoreksi_pada',
    ];

    protected $casts = [
        'data_sebelum' => 'array',
        'data_sesudah' => 'array',
        'dikoreksi_pada' => 'datetime',
    ];

    /**
     * Sesi absensi yang dikoreksi.
     */
    public function sesiAbsensi(): BelongsTo
    {
        return $this->belongsTo(
            AbsensiKaryawanSesi::class,
            'absensi_karyawan_sesi_id'
        );
    }

    /**
     * Super Admin yang melakukan koreksi.
     */
    public function pengoreksi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dikoreksi_oleh');
    }
}
