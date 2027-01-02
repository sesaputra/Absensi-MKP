<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgressAnggaranProyek extends Model
{
    protected $table = 'progress_anggaran_proyeks';

    protected $fillable = [
        'proyek_id',
        'jenis_pekerjaan',
        'alokasi_anggaran',
    ];

    protected $casts = [
        'alokasi_anggaran' => 'integer',
    ];

    public function proyek(): BelongsTo
    {
        return $this->belongsTo(Proyek::class, 'proyek_id');
    }
}
