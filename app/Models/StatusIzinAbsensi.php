<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StatusIzinAbsensi extends Model
{
    protected $table = 'status_izin_absensi';

    protected $fillable = [
        'absensi_karyawan_id',
        'jenis',
        'sesi',
        'alasan',
        'bukti',

        // Data pengajuan
        'diajukan_oleh',
        'diajukan_pada',
        'status_pengajuan',

        // Data validasi
        'divalidasi_oleh',
        'divalidasi_pada',
        'catatan_validasi',

        // Kolom pencatatan lama
        'dicatat_oleh',
        'dicatat_pada',
    ];

    protected function casts(): array
    {
        return [
            'diajukan_pada' => 'datetime',
            'divalidasi_pada' => 'datetime',
            'dicatat_pada' => 'datetime',
        ];
    }

    public function absensiKaryawan(): BelongsTo
    {
        return $this->belongsTo(
            AbsensiKaryawan::class,
            'absensi_karyawan_id'
        );
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(
            Pegawai::class,
            'diajukan_oleh'
        );
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'divalidasi_oleh'
        );
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'dicatat_oleh'
        );
    }
}
