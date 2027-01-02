<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatValidasiAbsensi extends Model
{
    protected $table = 'riwayat_validasi_absensi';

    protected $fillable = [
        'absensi_karyawan_sesi_id',
        'validator_id',
        'aksi',
        'catatan',
        'divalidasi_pada',
    ];

    protected $casts = [
        'divalidasi_pada' => 'datetime',
    ];

    /**
     * Sesi absensi yang divalidasi.
     */
    public function sesiAbsensi(): BelongsTo
    {
        return $this->belongsTo(
            AbsensiKaryawanSesi::class,
            'absensi_karyawan_sesi_id'
        );
    }

    /**
     * Admin atau Super Admin yang melakukan validasi.
     */
    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validator_id');
    }
}
