<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LaporanProgressProyek extends Model
{
    protected $table = 'laporan_progress_proyeks';

    protected $fillable = [
        'proyek_id',
        'pengawas_id',
        'tanggal',
        'nominal_struktur',
        'nominal_arsitektur',
        'nominal_mep',
        'keterangan',
        'lampiran',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'nominal_struktur' => 'integer',
        'nominal_arsitektur' => 'integer',
        'nominal_mep' => 'integer',
    ];

    public function proyek(): BelongsTo
    {
        return $this->belongsTo(Proyek::class, 'proyek_id');
    }

    public function pengawas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengawas_id');
    }

    public function getTotalPenggunaanAttribute(): int
    {
        return (int) $this->nominal_struktur
            + (int) $this->nominal_arsitektur
            + (int) $this->nominal_mep;
    }
}
