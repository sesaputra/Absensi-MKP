<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KalenderKerjaBulanan extends Model
{
    protected $table = 'kalender_kerja_bulanan';

    protected $fillable = [
        'bulan',
        'tahun',
        'status',
        'dibuat_oleh',
        'dipublikasikan_oleh',
        'dipublikasikan_pada',
    ];

    protected function casts(): array
    {
        return [
            'bulan' => 'integer',
            'tahun' => 'integer',
            'dipublikasikan_pada' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relasi User Pembuat
    |--------------------------------------------------------------------------
    */

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    /*
    |--------------------------------------------------------------------------
    | Relasi User Penerbit
    |--------------------------------------------------------------------------
    */

    public function penerbit(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dipublikasikan_oleh');
    }

    /*
    |--------------------------------------------------------------------------
    | Relasi Tanggal Kalender
    |--------------------------------------------------------------------------
    */

    public function tanggalKalender(): HasMany
    {
        return $this->hasMany(
            KalenderKerjaTanggal::class,
            'kalender_kerja_id'
        )->orderBy('tanggal');
    }
}
